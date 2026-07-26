<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeEmailRequest;
use App\Http\Requests\VerifyCodeRequest;
use App\Models\User;
use Illuminate\Support\Str;
use App\Http\Requests\SendLoginCodeRequest;
use App\Http\Requests\SendRegisterCodeRequest;
use App\Http\Resources\ProfileResource;
use App\Services\OneCService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
	protected $oneC;

    public function __construct(OneCService $oneC)
    {
        $this->oneC = $oneC;
    }

    /**
     * Ключ кэша, под которым храним персональный auth-key устройства
     * (полученный через registerDevice) между шагом "отправить код"
     * и шагом "подтвердить код" для одного и того же номера телефона.
     */
    protected function deviceCacheKey(string $phone): string
    {
        return 'onec_device_token:' . $phone;
    }

    /**
     * Регистрирует "устройство" в 1С (шаг 1 по инструкции) и кладёт
     * персональный токен в кэш на 10 минут, чтобы им же подтвердить код.
     * Возвращает null, если 1С не отдала токен.
     */
    protected function registerDeviceAndCache(string $phone, Request $request): ?string
    {
        $device = $this->oneC->registerDevice($request->userAgent());
        $deviceToken = $device['token'] ?? null;
        if (!$deviceToken) {
            return null;
        }
        Cache::put($this->deviceCacheKey($phone), $deviceToken, now()->addMinutes(10));
        return $deviceToken;
    }

    public function sendLoginCode(SendLoginCodeRequest $request)
    {
        $deviceToken = $this->registerDeviceAndCache($request->phone, $request);
        if (!$deviceToken) {
            return response()->json(['message' => 'Не удалось зарегистрировать устройство в 1С'], 502);
        }
        $response = $this->oneC->signIn($request->validated(), $deviceToken);
        return response()->json($response);
    }

    public function verifyCode(VerifyCodeRequest $request)
    {
        $deviceToken = Cache::pull($this->deviceCacheKey($request->phone));
        if (!$deviceToken) {
            return response()->json(['message' => 'Код устарел, запросите новый'], 422);
        }
        $response = $this->oneC->confirmPhone($request->validated(), $deviceToken);
        if (!isset($response['userProfile'])) {
            return response()->json(['message' => 'Ошибка при получении данных пользователя'], 403);
        }
        $profile = (object) $response['userProfile'];
        $oneCToken = $response['token'];
        $user = User::where('uid', $profile->uid)->first();
        if (!$user) {
            return response()->json(['message' => 'Пользователь не найден в локальной базе'], 404);
        }
        $user->update([
            'one_c_token' => $oneCToken
        ]);
        $token = $user->createToken('auth-token')->plainTextToken;
        return response()->json([
            'token' => $token,
        ]);
    }

    public function sendRegisterCode(SendRegisterCodeRequest $request)
    {
        $data = $request->validated();
        $nameParts = explode(' ', trim($data['name']));
        $firstName = $nameParts[0];
        $lastName  = $nameParts[1] ?? $nameParts[0];
        $oneCResponse = $this->oneC->sendRequest('addNewCustomer', [
            'firstName'   => $firstName,
            'lastName'    => $lastName,
            'secondName'  => '',
            'phoneNumber' => $data['phone'],
            'email'       => $data['email'] ?? '',
            'birthdate'   => Carbon::parse($data['birth_date'])->format('Y-m-d'),
        ]);
        if (isset($oneCResponse['error'])) {
            if (in_array($oneCResponse['error'], [
                'CustomerAlreadyExistPhone',
                'CustomerAlreadyExistName',
            ])) {
                $uid = $oneCResponse['uid'];
                $userCode = $oneCResponse['userCode'];
                $customers = $this->oneC->sendRequest('getCustomer', [
                    'subStr' => $userCode
                ]);
                $customerFrom1C = $customers[0];
            } else {
                return response()->json([
                    'message' => 'Ошибка регистрации в 1С',
                    'error'   => $oneCResponse['error'],
                ], 422);
            }
        } else {
            $uid = $oneCResponse['uid'] ?? null;
            $userCode = $oneCResponse['userCode'] ?? null;
        }
        if (!$uid) {
            return response()->json([
                'message' => 'Не удалось получить UID клиента',
            ], 500);
        }
        if ($customerFrom1C) {
            $name = trim(
                ($customerFrom1C['firstName'] ?? '') . ' ' .
                ($customerFrom1C['lastName'] ?? '')
            );
            $phone = $customerFrom1C['phoneNumber'] ?: $data['phone'];
            $email = $data['email'] ?? null;
        } else {
            $name = $data['name'];
            $phone = $data['phone'];
            $email = $data['email'] ?? null;
        }
        User::updateOrCreate(
            ['uid' => $uid],
            [
                'name'       => $name,
                'email'      => $email,
                'phone'      => $phone,
                'password' => Hash::make(Str::random(12)),
            ]
        );
        $deviceToken = $this->registerDeviceAndCache($phone, $request);
        if (!$deviceToken) {
            return response()->json(['message' => 'Не удалось зарегистрировать устройство в 1С'], 502);
        }
        $signInResponse = $this->oneC->signIn(['phone' => $phone], $deviceToken);
        return response()->json($signInResponse);
    }

    public function profile(Request $request, OneCService $oneC)
    {
        $user = $request->user();
        if (!$user || !$user->one_c_token) {
            return response()->json([
                'message' => 'Пользователь не авторизован в 1С'
            ], 401);
        }
        $profile = $oneC->accountProfile($user->one_c_token);
        if (isset($profile['result']) && $profile['result'] === 'userNotfound') {
            return response()->json([
                'message' => 'Пользователь не найден в 1С'
            ], 404);
        }
        return new ProfileResource([
            'profile' => $profile,
            'user'    => $user,
        ]);
    }

    public function changeEmail(ChangeEmailRequest $request, OneCService $oneC)
    {
        $user = $request->user();
        if (!$user || !$user->one_c_token) {
            return response()->json([
                'message' => 'Пользователь не авторизован в 1С'
            ], 401);
        }
        $response = $oneC->changeProfile(
            ['email' => $request->email], $user->one_c_token
        );
        if (isset($response['result']) && $response['result'] !== 'Ок') {
            return response()->json([
                'message' => 'Не удалось обновить email в 1С',
                'error'   => $response,
            ], 422);
        }
        $user->update(['email' => $request->email]);
        return response()->json(['message' => 'Email успешно обновлён']);
    }
}
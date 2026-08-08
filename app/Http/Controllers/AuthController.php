<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeClubRequest;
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

    protected ?array $lastDeviceError = null;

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
     * Ключ кэша, под которым храним анкету регистрации (имя/email/дата
     * рождения/клуб) между sendRegisterCode и verifyCode — чтобы
     * дозаполнить профиль в 1С через changeProfile ПОСЛЕ confirmPhone
     * (он создаёт клиента только с телефоном, без остальных полей).
     */
    protected function registerDataCacheKey(string $phone): string
    {
        return 'onec_register_data:' . $phone;
    }

    /**
     * Регистрирует "устройство" в 1С (шаг 1 по инструкции) и кладёт
     * персональный токен в кэш на 10 минут, чтобы им же подтвердить код.
     * Возвращает null, если 1С не отдала токен (причину см. в lastDeviceError / логах).
     */
    protected function registerDeviceAndCache(string $phone, Request $request): ?string
    {
        $device = $this->oneC->registerDevice($request->userAgent());
        $deviceToken = $device['token'] ?? null;
        if (!$deviceToken) {
            $this->lastDeviceError = $device;
            return null;
        }
        Cache::put($this->deviceCacheKey($phone), $deviceToken, now()->addMinutes(10));
        return $deviceToken;
    }

    protected function deviceErrorResponse()
    {
        $body = ['message' => 'Не удалось зарегистрировать устройство в 1С'];
        if (config('app.debug')) {
            $body['debug'] = $this->lastDeviceError;
        }
        return response()->json($body, 502);
    }

    public function sendLoginCode(SendLoginCodeRequest $request)
    {
        $deviceToken = $this->registerDeviceAndCache($request->phone, $request);
        if (!$deviceToken) {
            return $this->deviceErrorResponse();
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

        // Если это была регистрация — в кэше лежит анкета (имя/email/дата
        // рождения/клуб), которую нужно дозаписать. club_id — ТОЛЬКО в
        // нашей БД, в 1С (changeProfile) его не отправляем.
        $registerData = Cache::pull($this->registerDataCacheKey($request->phone));

        $userAttributes = [
            'phone'       => $profile->phone,
            'one_c_token' => $oneCToken,
        ];

        if ($registerData) {
            $nameParts = explode(' ', trim($registerData['name']));
            $this->oneC->changeProfile([
                'firstName'  => $nameParts[0],
                'lastName'   => $nameParts[1] ?? $nameParts[0],
                'secondName' => '',
                'email'      => $registerData['email'] ?? '',
                'birthdate'  => Carbon::parse($registerData['birth_date'])->format('Y-m-d'),
            ], $oneCToken);

            $userAttributes['name']     = $registerData['name'];
            $userAttributes['email']    = $registerData['email'];
            $userAttributes['club_id']  = $registerData['club_id'] ?? null;
        }

        $user = User::where('uid', $profile->uid)->first();
        if ($user) {
            $user->update($userAttributes);
        } else {
            $user = User::create(array_merge($userAttributes, [
                'uid'      => $profile->uid,
                'name'     => $userAttributes['name'] ?? ($profile->firstName ?? ''),
                'password' => Hash::make(Str::random(12)),
            ]));
        }

        $token = $user->createToken('auth-token')->plainTextToken;
        return response()->json([
            'token' => $token,
        ]);
    }

    public function sendRegisterCode(SendRegisterCodeRequest $request)
    {
        $data = $request->validated();

        $deviceToken = $this->registerDeviceAndCache($data['phone'], $request);
        if (!$deviceToken) {
            return $this->deviceErrorResponse();
        }

        Cache::put($this->registerDataCacheKey($data['phone']), [
            'name'       => $data['name'],
            'email'      => $data['email'] ?? null,
            'birth_date' => $data['birth_date'],
            'club_id'    => $data['club_id'] ?? null,
        ], now()->addMinutes(10));

        $response = $this->oneC->signIn(['phone' => $data['phone']], $deviceToken);
        return response()->json($response);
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

    /**
     * Смена клуба пользователя. Хранится только у нас — в 1С не отправляется
     * (там нет такого понятия и не нужно его туда синхронизировать).
     * Нужен в первую очередь для уже существующих пользователей, у которых
     * club_id пока пустой (регистрировались до этого требования, или без
     * активной карты на момент регистрации).
     */
    public function changeClub(ChangeClubRequest $request)
    {
        $user = $request->user();
        $user->update(['club_id' => $request->club_id]);

        return response()->json([
            'message' => 'Клуб обновлён',
            'club_id' => $user->club_id,
            'club'    => optional($user->club)->name,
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
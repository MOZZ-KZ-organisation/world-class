<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\VerifyCodeRequest;
use App\Models\EmailCode;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Http\Requests\RegisterDeviceRequest;
use App\Http\Requests\SignInRequest;
use App\Http\Requests\ConfirmPhoneRequest;
use App\Http\Requests\SendLoginCodeRequest;
use App\Http\Requests\SendRegisterCodeRequest;
use App\Http\Resources\UserProfileResource;
use App\Http\Resources\UserResource;
use App\Services\OneCService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
	protected $oneC;

    public function __construct(OneCService $oneC)
    {
        $this->oneC = $oneC;
    }

    public function sendLoginCode(SendLoginCodeRequest $request)
    {
        $response = $this->oneC->signIn($request->validated());
        return response()->json($response);
    }

    public function verifyCode(VerifyCodeRequest $request)
    {
        $response = $this->oneC->confirmPhone($request->validated());
        if (!isset($response['userProfile'])) {
            return response()->json(['message' => 'Ошибка при получении данных пользователя'], 403);
        }
        $profile = (object) $response['userProfile'];
        $oneCToken = $response['token'];
        $user = User::where('uid', $profile->uid)->first();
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
            } else {
                return response()->json([
                    'message' => 'Ошибка регистрации в 1С',
                    'error'   => $oneCResponse['error'],
                ], 422);
            }
        } else {
            $uid = $oneCResponse['uid'] ?? null;
        }
        if (!$uid) {
            return response()->json([
                'message' => 'Не удалось получить UID клиента',
            ], 500);
        }
        User::updateOrCreate(
            ['uid' => $uid],
            [
                'name'  => $data['name'],
                'email' => $data['email'] ?? null,
                'phone' => $data['phone'],
                'password' => Hash::make(Str::random(12)),
            ]
        );
        $signInResponse = $this->oneC->signIn([
            'phone' => $data['phone'],
        ]);
        return response()->json($signInResponse);
    }

    public function profile(Request $request)
    {
        return new UserResource($request->user());
    }

	public function userSummary(Request $request)
	{
		$user = $request->user();
		$profile = $this->oneC->getAccountProfile();
        if (!$profile || isset($profile['error'])) {
            return response()->json([
                'message' => 'Ошибка получения профиля пользователя'
            ], 502);
        }
        $summary = $this->oneC->getUserSummary();
        if (!$summary || isset($summary['error'])) {
            return response()->json([
                'message' => 'Ошибка получения сводной информации'
            ], 502);
        }
		return response()->json([
			'user' => new UserProfileResource($profile),
			'summary' => $summary
		]);
	}
}

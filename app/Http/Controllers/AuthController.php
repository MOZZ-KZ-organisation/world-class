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
use App\Http\Resources\UserProfileResource;
use App\Services\OneCService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    // public function register(RegisterRequest $request)
    // {
    //     $data = $request->validated();
    //     $code = ($data['email'] === 'test@example.com') ? 1111 : rand(1000, 9999);
    //     EmailCode::updateOrCreate(
    //         ['email' => $data['email']],
    //         [
    //             'code' => $code,
    //             'name' => $data['name'],
    //             'birth_date' => $data['birth_date'],
    //             'is_register' => true,
    //             'expires_at' => now()->addMinutes(10),
    //         ]
    //     );
    //     if ($data['email'] !== 'test@example.com') {
    //         Mail::raw("Ваш код подтверждения: $code", fn($m) => $m->to($data['email'])->subject('Код подтверждения'));
    //     }
    //     return response()->json(['message' => 'Код отправлен']);
    // }

    // public function login(LoginRequest $request)
    // {
    //     $data = $request->validated();
    //     $user = User::where('email', $data['email'])->first();
    //     if (!$user) {
    //         return response()->json(['message' => 'Пользователь не найден'], 404);
    //     }
    //     $code = ($data['email'] === 'test@example.com') ? 1111 : rand(1000, 9999);
    //     EmailCode::updateOrCreate(
    //         ['email' => $data['email']],
    //         [
    //             'code' => $code,
    //             'is_register' => false,
    //             'expires_at' => now()->addMinutes(10),
    //         ]
    //     );
    //     if ($data['email'] !== 'test@example.com') {
    //         Mail::raw("Ваш код входа: $code", fn($m) => $m->to($data['email'])->subject('Код входа'));
    //     }
    //     return response()->json(['message' => 'Код отправлен']);
    // }

    // public function verifyCode(VerifyCodeRequest $request)
    // {
    //     $data = $request->validated();
    //     if ($data['email'] === 'test@example.com' && $data['code'] == 1111) {
    //         $user = User::firstOrCreate(
    //             ['email' => $data['email']],
    //             [
    //                 'name' => 'Тестовый пользователь',
    //                 'birth_date' => '2000-01-01',
    //                 'email_verified_at' => now(),
    //                 'password' => bcrypt(Str::random(12)),
    //             ]
    //         );
    //         $token = $user->createToken('auth-token')->plainTextToken;
    //         return response()->json(['token' => $token]);
    //     }
    //     $record = EmailCode::where('email', $data['email'])
    //         ->where('code', $data['code'])
    //         ->where('expires_at', '>', now())->first();
    //     if (!$record) {
    //         return response()->json(['message' => 'Неверный или просроченный код'], 400);
    //     }
    //     $user = User::firstOrCreate(
    //         ['email' => $record->email],
    //         [
    //             'name' => $record->name ?? 'Пользователь',
    //             'birth_date' => $record->birth_date ?? '2000-01-01',
    //             'email_verified_at' => now(),
    //             'password' => bcrypt(Str::random(12)),
    //         ]
    //     );
    //     $token = $user->createToken('auth-token')->plainTextToken;
    //     $record->delete();
    //     return response()->json(['token' => $token]);
    // }
	
	protected $oneC;

    public function __construct(OneCService $oneC)
    {
        $this->oneC = $oneC;
    }

    public function registerDevice(RegisterDeviceRequest $request)
    {
        $response = $this->oneC->registerDevice($request->validated());
        return response()->json($response);
    }

    public function signIn(SignInRequest $request)
    {
        $response = $this->oneC->signIn($request->validated(), $request->header('auth-key'));
        return response()->json($response);
    }

    public function confirmPhone(ConfirmPhoneRequest $request)
    {
        $response = $this->oneC->confirmPhone($request->validated(), $request->header('auth-key'));
        if (!isset($response['userProfile'])) {
            return response()->json(['message' => 'Ошибка при получении данных пользователя'], 403);
        }
        $profile = (object) $response['userProfile'];
        $user = User::firstOrCreate(
            ['uid' => $profile->uid],
            [
                'name' => trim(($profile->firstName ?? '') . ' ' . ($profile->lastName ?? '')),
                'email' => $profile->email ?? null,
                'phone' => $profile->phone ?? null,
                'status' => $profile->status ?? 'active',
				'birthday' => isset($profile->birthday)
					? Carbon::parse($profile->birthday)->format('Y-m-d')
					: null,
				'photo' => $profile->photo ?? null,
                'password' => bcrypt(Str::random(12)), 
            ]
        );
        $token = $user->createToken('auth-token')->plainTextToken;
        return response()->json([
            'user' => new UserProfileResource($user),
            'token' => $token,
        ]);
    }
	
	public function userSummary(Request $request)
	{
		$authKey = $request->header('auth-key');
		if (!$authKey) {
			return response()->json(['message' => 'Отсутствуют обязательные заголовки'], 400);
		}
		$user = $request->user();
		$profile = $this->oneC->getAccountProfile($authKey);
        if (!$profile || isset($profile['error'])) {
            return response()->json([
                'message' => 'Ошибка получения профиля пользователя'
            ], 502);
        }
        $summary = $this->oneC->getUserSummary($authKey);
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

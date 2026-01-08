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
use App\Http\Resources\UserResource;
use App\Services\OneCService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class AuthController extends Controller
{
	protected $oneC;

    public function __construct(OneCService $oneC)
    {
        $this->oneC = $oneC;
    }

    public function signIn(SignInRequest $request)
    {
        $response = $this->oneC->signIn($request->validated());
        return response()->json($response);
    }

    public function confirmPhone(ConfirmPhoneRequest $request)
    {
        $response = $this->oneC->confirmPhone($request->validated());
        if (!isset($response['userProfile'])) {
            return response()->json(['message' => 'Ошибка при получении данных пользователя'], 403);
        }
        $profile = (object) $response['userProfile'];
        $user = User::updateOrCreate(
            ['uid' => $profile->uid],
            [
                'name' => trim(($profile->firstName ?? '') . ' ' . ($profile->lastName ?? '')),
                'email' => $profile->email ?: null,
                'avatar' => $profile->photo ?: null,
                'password' => bcrypt(Str::random(12)),
            ]
        );
        $token = $user->createToken('auth-token')->plainTextToken;
        return response()->json([
            'token' => $token,
        ]);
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

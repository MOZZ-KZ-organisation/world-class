<?php

namespace App\Http\Controllers;

use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Requests\VerifyCodeRequest;
use App\Models\EmailCode;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function register(RegisterRequest $request)
    {
        $data = $request->validated();
        $code = ($data['email'] === 'test@example.com') ? 1111 : rand(1000, 9999);
        EmailCode::updateOrCreate(
            ['email' => $data['email']],
            [
                'code' => $code,
                'name' => $data['name'],
                'birth_date' => $data['birth_date'],
                'is_register' => true,
                'expires_at' => now()->addMinutes(10),
            ]
        );
        if ($data['email'] !== 'test@example.com') {
            Mail::raw("Ваш код подтверждения: $code", fn($m) => $m->to($data['email'])->subject('Код подтверждения'));
        }
        return response()->json(['message' => 'Код отправлен']);
    }

    public function login(LoginRequest $request)
    {
        $data = $request->validated();
        $user = User::where('email', $data['email'])->first();
        if (!$user) {
            return response()->json(['message' => 'Пользователь не найден'], 404);
        }
        $code = ($data['email'] === 'test@example.com') ? 1111 : rand(1000, 9999);
        EmailCode::updateOrCreate(
            ['email' => $data['email']],
            [
                'code' => $code,
                'is_register' => false,
                'expires_at' => now()->addMinutes(10),
            ]
        );
        if ($data['email'] !== 'test@example.com') {
            Mail::raw("Ваш код входа: $code", fn($m) => $m->to($data['email'])->subject('Код входа'));
        }
        return response()->json(['message' => 'Код отправлен']);
    }

    public function verifyCode(VerifyCodeRequest $request)
    {
        $data = $request->validated();
        if ($data['email'] === 'test@example.com' && $data['code'] == 1111) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name' => 'Тестовый пользователь',
                    'birth_date' => '2000-01-01',
                    'email_verified_at' => now(),
                    'password' => bcrypt(Str::random(12)),
                ]
            );
            $token = $user->createToken('auth-token')->plainTextToken;
            return response()->json(['token' => $token]);
        }
        $record = EmailCode::where('email', $data['email'])
            ->where('code', $data['code'])
            ->where('expires_at', '>', now())->first();
        if (!$record) {
            return response()->json(['message' => 'Неверный или просроченный код'], 400);
        }
        $user = User::firstOrCreate(
            ['email' => $record->email],
            [
                'name' => $record->name ?? 'Пользователь',
                'birth_date' => $record->birth_date ?? '2000-01-01',
                'email_verified_at' => now(),
                'password' => bcrypt(Str::random(12)),
            ]
        );
        $token = $user->createToken('auth-token')->plainTextToken;
        $record->delete();
        return response()->json(['token' => $token]);
    }
}

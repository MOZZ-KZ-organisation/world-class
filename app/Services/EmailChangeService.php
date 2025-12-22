<?php

namespace App\Services;

use App\Models\EmailVerification;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use App\Services\OneCService;

class EmailChangeService
{
    protected $oneC;

    public function __construct(OneCService $oneC)
    {
        $this->oneC = $oneC;
    }

    public function sendVerificationCode($user, string $newEmail)
    {
        $code = rand(1000, 9999);
        EmailVerification::updateOrCreate(
            ['user_id' => $user->id, 'verified' => false],
            [
                'new_email' => $newEmail,
                'code' => $code,
                'expires_at' => Carbon::now()->addMinutes(10),
            ]
        );
        Mail::raw("Ваш код подтверждения: $code", function($message) use ($newEmail) {
            $message->to($newEmail)->subject('Подтверждение изменения email');
        });
    }

    public function confirmCode($user, string $email, string $code)
    {
        $verification = EmailVerification::where('user_id', $user->id)
            ->where('new_email', $email)
            ->where('code', $code)
            ->where('verified', false)
            ->where('expires_at', '>', Carbon::now())
            ->first();
        if (!$verification) {
            return false;
        }
        $payload = [
            'email' => $email,
        ];
        $response = $this->oneC->changeProfile($payload, $authKey);
        if (isset($response['error'])) {
            return false;
        }
        $verification->update(['verified' => true]);
        $user->email = $email;
        $user->save();
        return true;
    }
}
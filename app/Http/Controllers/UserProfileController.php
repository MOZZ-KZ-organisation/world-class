<?php

namespace App\Http\Controllers;

use App\Http\Requests\ChangeEmailRequest;
use App\Http\Requests\ConfirmEmailCodeRequest;
use App\Services\EmailChangeService;
use Illuminate\Http\Request;

class UserProfileController extends Controller
{
    protected $emailService;

    public function __construct(EmailChangeService $emailService)
    {
        $this->emailService = $emailService;
    }

    public function requestEmailChange(ChangeEmailRequest $request)
    {
        $user = $request->user();
        $this->emailService->sendVerificationCode($user, $request->email);
        return response()->json(['message' => 'Код подтверждения отправлен на новую почту']);
    }

    public function confirmEmailChange(ConfirmEmailCodeRequest $request)
    {
        $user = $request->user();
        $success = $this->emailService->confirmCode($user, $request->email, $request->code);
        if (!$success) {
            return response()->json(['message' => 'Неверный код или срок действия истёк'], 400);
        }
        return response()->json(['message' => 'Email успешно изменён']);
    }
}
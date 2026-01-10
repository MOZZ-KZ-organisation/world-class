<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GymController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\LockerPriceDocumentController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\UserProfileController;

Route::post('login/send-code', [AuthController::class, 'sendLoginCode']);
Route::post('login/verify', [AuthController::class, 'verifyLoginCode']);
Route::post('register/send-code', [AuthController::class, 'sendRegisterCode']);
Route::post('register/verify', [AuthController::class, 'verifyRegisterCode']);

Route::get('/gyms', [GymController::class, 'gymList']);
Route::get('/memberships', [MembershipController::class, 'index']);
Route::get('/memberships/detail', [MembershipController::class, 'detail']);

Route::middleware('auth:sanctum')->group(function () {
	Route::get('/user/profile', [AuthController::class, 'profile']);
    Route::post('/user/request-email-change', [UserProfileController::class, 'requestEmailChange']);
    Route::post('/user/confirm-email-change', [UserProfileController::class, 'confirmEmailChange']);
    Route::get('/me/locker-price-document', [LockerPriceDocumentController::class, 'myClubDocument']);
});

Route::get('/news', [NewsController::class, 'index']);
Route::get('/news/{news}', [NewsController::class, 'show']);

Route::get('/notifications', [NotificationController::class, 'index']);

Route::get('/instructors', [InstructorController::class, 'index']);
Route::get('/instructors/{instructor}', [InstructorController::class, 'show']);

Route::get('/schedules', [ScheduleController::class, 'index']);
Route::get('/schedules/{schedule}', [ScheduleController::class, 'show']);
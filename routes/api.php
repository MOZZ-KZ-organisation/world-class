<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ClubController;
use App\Http\Controllers\InstructorController;
use App\Http\Controllers\LockerPriceDocumentController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\UserProfileController;

// Route::post('/register', [AuthController::class, 'register']);
// Route::post('/login', [AuthController::class, 'login']);
// Route::post('/verify-code', [AuthController::class, 'verifyCode']);

Route::post('/register-device', [AuthController::class, 'registerDevice']);
Route::post('/sign-in', [AuthController::class, 'signIn']);
Route::post('/confirm-phone', [AuthController::class, 'confirmPhone']);

//Route::get('/clubs', [ClubController::class, 'index']);
Route::get('/gyms', [ClubController::class, 'gymList']);
Route::get('/memberships', [MembershipController::class, 'index']);
Route::get('/memberships/detail', [MembershipController::class, 'detail']);

Route::middleware('auth:sanctum')->group(function () {
	Route::get('/user/summary', [AuthController::class, 'userSummary']);
    Route::post('/user/request-email-change', [UserProfileController::class, 'requestEmailChange']);
    Route::post('/user/confirm-email-change', [UserProfileController::class, 'confirmEmailChange']);
    Route::post('/join-club', [ClubController::class, 'join']);
    Route::get('/me/locker-price-document', [LockerPriceDocumentController::class, 'myClubDocument']);
});

Route::get('/news', [NewsController::class, 'index']);
Route::get('/news/{news}', [NewsController::class, 'show']);

Route::get('/notifications', [NotificationController::class, 'index']);

Route::get('/instructors', [InstructorController::class, 'index']);
Route::get('/instructors/{instructor}', [InstructorController::class, 'show']);

Route::get('/schedules', [ScheduleController::class, 'index']);
Route::get('/schedules/{schedule}', [ScheduleController::class, 'show']);
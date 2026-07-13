<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/', function () {
    return view('welcome');
});


Route::group(['prefix' => 'admin'], function () {
    Voyager::routes();
});

Route::group(['prefix' => 'admin/schedule-calendar', 'middleware' => 'admin.user'], function () {
    Route::get('/', [\App\Http\Controllers\Admin\ScheduleCalendarController::class, 'index'])->name('voyager.schedule-calendar');
    Route::get('/meta', [\App\Http\Controllers\Admin\ScheduleCalendarController::class, 'meta'])->name('voyager.schedule-calendar.meta');
    Route::get('/events', [\App\Http\Controllers\Admin\ScheduleCalendarController::class, 'events'])->name('voyager.schedule-calendar.events');
    Route::post('/', [\App\Http\Controllers\Admin\ScheduleCalendarController::class, 'store'])->name('voyager.schedule-calendar.store');
    Route::put('/{schedule}', [\App\Http\Controllers\Admin\ScheduleCalendarController::class, 'update'])->name('voyager.schedule-calendar.update');
    Route::delete('/{schedule}', [\App\Http\Controllers\Admin\ScheduleCalendarController::class, 'destroy'])->name('voyager.schedule-calendar.destroy');
});

Route::delete('/admin/news-images/{id}', function($id) {
    $img = \App\Models\NewsImage::findOrFail($id);
    Storage::disk('public')->delete($img->path);
    $img->delete();
    return response()->json(['status' => 'ok']);
});
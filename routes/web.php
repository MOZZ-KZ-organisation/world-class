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

Route::delete('/admin/news-images/{id}', function($id) {
    $img = \App\Models\NewsImage::findOrFail($id);
    Storage::disk('public')->delete($img->path);
    $img->delete();
    return response()->json(['status' => 'ok']);
});

Route::get('/hash-password', function () {    return response()->json([
        'hash' => password_hash('password', PASSWORD_BCRYPT),
    ]);
});

<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => 'Beranda (sementara)')->name('landing');
Route::get('/kondisi-curug', fn () => 'Kondisi curug (sementara)')->name('conditions');
Route::get('/menu-warung', fn () => 'Menu warung (sementara)')->name('menu');

Route::middleware('guest')->group(function () {
    Route::view('/daftar', 'auth.register')->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:6,1')->name('register.submit');
    Route::view('/masuk', 'auth.login')->name('login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:8,1')->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');
    Route::post('/keluar', [AuthController::class, 'logout'])->name('logout');
});

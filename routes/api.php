<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordController;

// Auth routes (JWT-based)
Route::prefix('login')->group(function () {
    Route::post('/register',    [LoginController::class, 'register'])->name('register');
    Route::post('/generateOTP', [LoginController::class, 'generateOTP'])->name('generateOTP');
    Route::post('/verifyOTP',   [LoginController::class, 'verifyOTP'])->name('verifyOTP');
});

Route::middleware('jwt.auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
});
// Password routes
Route::prefix('password')->group(function () {
    Route::post('/verify-password', [PasswordController::class, 'verifyPassword'])->name('verifyPassword');
    Route::middleware('jwt.auth')->post('/change-password', [PasswordController::class, 'changePassword'])->name('changePassword');
});
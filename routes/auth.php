<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\TwoFactorController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest:web,admin')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])->name('login.store');
    Route::get('/login/{role}', [AuthenticatedSessionController::class, 'create'])
        ->whereIn('role', ['teacher', 'student', 'guardian'])
        ->name('login.role');
    Route::post('/login/{role}', [AuthenticatedSessionController::class, 'store'])
        ->whereIn('role', ['teacher', 'student', 'guardian'])
        ->name('login.role.store');

    Route::get('/forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.update');
});

Route::get('/two-factor-challenge', [TwoFactorController::class, 'challenge'])->name('two-factor.login');
Route::post('/two-factor-challenge', [TwoFactorController::class, 'verify'])->name('two-factor.login.store');

Route::middleware('auth:web,admin')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/two-factor/setup', [TwoFactorController::class, 'setup'])->name('two-factor.setup');
    Route::post('/two-factor/confirm', [TwoFactorController::class, 'confirm'])->name('two-factor.confirm');
    Route::delete('/two-factor', [TwoFactorController::class, 'disable'])->name('two-factor.disable');
});

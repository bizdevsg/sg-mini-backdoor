<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\TwoFactorChallengeController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store'])
        ->middleware('throttle:login')
        ->name('login.store');
    Route::get('/login/verifikasi', [TwoFactorChallengeController::class, 'create'])->name('login.two-factor');
    Route::post('/login/verifikasi', [TwoFactorChallengeController::class, 'store'])
        ->middleware('throttle:10,1,two-factor')
        ->name('login.two-factor.store');
});

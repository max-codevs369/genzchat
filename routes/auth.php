<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\ConfirmablePasswordController;
use App\Http\Controllers\Auth\EmailCodeController;
use App\Http\Controllers\Auth\EmailVerificationNotificationController;
use App\Http\Controllers\Auth\EmailVerificationPromptController;
use App\Http\Controllers\Auth\LoginCodeController;
use App\Http\Controllers\Auth\PasswordCodeController;
use App\Http\Controllers\Auth\PasswordController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('register', [RegisteredUserController::class, 'store'])->middleware('throttle:6,1');

    Route::get('login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    Route::get('login/code', [LoginCodeController::class, 'show'])->name('login.code');
    Route::post('login/code', [LoginCodeController::class, 'store'])->middleware('throttle:10,1');
    Route::post('login/code/resend', [LoginCodeController::class, 'resend'])->middleware('throttle:4,1')->name('login.code.resend');

    Route::get('forgot-password', [PasswordCodeController::class, 'create'])->name('password.request');
    Route::post('forgot-password', [PasswordCodeController::class, 'store'])->middleware('throttle:6,1')->name('password.email');
    Route::get('forgot-password/code', [PasswordCodeController::class, 'show'])->name('password.code');
    Route::post('forgot-password/code', [PasswordCodeController::class, 'verify'])->middleware('throttle:10,1')->name('password.code.verify');
    Route::get('forgot-password/new', [PasswordCodeController::class, 'edit'])->name('password.reset');
    Route::post('forgot-password/new', [PasswordCodeController::class, 'update'])->middleware('throttle:10,1')->name('password.store');
    Route::post('forgot-password/code/resend', [PasswordCodeController::class, 'resend'])->middleware('throttle:4,1')->name('password.code.resend');
});

Route::middleware('auth')->group(function () {
    Route::get('verify-email', EmailVerificationPromptController::class)->name('verification.notice');
    Route::post('verify-email', EmailCodeController::class)->middleware('throttle:10,1')->name('verification.code');
    Route::post('email/verification-notification', [EmailVerificationNotificationController::class, 'store'])->middleware('throttle:4,1')->name('verification.send');

    Route::get('confirm-password', [ConfirmablePasswordController::class, 'show'])->name('password.confirm');
    Route::post('confirm-password', [ConfirmablePasswordController::class, 'store']);

    Route::put('password', [PasswordController::class, 'update'])->name('password.update');

    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
});

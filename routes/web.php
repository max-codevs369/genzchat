<?php

use App\Http\Controllers\PushController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect(auth()->check() ? '/chats' : route('login')));

Route::get('push/key', [PushController::class, 'key'])->name('push.key');
Route::post('push/renew', [PushController::class, 'renew'])->middleware('throttle:20,1')->name('push.renew');

Route::middleware('auth')->group(function () {
    Route::post('push/subscribe', [PushController::class, 'subscribe'])->middleware('throttle:30,1')->name('push.subscribe');
    Route::post('push/unsubscribe', [PushController::class, 'unsubscribe'])->middleware('throttle:30,1')->name('push.unsubscribe');
});

require __DIR__.'/auth.php';

<?php

use App\Http\Controllers\PushController;
use App\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect(auth()->check() ? '/chats' : route('login')));

Route::get('push/key', [PushController::class, 'key'])->name('push.key');
Route::post('push/renew', [PushController::class, 'renew'])->middleware('throttle:20,1')->name('push.renew');

Route::post('receipts/push/{user}/{message}', [ReceiptController::class, 'push'])->middleware(['signed', 'throttle:120,1'])->whereNumber('message')->name('receipts.push');

Route::post('call/{call}/ringing/{user}', [\App\Http\Controllers\CallController::class, 'ringingSigned'])->middleware(['signed', 'throttle:30,1'])->name('call.ringing');
Route::post('call/{call}/decline/{user}', [\App\Http\Controllers\CallController::class, 'decline'])->middleware(['signed', 'throttle:20,1'])->name('call.decline');

Route::post('group-call/{call}/decline/{user}', [\App\Http\Controllers\GroupCallController::class, 'declineSigned'])->middleware(['signed', 'throttle:20,1'])->name('group-call.decline-signed');

Route::middleware('auth')->group(function () {
    Route::post('presence/ping', [\App\Http\Controllers\PresenceController::class, 'ping'])->middleware('throttle:30,1')->name('presence.ping');
    Route::post('presence/typing', [\App\Http\Controllers\PresenceController::class, 'typing'])->middleware('throttle:60,1')->name('presence.typing');
    Route::get('status/feed', [\App\Http\Controllers\StatusController::class, 'feed'])->name('status.feed');
    Route::post('status', [\App\Http\Controllers\StatusController::class, 'store'])->middleware('throttle:20,1')->name('status.store');
    Route::post('status/{status}/view', [\App\Http\Controllers\StatusController::class, 'view'])->middleware('throttle:120,1')->name('status.view');
    Route::get('status/{status}/viewers', [\App\Http\Controllers\StatusController::class, 'viewers'])->name('status.viewers');
    Route::delete('status/{status}', [\App\Http\Controllers\StatusController::class, 'destroy'])->name('status.destroy');
    Route::get('status/{status}/media', [\App\Http\Controllers\StatusController::class, 'media'])->name('status.media');
    Route::get('call/ice', [\App\Http\Controllers\CallController::class, 'ice'])->name('call.ice');
    Route::post('call', [\App\Http\Controllers\CallController::class, 'store'])->middleware('throttle:12,1')->name('call.store');
    Route::get('call/{call}', [\App\Http\Controllers\CallController::class, 'show'])->name('call.show');
    Route::post('call/{call}/ringing', [\App\Http\Controllers\CallController::class, 'ringing'])->middleware('throttle:30,1')->name('call.ringing.me');
    Route::post('call/{call}/answer', [\App\Http\Controllers\CallController::class, 'answer'])->name('call.answer');
    Route::post('call/{call}/end', [\App\Http\Controllers\CallController::class, 'end'])->name('call.end');
    Route::post('group-call', [\App\Http\Controllers\GroupCallController::class, 'store'])->middleware('throttle:12,1')->name('group-call.store');
    Route::get('group-call/signal/{key}', [\App\Http\Controllers\GroupCallController::class, 'fetchSignal'])->name('group-call.fetch');
    Route::get('group-call/{call}', [\App\Http\Controllers\GroupCallController::class, 'show'])->name('group-call.show');
    Route::post('group-call/{call}/join', [\App\Http\Controllers\GroupCallController::class, 'join'])->name('group-call.join');
    Route::post('group-call/{call}/decline', [\App\Http\Controllers\GroupCallController::class, 'decline'])->name('group-call.decline');
    Route::post('group-call/{call}/leave', [\App\Http\Controllers\GroupCallController::class, 'leave'])->name('group-call.leave');
    Route::post('group-call/{call}/beat', [\App\Http\Controllers\GroupCallController::class, 'beat'])->middleware('throttle:20,1')->name('group-call.beat');
    Route::post('group-call/{call}/signal', [\App\Http\Controllers\GroupCallController::class, 'signal'])->middleware('throttle:120,1')->name('group-call.signal');
    Route::post('group-call/{call}/state', [\App\Http\Controllers\GroupCallController::class, 'state'])->middleware('throttle:60,1')->name('group-call.state');
    Route::post('receipts/delivered', [ReceiptController::class, 'delivered'])->middleware('throttle:60,1')->name('receipts.delivered');
    Route::post('push/subscribe', [PushController::class, 'subscribe'])->middleware('throttle:30,1')->name('push.subscribe');
    Route::post('push/unsubscribe', [PushController::class, 'unsubscribe'])->middleware('throttle:30,1')->name('push.unsubscribe');
});

require __DIR__.'/auth.php';

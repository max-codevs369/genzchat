<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return redirect()->intended(route('wirechat.chats.chats', absolute: false));
        }

        $sent = \App\Support\OneTimeCode::issueIfDue($request->user(), 'verify');

        return back()->with('status', $sent ? 'Kode baru sudah dikirim.' : 'Tunggu sebentar sebelum minta kode lagi.');
    }
}

<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EmailVerificationPromptController extends Controller
{
    /**
     * Display the email verification prompt.
     */
    public function __invoke(Request $request): RedirectResponse|View
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('wirechat.chats.chats', absolute: false));
        }

        \App\Support\OneTimeCode::issueIfDue($user, 'verify');

        return view('auth.verify-email', [
            'email' => \App\Support\OneTimeCode::mask($user->email),
            'wait' => \App\Support\OneTimeCode::secondsUntilResend($user, 'verify'),
        ]);
    }
}

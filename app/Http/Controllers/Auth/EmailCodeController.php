<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\OneTimeCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EmailCodeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->intended(route('wirechat.chats.chats', absolute: false));
        }

        $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => 'Masukkan 6 angka dari email.',
            'code.digits' => 'Kodenya harus 6 angka.',
        ]);

        $result = OneTimeCode::check($user, 'verify', $request->input('code'));

        if ($result !== 'ok') {
            throw ValidationException::withMessages(['code' => OneTimeCode::message($result)]);
        }

        $user->markEmailAsVerified();

        return redirect()->intended(route('wirechat.chats.chats', absolute: false));
    }
}

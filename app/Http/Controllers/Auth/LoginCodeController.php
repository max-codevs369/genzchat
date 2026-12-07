<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\OneTimeCode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginCodeController extends Controller
{
    public static function start(Request $request, User $user, bool $remember, bool $fresh = false): RedirectResponse
    {
        $request->session()->put('auth.pending', [
            'id' => $user->getKey(),
            'remember' => $remember,
            'fresh' => $fresh,
            'until' => now()->addMinutes(15)->getTimestamp(),
        ]);

        OneTimeCode::issueIfDue($user, 'login');

        return redirect()->route('login.code');
    }

    private function pending(Request $request): ?array
    {
        $pending = $request->session()->get('auth.pending');

        if (! $pending || $pending['until'] < now()->getTimestamp() || ! User::whereKey($pending['id'])->exists()) {
            $request->session()->forget('auth.pending');

            return null;
        }

        return $pending;
    }

    public function show(Request $request): View|RedirectResponse
    {
        if (! $pending = $this->pending($request)) {
            return redirect()->route('login')->with('status', 'Sesinya habis. Masuk lagi, ya.');
        }

        $user = User::find($pending['id']);

        return view('auth.login-code', [
            'email' => OneTimeCode::mask($user->email),
            'fresh' => $pending['fresh'],
            'wait' => OneTimeCode::secondsUntilResend($user, 'login'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $pending = $this->pending($request)) {
            return redirect()->route('login')->with('status', 'Sesinya habis. Masuk lagi, ya.');
        }

        $request->validate(['code' => ['required', 'digits:6']], [
            'code.required' => 'Masukkan 6 angka dari email.',
            'code.digits' => 'Kodenya harus 6 angka.',
        ]);

        $user = User::find($pending['id']);
        $result = OneTimeCode::check($user, 'login', $request->input('code'));

        if ($result !== 'ok') {
            throw ValidationException::withMessages(['code' => OneTimeCode::message($result)]);
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        $request->session()->forget('auth.pending');
        Auth::login($user, $pending['remember']);
        $request->session()->regenerate();

        return redirect()->intended(route('wirechat.chats.chats', absolute: false));
    }

    public function resend(Request $request): RedirectResponse
    {
        if (! $pending = $this->pending($request)) {
            return redirect()->route('login');
        }

        $sent = OneTimeCode::issueIfDue(User::find($pending['id']), 'login');

        return back()->with('status', $sent ? 'Kode baru sudah dikirim.' : 'Tunggu sebentar sebelum minta kode lagi.');
    }
}

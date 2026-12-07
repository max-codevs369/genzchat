<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\OneTimeCode;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PasswordCodeController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['email' => ['required', 'email']]);

        $email = Str::lower($request->input('email'));

        if ($user = User::where('email', $email)->first()) {
            OneTimeCode::issueIfDue($user, 'reset');
        }

        $request->session()->put('reset.email', $email);

        return redirect()->route('password.code');
    }

    public function show(Request $request): View|RedirectResponse
    {
        if (! $email = $request->session()->get('reset.email')) {
            return redirect()->route('password.request');
        }

        $user = User::where('email', $email)->first();

        return view('auth.reset-code', [
            'email' => OneTimeCode::mask($email),
            'wait' => $user ? OneTimeCode::secondsUntilResend($user, 'reset') : OneTimeCode::RESEND_AFTER,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        if (! $email = $request->session()->get('reset.email')) {
            return redirect()->route('password.request');
        }

        $request->validate([
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
        ], [
            'code.required' => 'Masukkan 6 angka dari email.',
            'code.digits' => 'Kodenya harus 6 angka.',
        ]);

        $user = User::where('email', $email)->first();
        $result = $user ? OneTimeCode::check($user, 'reset', $request->input('code')) : 'wrong';

        if ($result !== 'ok') {
            throw ValidationException::withMessages(['code' => OneTimeCode::message($result)]);
        }

        $user->forceFill([
            'password' => Hash::make($request->input('password')),
            'remember_token' => Str::random(60),
        ])->save();

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        if (config('session.driver') === 'database') {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->getKey())->delete();
        }

        event(new PasswordReset($user));
        $request->session()->forget('reset.email');

        return redirect()->route('login')->with('status', 'Kata sandi sudah diganti. Masuk pakai kata sandi baru, nanti kami kirim kode ke emailmu.');
    }

    public function resend(Request $request): RedirectResponse
    {
        $email = $request->session()->get('reset.email');
        $user = $email ? User::where('email', $email)->first() : null;
        $sent = $user ? OneTimeCode::issueIfDue($user, 'reset') : true;

        return back()->with('status', $sent ? 'Kode baru sudah dikirim.' : 'Tunggu sebentar sebelum minta kode lagi.');
    }
}

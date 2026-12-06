<x-guest-layout title="Masuk">
    <h1 class="text-[1.75rem] font-bold tracking-tight">Selamat datang kembali 👋</h1>
    <p class="mt-1.5 text-[15px] text-zinc-500 dark:text-zinc-400">Masuk untuk melanjutkan obrolanmu.</p>

    @if (session('status'))
        <p class="mt-6 rounded-xl bg-emerald-500/10 px-4 py-3 text-sm font-medium text-emerald-700 dark:text-emerald-400" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5" data-busy="Masuk…">
        @csrf

        <x-gz.field name="email" type="email" label="Email" required autofocus autocomplete="username" inputmode="email" placeholder="nama@email.com" />

        <x-gz.field name="password" type="password" label="Kata sandi" required autocomplete="current-password" placeholder="Kata sandi kamu">
            <x-slot:aside>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-sm gz-link">Lupa kata sandi?</a>
                @endif
            </x-slot:aside>
        </x-gz.field>

        <label for="remember_me" class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-zinc-600 dark:text-zinc-400">
            <input id="remember_me" type="checkbox" name="remember" checked
                class="size-[18px] rounded-md border-zinc-300 text-violet-600 focus:ring-violet-500/30 dark:border-zinc-600 dark:bg-zinc-900">
            Tetap masuk di perangkat ini
        </label>

        <button type="submit" class="gz-btn">Masuk</button>
    </form>

    <p class="mt-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
        Belum punya akun?
        <a href="{{ route('register') }}" class="gz-link">Daftar gratis</a>
    </p>
</x-guest-layout>

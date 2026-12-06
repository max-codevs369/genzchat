<x-guest-layout title="Masuk">
    <h1 class="text-center text-2xl font-semibold">Masuk</h1>
    <p class="mt-1.5 text-center text-[15px] text-[#6d7883] dark:text-[#8596a8]">Pakai email dan kata sandi yang kamu daftarkan.</p>

    @if (session('status'))
        <p class="mt-6 rounded-xl bg-emerald-500/10 px-4 py-3 text-sm font-medium text-emerald-700 dark:text-emerald-400" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('login') }}" class="mt-7 space-y-4" data-busy="Masuk…">
        @csrf

        <x-gz.field name="email" type="email" label="Email" required autofocus autocomplete="username" inputmode="email" placeholder="nama@email.com" />

        <x-gz.field name="password" type="password" label="Kata sandi" required autocomplete="current-password" placeholder="Kata sandi kamu">
            <x-slot:aside>
                @if (Route::has('password.request'))
                    <a href="{{ route('password.request') }}" class="text-sm gz-link">Lupa kata sandi?</a>
                @endif
            </x-slot:aside>
        </x-gz.field>

        <label for="remember_me" class="flex w-fit cursor-pointer items-center gap-2.5 text-sm text-[#4a5561] dark:text-[#aab6c2]">
            <input id="remember_me" type="checkbox" name="remember" checked
                class="size-[18px] rounded-[5px] border-[#c4cbd2] text-[#3390ec] focus:ring-[#3390ec]/30 dark:border-[#3a4a5a] dark:bg-[#17212b]">
            Ingat saya di HP ini
        </label>

        <button type="submit" class="gz-btn">Masuk</button>
    </form>

    <p class="mt-7 text-center text-sm text-[#6d7883] dark:text-[#8596a8]">
        Belum punya akun?
        <a href="{{ route('register') }}" class="gz-link">Daftar dulu</a>
    </p>
</x-guest-layout>

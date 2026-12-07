<x-guest-layout title="Kata sandi baru">
    <h1 class="text-center text-2xl font-semibold">Buat kata sandi baru</h1>
    <p class="mt-1.5 text-center text-[15px] text-[#6d7883] dark:text-[#8596a8]">
        Kalau <span class="font-semibold text-[#0f1419] dark:text-white">{{ $email }}</span> terdaftar, kodenya sudah kami kirim ke sana.
    </p>

    <x-gz.status />

    <form method="POST" action="{{ route('password.store') }}" class="mt-7 space-y-5" data-busy="Menyimpan…">
        @csrf
        <x-gz.code />
        <x-gz.field name="password" type="password" label="Kata sandi baru" required autocomplete="new-password" placeholder="Minimal 8 karakter" />
        <x-gz.field name="password_confirmation" type="password" label="Ulangi kata sandi baru" required autocomplete="new-password" />
        <button type="submit" class="gz-btn">Simpan kata sandi</button>
    </form>

    <x-gz.resend :action="route('password.code.resend')" :wait="$wait" />

    <p class="mt-3 text-center text-sm text-[#6d7883] dark:text-[#8596a8]">
        <a href="{{ route('password.request') }}" class="gz-link">Pakai email lain</a>
    </p>
</x-guest-layout>

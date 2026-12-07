<x-guest-layout title="Verifikasi email">
    <h1 class="text-center text-2xl font-semibold">Verifikasi email dulu</h1>
    <p class="mt-1.5 text-center text-[15px] text-[#6d7883] dark:text-[#8596a8]">
        Kami kirim 6 angka ke <span class="font-semibold text-[#0f1419] dark:text-white">{{ $email }}</span>. Masukkan kodenya, baru kamu bisa mulai chat.
    </p>
    <p class="mt-2 text-center text-sm text-[#6d7883] dark:text-[#8596a8]">Belum masuk? Coba cek folder Spam atau Promosi.</p>

    <x-gz.status />

    <form method="POST" action="{{ route('verification.code') }}" class="mt-7 space-y-5" data-busy="Mengecek…" data-code-form>
        @csrf
        <x-gz.code />
        <button type="submit" class="gz-btn">Verifikasi</button>
    </form>

    <x-gz.resend :action="route('verification.send')" :wait="$wait" />

    <form method="POST" action="{{ route('logout') }}" class="mt-3 text-center">
        @csrf
        <button type="submit" class="text-sm font-medium text-[#5f6b76] hover:underline dark:text-[#aab6c2]">Keluar, pakai email lain</button>
    </form>
</x-guest-layout>

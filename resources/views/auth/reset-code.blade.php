<x-guest-layout title="Masukkan kode">
    <h1 class="text-center text-2xl font-semibold">Cek emailmu</h1>
    <p class="mt-1.5 text-center text-[15px] text-[#6d7883] dark:text-[#8596a8]">
        Kalau <span class="font-semibold text-[#0f1419] dark:text-white">{{ $email }}</span> terdaftar, kode 6 angka sudah kami kirim ke sana.
    </p>

    <x-gz.status />

    <form method="POST" action="{{ route('password.code.verify') }}" class="mt-7 space-y-5" data-busy="Mengecek…">
        @csrf
        <x-gz.code />
        <button type="submit" class="gz-btn">Lanjut</button>
    </form>

    <x-gz.resend :action="route('password.code.resend')" :wait="$wait" />

    <p class="mt-3 text-center text-sm text-[#6d7883] dark:text-[#8596a8]">
        <a href="{{ route('password.request') }}" class="gz-link">Pakai email lain</a>
    </p>
</x-guest-layout>

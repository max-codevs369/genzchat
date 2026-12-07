<x-guest-layout title="Kode masuk">
    <h1 class="text-center text-2xl font-semibold">{{ $fresh ? 'Cek emailmu' : 'Masukkan kode' }}</h1>
    <p class="mt-1.5 text-center text-[15px] text-[#6d7883] dark:text-[#8596a8]">
        Kami kirim 6 angka ke <span class="font-semibold text-[#0f1419] dark:text-white">{{ $email }}</span>.
        {{ $fresh ? 'Masukkan kodenya untuk mengaktifkan akunmu.' : 'Ini supaya cuma kamu yang bisa masuk ke akunmu.' }}
    </p>

    <x-gz.status />

    <form method="POST" action="{{ route('login.code') }}" class="mt-7 space-y-5" data-busy="Mengecek…" data-code-form>
        @csrf
        <x-gz.code />
        <button type="submit" class="gz-btn">{{ $fresh ? 'Aktifkan akun' : 'Masuk' }}</button>
    </form>

    <x-gz.resend :action="route('login.code.resend')" :wait="$wait" />

    <p class="mt-3 text-center text-sm text-[#6d7883] dark:text-[#8596a8]">
        Emailnya salah? <a href="{{ $fresh ? route('register') : route('login') }}" class="gz-link">Ulangi</a>
    </p>
</x-guest-layout>

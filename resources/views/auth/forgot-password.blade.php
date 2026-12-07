<x-guest-layout title="Lupa kata sandi">
    <h1 class="text-center text-2xl font-semibold">Lupa kata sandi?</h1>
    <p class="mt-1.5 text-center text-[15px] text-[#6d7883] dark:text-[#8596a8]">Tulis email akunmu. Kami kirim kode 6 angka untuk membuat kata sandi baru.</p>

    <x-gz.status />

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5" data-busy="Mengirim…">
        @csrf
        <x-gz.field name="email" type="email" label="Email" required autofocus autocomplete="username" inputmode="email" placeholder="nama@email.com" />
        <button type="submit" class="gz-btn">Kirim kode</button>
    </form>

    <p class="mt-8 text-center text-sm text-[#6d7883] dark:text-[#8596a8]">
        Sudah ingat?
        <a href="{{ route('login') }}" class="gz-link">Kembali masuk</a>
    </p>
</x-guest-layout>

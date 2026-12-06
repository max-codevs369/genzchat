<x-guest-layout title="Daftar">
    <h1 class="text-center text-2xl font-semibold">Bikin akun</h1>
    <p class="mt-1.5 text-center text-[15px] text-[#6d7883] dark:text-[#8596a8]">Gratis. Setelah daftar kamu bisa langsung cari teman dan mulai chat.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-7 space-y-4" data-busy="Membuat akun…">
        @csrf

        <x-gz.field name="name" label="Nama" required autofocus autocomplete="name" maxlength="60" placeholder="Nama yang dilihat temanmu" />
        <x-gz.field name="email" type="email" label="Email" required autocomplete="username" inputmode="email" placeholder="nama@email.com" />
        <x-gz.field name="password" type="password" label="Kata sandi" required autocomplete="new-password" placeholder="Minimal 8 karakter" hint="Gunakan minimal 8 karakter." />
        <x-gz.field name="password_confirmation" type="password" label="Ulangi kata sandi" required autocomplete="new-password" placeholder="Ketik ulang kata sandi" />

        <button type="submit" class="gz-btn">Daftar</button>
    </form>

    <p class="mt-7 text-center text-sm text-[#6d7883] dark:text-[#8596a8]">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="gz-link">Masuk</a>
    </p>
</x-guest-layout>

<x-guest-layout title="Daftar">
    <h1 class="text-[1.75rem] font-bold tracking-tight">Buat akun baru ✨</h1>
    <p class="mt-1.5 text-[15px] text-zinc-500 dark:text-zinc-400">Cuma butuh semenit, langsung bisa ngobrol.</p>

    <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5" data-busy="Membuat akun…">
        @csrf

        <x-gz.field name="name" label="Nama" required autofocus autocomplete="name" maxlength="60" placeholder="Nama yang tampil ke teman" />
        <x-gz.field name="email" type="email" label="Email" required autocomplete="username" inputmode="email" placeholder="nama@email.com" />
        <x-gz.field name="password" type="password" label="Kata sandi" required autocomplete="new-password" placeholder="Minimal 8 karakter" hint="Gunakan minimal 8 karakter." />
        <x-gz.field name="password_confirmation" type="password" label="Ulangi kata sandi" required autocomplete="new-password" placeholder="Ketik ulang kata sandi" />

        <button type="submit" class="gz-btn">Daftar</button>
    </form>

    <p class="mt-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="gz-link">Masuk</a>
    </p>
</x-guest-layout>

<x-guest-layout title="Konfirmasi">
    <h1 class="text-[1.75rem] font-bold tracking-tight">Konfirmasi dulu, ya</h1>
    <p class="mt-1.5 text-[15px] text-zinc-500 dark:text-zinc-400">Ini bagian yang sensitif. Masukkan kata sandimu untuk melanjutkan.</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="mt-8 space-y-5" data-busy="Memeriksa…">
        @csrf
        <x-gz.field name="password" type="password" label="Kata sandi" required autofocus autocomplete="current-password" />
        <button type="submit" class="gz-btn">Lanjutkan</button>
    </form>
</x-guest-layout>

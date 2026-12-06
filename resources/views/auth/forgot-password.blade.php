<x-guest-layout title="Lupa kata sandi">
    <h1 class="text-[1.75rem] font-bold tracking-tight">Lupa kata sandi?</h1>
    <p class="mt-1.5 text-[15px] text-zinc-500 dark:text-zinc-400">Tulis email akunmu, kami kirim tautan untuk membuat kata sandi baru.</p>

    @if (session('status'))
        <p class="mt-6 rounded-xl bg-emerald-500/10 px-4 py-3 text-sm font-medium text-emerald-700 dark:text-emerald-400" role="status">{{ session('status') }}</p>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="mt-8 space-y-5" data-busy="Mengirim…">
        @csrf
        <x-gz.field name="email" type="email" label="Email" required autofocus autocomplete="username" inputmode="email" placeholder="nama@email.com" />
        <button type="submit" class="gz-btn">Kirim tautan</button>
    </form>

    <p class="mt-8 text-center text-sm text-zinc-500 dark:text-zinc-400">
        Sudah ingat?
        <a href="{{ route('login') }}" class="gz-link">Kembali masuk</a>
    </p>
</x-guest-layout>

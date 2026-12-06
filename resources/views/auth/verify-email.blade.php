<x-guest-layout title="Verifikasi email">
    <h1 class="text-center text-2xl font-semibold">Verifikasi email dulu</h1>
    <p class="mt-1.5 text-center text-[15px] text-[#6d7883] dark:text-[#8596a8]">Link verifikasi sudah dikirim ke <span class="font-semibold text-[#0f1419] dark:text-white">{{ auth()->user()->email }}</span>. Buka emailnya lalu klik link itu, baru kamu bisa mulai chat.</p>
    <p class="mt-3 text-center text-sm text-[#6d7883] dark:text-[#8596a8]">Belum masuk? Coba cek folder Spam atau Promosi.</p>

    @if (session('status') == 'verification-link-sent')
        <p class="mt-6 rounded-xl bg-emerald-500/10 px-4 py-3 text-sm font-medium text-emerald-700 dark:text-emerald-400" role="status">Tautan verifikasi baru sudah dikirim.</p>
    @endif

    <div class="mt-8 space-y-3">
        <form method="POST" action="{{ route('verification.send') }}" data-busy="Mengirim…">
            @csrf
            <button type="submit" class="gz-btn">Kirim ulang email</button>
        </form>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full rounded-xl px-4 py-3 text-sm font-semibold text-[#5f6b76] transition hover:bg-black/5 dark:text-[#aab6c2] dark:hover:bg-white/5">Keluar, pakai email lain</button>
        </form>
    </div>
</x-guest-layout>

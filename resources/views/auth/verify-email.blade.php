<x-guest-layout title="Verifikasi email">
    <h1 class="text-center text-2xl font-semibold">Cek email kamu 📬</h1>
    <p class="mt-1.5 text-center text-[15px] text-[#6d7883] dark:text-[#8596a8]">Kami sudah mengirim tautan verifikasi. Klik tautan itu untuk mengaktifkan akunmu.</p>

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
            <button type="submit" class="w-full rounded-xl px-4 py-3 text-sm font-semibold text-zinc-600 transition hover:bg-zinc-100 dark:text-zinc-300 dark:hover:bg-zinc-900">Keluar</button>
        </form>
    </div>
</x-guest-layout>

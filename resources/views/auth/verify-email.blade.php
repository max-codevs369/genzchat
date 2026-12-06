<x-guest-layout>
    <h2 class="text-xl font-bold text-zinc-900 dark:text-white mb-1">Verifikasi Email</h2>
    <p class="text-zinc-500 dark:text-zinc-400 text-sm mb-6">Terima kasih sudah mendaftar! Silakan verifikasi email Anda dengan mengklik link yang sudah kami kirimkan.</p>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-4 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 text-green-600 dark:text-green-400 text-sm rounded-lg px-4 py-3">
            Link verifikasi baru telah dikirim ke email Anda.
        </div>
    @endif

    <div class="space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button
                type="submit"
                class="w-full bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-lg py-2.5 text-sm transition"
            >
                Kirim Ulang Email Verifikasi
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button
                type="submit"
                class="w-full bg-zinc-100 dark:bg-zinc-800 hover:bg-zinc-200 dark:hover:bg-zinc-700 text-zinc-700 dark:text-zinc-300 font-semibold rounded-lg py-2.5 text-sm transition"
            >
                Keluar
            </button>
        </form>
    </div>
</x-guest-layout>
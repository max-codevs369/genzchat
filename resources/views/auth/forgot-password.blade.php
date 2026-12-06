<x-guest-layout>
    <h2 class="text-xl font-bold text-zinc-900 dark:text-white mb-1">Lupa Password</h2>
    <p class="text-zinc-500 dark:text-zinc-400 text-sm mb-6">Masukkan email Anda dan kami akan mengirimkan link reset password.</p>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-zinc-700 dark:text-zinc-300 mb-1">Email</label>
            <input
                id="email"
                type="email"
                name="email"
                value="{{ old('email') }}"
                required
                autofocus
                class="w-full bg-zinc-50 dark:bg-zinc-800 border border-zinc-300 dark:border-zinc-700 text-zinc-900 dark:text-white rounded-lg px-4 py-2.5 text-sm placeholder-zinc-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent transition"
                placeholder="email@contoh.com"
            >
            @error('email')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        <button
            type="submit"
            class="w-full bg-blue-600 hover:bg-blue-500 text-white font-semibold rounded-lg py-2.5 text-sm transition"
        >
            Kirim Link Reset Password
        </button>

        <p class="text-center text-sm text-zinc-500 mt-2">
            Ingat password?
            <a href="{{ route('login') }}" class="text-blue-500 hover:text-blue-400 font-medium transition">Masuk</a>
        </p>
    </form>
</x-guest-layout>
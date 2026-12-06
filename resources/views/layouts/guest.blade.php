<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
    <title>{{ isset($title) ? $title.' · '.config('app.name') : config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/guest.js'])
</head>

<body class="gz-wallpaper min-h-dvh font-sans text-[#0f1419] antialiased dark:text-white">
    <div class="flex min-h-dvh flex-col sm:items-center sm:justify-center sm:p-6">
        <main class="relative flex flex-1 flex-col bg-white px-6 pb-[max(1.5rem,env(safe-area-inset-bottom))] pt-[max(2.5rem,env(safe-area-inset-top))] dark:bg-[#17212b] sm:w-full sm:max-w-[420px] sm:flex-none sm:rounded-[28px] sm:px-10 sm:py-10 sm:shadow-[0_10px_40px_-12px_rgba(16,35,47,.35)]">
            <div class="flex flex-col items-center text-center">
                <img src="/icon-96x96.png" srcset="/icon-96x96.png 1x, /icon-192x192.png 2x" alt="{{ config('app.name') }}" width="96" height="96" fetchpriority="high" decoding="async" class="size-24">
                <p class="mt-3 text-sm font-semibold tracking-wide text-[#1f6fc5] dark:text-[#6ab3f3]">{{ config('app.name') }}</p>
            </div>

            <div class="mt-6 flex-1 sm:flex-none">
                {{ $slot }}
            </div>

            <button id="gz-install" type="button" hidden class="absolute end-3 top-3 inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-sm font-medium text-[#1f6fc5] transition hover:bg-[#3390ec]/10 dark:text-[#6ab3f3]">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14"/></svg>
                Pasang di HP
            </button>
        </main>
    </div>
</body>
</html>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('partials.head')
    <title>{{ isset($title) ? $title.' · '.config('app.name') : config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/guest.js'])
</head>

<body class="min-h-dvh bg-zinc-50 font-sans text-zinc-900 antialiased dark:bg-zinc-950 dark:text-white">
    <div class="grid min-h-dvh lg:grid-cols-[1.05fr_1fr]">

        <aside class="relative hidden overflow-hidden bg-gradient-to-br from-violet-700 via-violet-600 to-fuchsia-600 p-12 text-white lg:flex lg:flex-col lg:justify-between" aria-hidden="true">
            <div class="absolute -right-24 -top-24 size-96 rounded-full bg-white/10"></div>
            <div class="absolute -bottom-32 -left-20 size-[28rem] rounded-full bg-fuchsia-400/20"></div>

            <div class="relative flex items-center gap-3">
                <img src="/icon-192x192.png" alt="" width="44" height="44" class="size-11 rounded-2xl shadow-lg shadow-black/20">
                <span class="text-xl font-bold tracking-tight">{{ config('app.name') }}</span>
            </div>

            <div class="relative mx-auto w-full max-w-md space-y-3">
                <div class="w-fit max-w-[80%] rounded-2xl rounded-bl-md bg-white/15 px-4 py-2.5 text-[15px] backdrop-blur-sm">Nanti malam jadi nonton? 🍿</div>
                <div class="ms-auto w-fit max-w-[80%] rounded-2xl rounded-br-md bg-white px-4 py-2.5 text-[15px] text-violet-800 shadow-lg">Jadi dong, aku pesan tiketnya sekarang</div>
                <div class="w-fit max-w-[80%] rounded-2xl rounded-bl-md bg-white/15 px-4 py-2.5 text-[15px] backdrop-blur-sm">Mantap, kabari di grup ya!</div>
            </div>

            <div class="relative">
                <h2 class="text-3xl font-bold leading-tight tracking-tight">Ngobrol cepat,<br>tetap nyambung kapan saja.</h2>
                <ul class="mt-6 space-y-2.5 text-[15px] text-white/85">
                    <li class="flex gap-2.5"><span>⚡</span>Pesan masuk saat itu juga, tanpa perlu muat ulang</li>
                    <li class="flex gap-2.5"><span>🔔</span>Notifikasi tetap datang walau aplikasi ditutup</li>
                    <li class="flex gap-2.5"><span>👥</span>Obrolan pribadi dan grup, lengkap dengan foto dan file</li>
                </ul>
            </div>
        </aside>

        <main class="flex flex-col px-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] pt-[max(1.5rem,env(safe-area-inset-top))] sm:px-8">
            <div class="flex items-center justify-between lg:justify-end">
                <a href="{{ url('/') }}" class="flex items-center gap-2.5 lg:hidden">
                    <img src="/icon-192x192.png" alt="" width="36" height="36" class="size-9 rounded-xl">
                    <span class="text-lg font-bold tracking-tight">{{ config('app.name') }}</span>
                </a>
                <button id="gz-install" type="button" hidden
                    class="inline-flex items-center gap-1.5 rounded-full border border-zinc-200 bg-white px-3.5 py-1.5 text-sm font-medium shadow-sm transition hover:border-violet-300 hover:text-violet-700 dark:border-zinc-800 dark:bg-zinc-900 dark:hover:text-violet-300">
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4" aria-hidden="true"><path d="M10.75 2.75a.75.75 0 0 0-1.5 0v8.614L6.295 8.235a.75.75 0 1 0-1.09 1.03l4.25 4.5a.75.75 0 0 0 1.09 0l4.25-4.5a.75.75 0 0 0-1.09-1.03l-2.955 3.129V2.75Z"/><path d="M3.5 12.75a.75.75 0 0 0-1.5 0v2.5A2.75 2.75 0 0 0 4.75 18h10.5A2.75 2.75 0 0 0 18 15.25v-2.5a.75.75 0 0 0-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5Z"/></svg>
                    Pasang aplikasi
                </button>
            </div>

            <div class="mx-auto flex w-full max-w-[400px] flex-1 flex-col justify-center py-10">
                {{ $slot }}
            </div>

            <p class="text-center text-xs text-zinc-400 dark:text-zinc-500">© {{ date('Y') }} {{ config('app.name') }}</p>
        </main>
    </div>
</body>
</html>

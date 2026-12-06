<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />
    <script>
        if (window.matchMedia('(prefers-color-scheme: dark)').matches) {
            document.documentElement.classList.add('dark');
        }
        window.matchMedia('(prefers-color-scheme: dark)').addEventListener('change', e => {
            e.matches ? document.documentElement.classList.add('dark') : document.documentElement.classList.remove('dark');
        });
    </script>
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="manifest" href="/manifest.json">
    <meta name="theme_color" content="#ffffff">
    @laravelPwa
</head>

<body class="font-sans antialiased min-h-screen bg-zinc-100 dark:bg-zinc-950 transition-colors">

    <div id="install-banner" class="hidden fixed top-0 left-0 right-0 bg-white dark:bg-zinc-900 border-b border-zinc-200 dark:border-zinc-800 px-4 py-3 shadow-md z-50">
        <div class="flex items-center justify-between gap-3 max-w-md mx-auto">
            <div class="flex items-center gap-3">
                <div>
                    <p class="text-sm font-semibold text-zinc-900 dark:text-white">Install {{ config('app.name') }}</p>
                    <p class="text-xs text-zinc-500 dark:text-zinc-400" id="install-instruction">Tambahkan ke layar utama</p>
                </div>
            </div>
            <div class="flex gap-2 shrink-0">
                <button onclick="dismissBanner()" class="text-xs text-zinc-500 hover:text-zinc-700 dark:hover:text-zinc-300 px-2 py-1">
                    Nanti
                </button>
                <button id="install-btn" onclick="installApp()" class="text-xs bg-blue-600 hover:bg-blue-500 text-white font-semibold px-3 py-1.5 rounded-lg transition">
                    Install
                </button>
            </div>
        </div>
    </div>

    <div class="min-h-screen flex items-center justify-center">
        <div class="w-full max-w-md px-6 py-8">
            <div class="text-center mb-8">
                <h1 class="text-2xl font-bold text-zinc-900 dark:text-white">{{ config('app.name') }}</h1>
                <p class="text-zinc-500 dark:text-zinc-400 text-sm mt-1">Terhubung dengan siapa saja, kapan saja</p>
            </div>

            <div class="bg-white dark:bg-zinc-900 border border-zinc-200 dark:border-zinc-800 rounded-2xl p-6 shadow-lg">
                {{ $slot }}
            </div>
        </div>
    </div>

    <script>
        let deferredPrompt;
        const banner = document.getElementById('install-banner');
        const instruction = document.getElementById('install-instruction');
        const installBtn = document.getElementById('install-btn');

        const isIos = /iphone|ipad|ipod/i.test(navigator.userAgent);
        const isSafari = /safari/i.test(navigator.userAgent) && !/chrome/i.test(navigator.userAgent);

        function dismissBanner() {
            banner.classList.add('hidden');
            localStorage.setItem('installDismissed', '1');
        }

        function isStandalone() {
            return window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone;
        }

        function showBanner() {
            if (isStandalone()) return; 
            if (localStorage.getItem('installDismissed')) return; 
            
            banner.classList.remove('hidden');
            installBtn.classList.remove('hidden'); 
        }

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            instruction.textContent = 'Tambahkan ke layar utama';
            showBanner();
        });

        setTimeout(() => {
            showBanner();
        }, 500);

        function installApp() {
            if (deferredPrompt) {
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then((choiceResult) => {
                    if (choiceResult.outcome === 'accepted') {
                        banner.classList.add('hidden');
                    }
                    deferredPrompt = null;
                });
            } else {
                if (isIos) {
                    alert('Untuk install di iOS:\n\n1. Ketuk ikon Bagikan (Share) di menu bawah.\n2. Pilih "Tambah ke Layar Utama" (Add to Home Screen).');
                } else {
                    alert('Untuk install:\n\nBuka menu browser Anda (titik tiga di pojok), lalu pilih "Tambah ke Layar Utama" atau "Install App".');
                }
            }
        }
    </script>
</body>

</html>
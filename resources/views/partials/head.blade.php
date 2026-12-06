<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover, interactive-widget=resizes-content">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="GenZ Chat, tempat ngobrol bareng teman: chat pribadi dan grup, pesan suara, stiker, foto, dan notifikasi yang tetap masuk walau aplikasinya ditutup.">
<meta name="theme-color" content="#ffffff" media="(prefers-color-scheme: light)">
<meta name="theme-color" content="#17212b" media="(prefers-color-scheme: dark)">
<meta name="color-scheme" content="light dark">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="GenZ Chat">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<link rel="manifest" href="/manifest.json">
<link rel="icon" href="/favicon.ico" sizes="48x48">
<link rel="icon" href="/icon-192x192.png" type="image/png" sizes="192x192">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<script>
    (function () {
        var media = window.matchMedia('(prefers-color-scheme: dark)');
        var apply = function () { document.documentElement.classList.toggle('dark', media.matches); };
        apply();
        media.addEventListener('change', apply);
        document.addEventListener('livewire:navigated', apply);
    })();
</script>

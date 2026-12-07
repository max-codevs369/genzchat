<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
@php
    $currentPanel = \Wirechat\Wirechat\Facades\Wirechat::currentPanel();
    $title = $currentPanel->getHeading() ? $currentPanel->getHeading().' · '.config('app.name') : config('app.name');
@endphp
<head>
    @include('partials.head')
    @auth
        <meta name="gz-user-channel" content="{{ $currentPanel->getId() }}.participant.{{ \Wirechat\Wirechat\Helpers\MorphClassResolver::encode(auth()->user()->getMorphClass()) }}.{{ auth()->id() }}">
    @endauth
    <title>{{ $title }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    @wirechatStyles(panel: $panel)
</head>

<body x-data x-cloak class="font-sans antialiased">
    <div class="min-h-dvh bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-primary)]">
        <main class="h-dvh pt-[env(safe-area-inset-top)]">
            @yield('content', $slot ?? null)
        </main>
    </div>

    @auth
        @include('partials.gz-overlays')
    @endauth

    @livewireScripts
    @wirechatAssets(panel: $panel)
</body>
</html>

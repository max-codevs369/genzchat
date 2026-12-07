@props(['name', 'class' => 'size-4'])
@php
    $paths = [
        'camera' => '<path d="M4 8.5h2.6l1.6-2.3h7.6l1.6 2.3H20a1 1 0 0 1 1 1V18a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9.5a1 1 0 0 1 1-1Z"/><circle cx="12" cy="13.3" r="3.3"/>',
        'video' => '<rect x="2.75" y="6.25" width="13" height="11.5" rx="2.75"/><path d="m15.75 10.5 4.6-2.9a.6.6 0 0 1 .9.5v7.8a.6.6 0 0 1-.9.5l-4.6-2.9"/>',
        'mic' => '<rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21"/>',
        'file' => '<path d="M14 3.5H7.5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h9a2 2 0 0 0 2-2V8Z"/><path d="M14 3.5V8h4.5"/>',
        'sticker' => '<path d="M20.5 12.5a8 8 0 1 1-9-9"/><path d="M20.5 12.5h-4a5 5 0 0 1-5-5v-4"/><path d="M8.5 14.5s1.2 1.5 3.5 1.5"/>',
        'blocked' => '<circle cx="12" cy="12" r="8.5"/><path d="m6 18 12-12"/>',
        'phone' => '<path d="M6.6 3.5h2.2l1.6 4.2-2 1.4a11.5 11.5 0 0 0 6.5 6.5l1.4-2 4.2 1.6v2.2a2.1 2.1 0 0 1-2.3 2.1A16.6 16.6 0 0 1 4.5 5.8a2.1 2.1 0 0 1 2.1-2.3Z"/>',
        'arrow-out' => '<path d="M7 17 17 7M9 7h8v8"/>',
        'arrow-in' => '<path d="M17 7 7 17M15 17H7V9"/>',
    ];
@endphp
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" {{ $attributes->merge(['class' => 'shrink-0 '.$class]) }}>{!! $paths[$name] ?? '' !!}</svg>

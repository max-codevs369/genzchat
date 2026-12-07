@php
    $gzPreview = \App\Support\Receipts::preview($lastMessage);
    $gzTick = null;
    if ($belongsToAuth && !$conversation->isSelfConversation()) {
        $gzMine = $conversation->participant($this->auth);
        $gzTick = $gzMine ? \App\Support\Receipts::tick($lastMessage, \App\Support\Receipts::state($conversation->id, $gzMine->getKey())) : null;
    }
    $gzUnread = $showUnreadStatus && !$belongsToAuth;
@endphp
<div class="flex items-center gap-1.5" data-gz-preview="{{ $conversation->id }}">
    @if ($gzTick)
        <span class="gz-list-ticks" data-gz-conv="{{ $conversation->id }}"><x-gz.ticks :ts="\App\Support\Receipts::ms($lastMessage->created_at)" :state="$gzTick" /></span>
    @elseif (!$belongsToAuth && $group !== null)
        <span class="shrink-0 text-sm text-[var(--gz-text)]">{{ \Illuminate\Support\Str::before($lastMessage->sendable?->wirechat_name ?? '', ' ') }}:</span>
    @endif

    <p dusk="messagePreviewBody" @class(['truncate text-sm', 'font-medium text-[var(--gz-text)]' => $gzUnread, 'text-[var(--gz-muted)]' => !$gzUnread])><x-gz.preview :message="$lastMessage" /></p>

    <span dusk="messagePreviewTime" @class(['ms-auto shrink-0 ps-1 text-xs', 'font-semibold text-[var(--wc-brand-primary)]' => $gzUnread, 'text-[var(--gz-muted)]' => !$gzUnread])>
        @if ($lastMessage->created_at->isToday())
            {{ $lastMessage->created_at->format('H:i') }}
        @elseif ($lastMessage->created_at->isYesterday())
            Kemarin
        @elseif ($lastMessage->created_at->gt(now()->subWeek()))
            {{ $lastMessage->created_at->translatedFormat('D') }}
        @else
            {{ $lastMessage->created_at->format('d/m/y') }}
        @endif
    </span>
</div>

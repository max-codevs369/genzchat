<span @class(['gz-meta', 'is-floating' => $floating ?? false, 'is-pinned' => $inText ?? false])>
    @if (isset($this->extras['stars'][$message->id]))
        <svg class="gz-meta-star" viewBox="0 0 24 24" fill="currentColor" aria-label="Berbintang"><path d="m12 3.8 2.5 5.1 5.6.8-4 4 .9 5.6-5-2.7-5 2.7.9-5.6-4-4 5.6-.8Z"/></svg>
    @endif
    @if ($message->edited_at && !$message->revoked_at)
        <span class="gz-meta-edited">diedit</span>
    @endif
    <time datetime="{{ $message->created_at?->toIso8601String() }}">{{ $message->created_at?->format('H:i') }}</time>
    @if ($belongsToAuth)
        <x-gz.ticks :ts="\App\Support\Receipts::ms($message->created_at)" :state="$tick" />
    @endif
</span>

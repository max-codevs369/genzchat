<span @class(['gz-meta', 'is-floating' => $floating ?? false, 'is-pinned' => $inText ?? false])>
    <time datetime="{{ $message->created_at?->toIso8601String() }}">{{ $message->created_at?->format('H:i') }}</time>
    @if ($belongsToAuth)
        <x-gz.ticks :ts="\App\Support\Receipts::ms($message->created_at)" :state="$tick" />
    @endif
</span>

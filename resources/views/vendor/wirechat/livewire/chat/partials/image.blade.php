<div class="gz-media">
    <a href="{{ $attachment?->url }}" target="_blank" rel="noopener" class="block">
        <img loading="lazy" decoding="async" src="{{ $attachment?->url }}" alt="Foto dari {{ $belongsToAuth ? 'kamu' : ($message->sendable?->wirechat_name ?? 'pengguna') }}">
    </a>
    @unless ($message->body)
        @include('wirechat::livewire.chat.partials.gz-meta', ['message' => $message, 'belongsToAuth' => $belongsToAuth, 'tick' => $tick, 'floating' => true])
    @endunless
</div>

@if ($parent)
    <button type="button" wire:click="jumpToMessage({{ $parent->id }})" class="gz-quote">
        <span class="gz-quote-name">{{ $parent->ownedBy($this->auth) ? 'Kamu' : ($parent->sendable?->wirechat_name ?? 'Pengguna') }}</span>
        <span class="gz-quote-text">{{ \App\Support\Receipts::preview($parent) }}</span>
    </button>
@endif

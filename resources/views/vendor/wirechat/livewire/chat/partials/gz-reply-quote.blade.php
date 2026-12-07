@if ($parent)
    <button type="button" wire:click="jumpToMessage({{ $parent->id }})" class="gz-quote">
        <span class="gz-quote-name">{{ $parent->ownedBy($this->auth) ? 'Kamu' : ($parent->sendable?->wirechat_name ?? 'Pengguna') }}</span>
        <span class="gz-quote-text"><x-gz.preview :message="$parent" /></span>
    </button>
@endif

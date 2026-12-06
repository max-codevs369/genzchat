<a href="{{ $attachment?->url }}" download="{{ $attachment->original_name }}" class="gz-file">
    <span class="gz-file-icon" aria-hidden="true">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-5"><path d="M12 4v11m0 0-4-4m4 4 4-4M5 20h14"/></svg>
    </span>
    <span class="min-w-0 flex-1">
        <span class="block truncate text-[15px] font-medium">{{ $attachment->original_name }}</span>
        <span class="block text-xs uppercase text-[var(--gz-muted)]">{{ pathinfo($attachment->original_name, PATHINFO_EXTENSION) ?: 'berkas' }}</span>
    </span>
</a>
@unless ($message->body)
    <div class="flex justify-end px-2 pb-1">@include('wirechat::livewire.chat.partials.gz-meta', ['message' => $message, 'belongsToAuth' => $belongsToAuth, 'tick' => $tick])</div>
@endunless

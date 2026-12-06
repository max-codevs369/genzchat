@php
    $peaks = $meta['peaks'] ?? [];
    if (count($peaks) < 8) {
        $peaks = array_map(fn ($i) => 30 + (crc32($message->id.'-'.$i) % 60), range(0, 39));
    }
@endphp
<div class="gz-voice" x-data="gzVoice({{ (int) ($meta['duration'] ?? 0) }})" wire:ignore.self>
    <button type="button" class="gz-voice-play" @click="toggle()" :aria-label="playing ? 'Jeda' : 'Putar pesan suara'">
        <svg x-show="!playing" viewBox="0 0 24 24" fill="currentColor" class="size-5 translate-x-px"><path d="M8 5.6v12.8a1 1 0 0 0 1.5.9l10-6.4a1 1 0 0 0 0-1.8l-10-6.4A1 1 0 0 0 8 5.6Z"/></svg>
        <svg x-show="playing" x-cloak viewBox="0 0 24 24" fill="currentColor" class="size-5"><rect x="6.5" y="5" width="4" height="14" rx="1.2"/><rect x="13.5" y="5" width="4" height="14" rx="1.2"/></svg>
    </button>
    <div class="min-w-0 flex-1">
        <div class="gz-voice-wave" x-ref="wave" @click="seek($event)" @keydown.right.prevent="nudge(3)" @keydown.left.prevent="nudge(-3)" role="slider" tabindex="0" aria-label="Posisi pesan suara" :aria-valuenow="Math.round(progress * 100)" aria-valuemin="0" aria-valuemax="100">
            @foreach ($peaks as $i => $peak)
                <i style="height: {{ max(14, (int) $peak) }}%" :class="{{ $i }} / {{ count($peaks) }} < progress && 'is-played'"></i>
            @endforeach
        </div>
        <div class="gz-voice-foot">
            <span class="tabular-nums" x-text="label">{{ \App\Support\Receipts::duration((int) ($meta['duration'] ?? 0)) }}</span>
            <button type="button" class="gz-voice-rate" x-show="playing || position > 0" x-cloak @click="cycleRate()" x-text="rate + '×'" aria-label="Ubah kecepatan putar"></button>
            @include('wirechat::livewire.chat.partials.gz-meta', ['message' => $message, 'belongsToAuth' => $belongsToAuth, 'tick' => $tick])
        </div>
    </div>
    <audio x-ref="audio" preload="none" src="{{ $attachment->url }}"></audio>
</div>

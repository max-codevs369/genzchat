@if (!$belongsToAuth && $isGroup && !$sameAsPrevious)
    @php $senderPalette = ['#e17076', '#7bc862', '#e5a64e', '#65aadd', '#a695e7', '#ee7aae', '#6ec9cb', '#faa774']; @endphp
    <p class="gz-sender" style="color: {{ $senderPalette[crc32((string) $message->sendable_id) % 8] }}">{{ $message->sendable?->wirechat_name }}</p>
@endif

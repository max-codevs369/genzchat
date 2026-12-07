@if (!$belongsToAuth && $isGroup && !$sameAsPrevious)
    @php $senderPalette = ['#e17076', '#7bc862', '#e5a64e', '#65aadd', '#a695e7', '#ee7aae', '#6ec9cb', '#faa774']; @endphp
    <p class="gz-sender" style="color: {{ $senderPalette[crc32((string) $message->sendable_id) % 8] }}">{{ $message->sendable?->wirechat_name }}</p>
@endif
@if ($message->forwarded && !$message->revoked_at)
    <p class="gz-forwarded"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 14l5-5-5-5"/><path d="M20 9H9.5A5.5 5.5 0 0 0 4 14.5V20"/></svg>Diteruskan</p>
@endif

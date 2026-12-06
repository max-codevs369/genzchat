@props(['ts', 'state' => 'sent'])
<span class="gz-ticks" data-gz-tick data-ts="{{ $ts }}" data-state="{{ $state }}" role="img" aria-label="{{ ['sent' => 'Terkirim', 'delivered' => 'Diterima', 'read' => 'Dibaca'][$state] ?? 'Terkirim' }}">
    <svg viewBox="0 0 18 12" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path class="gz-tick-1" d="M1.6 6.6 4.6 9.6 11 2.4"/><path class="gz-tick-2" d="M7.6 9.1l.5.5L14.5 2.4"/></svg>
</span>

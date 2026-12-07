@props(['message'])
@php $gzIcon = \App\Support\Receipts::icon($message); @endphp
@if ($gzIcon)<x-gz.icon :name="$gzIcon" class="me-1 inline-block size-[1.05em] -translate-y-px align-middle" />@endif{{ \App\Support\Receipts::preview($message) }}

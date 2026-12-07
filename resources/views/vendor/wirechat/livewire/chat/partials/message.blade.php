@use('Wirechat\Wirechat\Facades\Wirechat')
@php
    $body = (string) ($message?->body ?? '');
    $segments = ($this->panel()->canParseMessageUrls() && Wirechat::containsLink($body))
        ? Wirechat::linkifyMessage($body)
        : [['text' => $body, 'href' => null, 'is_link' => false]];
@endphp
<div @class(['gz-bubble', 'has-tail' => !$sameAsNext])>
    @if ($showQuote ?? true)
        @include('wirechat::livewire.chat.partials.gz-sender')
        @include('wirechat::livewire.chat.partials.gz-reply-quote')
    @endif
    <div class="gz-text" dusk="message-text">@foreach ($segments as $segment)@if ($segment['is_link'])<a dusk="message-link" target="_blank" rel="noopener noreferrer" href="{{ $segment['href'] }}">{{ $segment['text'] }}</a>@else{{ $segment['text'] }}@endif@endforeach<span @class(['gz-meta-spacer', 'is-edited' => $message->edited_at, 'is-starred' => isset($this->extras['stars'][$message->id])]) aria-hidden="true"></span></div>
    @include('wirechat::livewire.chat.partials.gz-meta', ['message' => $message, 'belongsToAuth' => $belongsToAuth, 'tick' => $tick, 'inText' => true])
</div>

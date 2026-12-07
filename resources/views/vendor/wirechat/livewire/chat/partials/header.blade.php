@use('Wirechat\Wirechat\Facades\Wirechat')

@php
    $group = $conversation->group;
@endphp

<header
    class="w-full   sticky inset-x-0 flex pb-[5px] pt-[7px] top-0 z-10 bg-[var(--wc-light-primary)] dark:bg-[var(--wc-dark-secondary)]  border-[var(--wc-light-border)] dark:border-[var(--wc-dark-secondary)]   border-b">

    <div class="  flex  w-full items-center   px-2 py-2   lg:px-4 gap-2 md:gap-5 ">

        {{-- Return --}}
        @if ($this->isWidget())
            <button
                type="button"
                aria-label="{{ __('wirechat::chat.actions.close_chat.label') }}"
                @click="$dispatch('close-chat',{conversation: {{json_encode($conversation->id)}} })"
                dusk="return_to_home_button_dispatch"
                class="shrink-0 cursor-pointer dark:text-white"
                id="chatReturn">
                <x-wirechat::icons.chevron-left />
            </button>
        @else
            <a wire:navigate
                href="{{ $this->panel()->chatsRoute() }}"
                aria-label="{{ __('wirechat::chat.actions.close_chat.label') }}"
                dusk="return_to_home_button_link"
                class="shrink-0 cursor-pointer dark:text-white lg:hidden"
                id="chatReturn">
                <x-wirechat::icons.chevron-left />
            </a>
        @endif

        {{-- Receiver wirechat::Avatar --}}
        <section class="flex min-w-0 w-full items-center gap-1">
            <div class="min-w-0 flex-1 relative">

                {{-- Group --}}
                @if ($conversation->isGroup())
                    <x-wirechat::actions.show-group-info 
                        conversation="{{ $conversation->id }}"
                        widget="{{ $this->isWidget() }}"
                         panel="{{$this->panel}}"
                        >
                        <div class="flex items-center gap-2 cursor-pointer ">
                            <x-wirechat::avatar disappearing="{{ $conversation->hasDisappearingTurnedOn() }}"
                                :group="true" :src="$group?->cover_url ?? null "
                                class="h-8 w-8 lg:w-10 lg:h-10 " />
                            @php $gzMembers = \App\Support\Contacts::conversationUsers($conversation->id, auth()->user())->map(fn ($u) => strtok($u->name, ' '))->take(6)->implode(', '); @endphp
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-[16px] leading-tight text-[var(--gz-text)] truncate">{{ $group?->name }}</p>
                                <p class="gz-sub" data-gz-sub data-conv="{{ $conversation->id }}" data-group="1" data-idle="Kamu, {{ $gzMembers }}">Kamu, {{ $gzMembers }}</p>
                            </div>
                        </div>
                    </x-wirechat::actions.show-group-info>
                @else
                    {{-- Not Group --}}
                    <x-wirechat::actions.show-chat-info 
                    conversation="{{ $conversation->id }}"
                        widget="{{ $this->isWidget() }}"
                        panel="{{$this->panel}}">
                        <div class="flex items-center gap-2 cursor-pointer ">
                            <x-wirechat::avatar disappearing="{{ $conversation->hasDisappearingTurnedOn() }}"
                                :group="false" :src="$receiver?->wirechat_avatar_url ?? null"
                                class="h-8 w-8 lg:w-10 lg:h-10 " />
                            @php $gzSeen = $conversation->isSelfConversation() ? 'Pesan untuk diri sendiri' : (\App\Support\Contacts::lastSeen($receiver) ?? ''); @endphp
                            <div class="min-w-0 flex-1">
                                <p class="font-semibold text-[16px] leading-tight text-[var(--gz-text)] truncate">{{ $receiver?->wirechat_name }} @if ($conversation->isSelfConversation()) (Kamu) @endif</p>
                                <p class="gz-sub" data-gz-sub data-conv="{{ $conversation->id }}" @unless ($conversation->isSelfConversation()) data-peer="{{ $receiver?->getKey() }}" @endunless data-idle="{{ $gzSeen }}">{{ $gzSeen }}</p>
                            </div>
                        </div>
                    </x-wirechat::actions.show-chat-info>
                @endif


            </div>

            {{-- Header Actions --}}
            <div class="flex shrink-0 gap-0.5 items-center ml-auto">
                @if (! $conversation->isGroup() && ! $conversation->isSelfConversation() && $receiver)
                    <button type="button" class="gz-icon-btn max-[359px]:hidden" data-gz-call="video" data-conv="{{ $conversation->id }}" data-name="{{ $receiver->name }}" data-avatar="{{ $receiver->getAvatarUrl() }}" data-initials="{{ $receiver->initials() }}" aria-label="Panggilan video" title="Panggilan video">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-[22px]" aria-hidden="true"><rect x="2.75" y="6.25" width="13" height="11.5" rx="2.75"/><path d="m15.75 10.5 4.6-2.9a.6.6 0 0 1 .9.5v7.8a.6.6 0 0 1-.9.5l-4.6-2.9"/></svg>
                    </button>
                    <button type="button" class="gz-icon-btn" data-gz-call="voice" data-conv="{{ $conversation->id }}" data-name="{{ $receiver->name }}" data-avatar="{{ $receiver->getAvatarUrl() }}" data-initials="{{ $receiver->initials() }}" aria-label="Panggilan suara" title="Panggilan suara">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-[22px]" aria-hidden="true"><path d="M6.6 3.5h2.2l1.6 4.2-2 1.4a11.5 11.5 0 0 0 6.5 6.5l1.4-2 4.2 1.6v2.2a2.1 2.1 0 0 1-2.3 2.1A16.6 16.6 0 0 1 4.5 5.8a2.1 2.1 0 0 1 2.1-2.3Z"/></svg>
                    </button>
                @endif
                @if ($conversation->isGroup())
                    <button type="button" class="gz-icon-btn max-[359px]:hidden" data-gz-gcall="video" data-conv="{{ $conversation->id }}" aria-label="Panggilan video grup" title="Panggilan video grup">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-[22px]" aria-hidden="true"><rect x="2.75" y="6.25" width="13" height="11.5" rx="2.75"/><path d="m15.75 10.5 4.6-2.9a.6.6 0 0 1 .9.5v7.8a.6.6 0 0 1-.9.5l-4.6-2.9"/></svg>
                    </button>
                    <button type="button" class="gz-icon-btn" data-gz-gcall="voice" data-conv="{{ $conversation->id }}" aria-label="Panggilan suara grup" title="Panggilan suara grup">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-[22px]" aria-hidden="true"><path d="M6.6 3.5h2.2l1.6 4.2-2 1.4a11.5 11.5 0 0 0 6.5 6.5l1.4-2 4.2 1.6v2.2a2.1 2.1 0 0 1-2.3 2.1A16.6 16.6 0 0 1 4.5 5.8a2.1 2.1 0 0 1 2.1-2.3Z"/></svg>
                    </button>
                @endif
                <x-wirechat::dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button type="button" class="gz-icon-btn" aria-label="Menu obrolan" title="Menu obrolan">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="1.9" stroke="currentColor" class="size-6">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M12 6.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5ZM12 12.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5ZM12 18.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5Z" />
                            </svg>

                        </button>
                    </x-slot>
                    <x-slot name="content">


                        @if ($conversation->isGroup())
                            {{-- Open group info button --}}
                            <x-wirechat::actions.show-group-info conversation="{{ $conversation->id }}"
                                widget="{{ $this->isWidget() }}">
                                <button class="w-full text-start">
                                    <x-wirechat::dropdown-link>
                                        {{ __('wirechat::chat.actions.open_group_info.label') }}
                                    </x-wirechat::dropdown-link>
                                </button>
                            </x-wirechat::actions.show-group-info>
                        @else
                            {{-- Open chat info button --}}
                            <x-wirechat::actions.show-chat-info conversation="{{ $conversation->id }}"
                                widget="{{ $this->isWidget() }}">
                                <button class="w-full text-start">
                                    <x-wirechat::dropdown-link>
                                        {{ __('wirechat::chat.actions.open_chat_info.label') }}
                                    </x-wirechat::dropdown-link>
                                </button>
                            </x-wirechat::actions.show-chat-info>
                        @endif


                        @if ($this->isWidget())
                            <x-wirechat::dropdown-link @click="$dispatch('close-chat',{conversation: {{json_encode($conversation->id)}} })">
                                @lang('wirechat::chat.actions.close_chat.label')
                            </x-wirechat::dropdown-link>
                        @else
                            <x-wirechat::dropdown-link href="{{ $this->panel()->chatsRoute()  }}" class="shrink-0">
                                @lang('wirechat::chat.actions.close_chat.label')
                            </x-wirechat::dropdown-link>
                        @endif


                        {{-- Only show delete and clear if conversation is NOT group --}}
                        @if (!$conversation->isGroup())
                            @if($this->panel()->hasClearChatAction())
                            <button dusk="clear-chat-action" class="w-full" wire:click="clearConversation"
                                wire:confirm="{{ __('wirechat::chat.actions.clear_chat.confirmation_message') }}">

                                <x-wirechat::dropdown-link>
                                    @lang('wirechat::chat.actions.clear_chat.label')
                                </x-wirechat::dropdown-link>
                            </button>
                            @endif

                           @if($this->panel()->hasDeleteChatAction())
                            <button dusk="delete-chat-action" wire:click="deleteConversation"
                                wire:confirm="{{ __('wirechat::chat.actions.delete_chat.confirmation_message') }}"
                                class="w-full text-start">

                                <x-wirechat::dropdown-link class="text-red-500 dark:text-red-500">
                                    @lang('wirechat::chat.actions.delete_chat.label')
                                </x-wirechat::dropdown-link>

                            </button>
                           @endif

                        @endif


                        @if ($conversation->isGroup() && !$this->auth->isOwnerOf($conversation))
                            <button wire:click="exitConversation"
                                wire:confirm="{{ __('wirechat::chat.actions.exit_group.confirmation_message') }}"
                                class="w-full text-start ">

                                <x-wirechat::dropdown-link class="text-red-500 dark:text-gray-500">
                                    @lang('wirechat::chat.actions.exit_group.label')
                                </x-wirechat::dropdown-link>

                            </button>
                        @endif

                    </x-slot>
                </x-wirechat::dropdown>

            </div>
        </section>


    </div>

</header>

@use("Wirechat\Wirechat\Facades\Wirechat")

<header class="px-3 z-10 sticky top-0 w-full py-2" dusk="header" x-data="{ showProfile: false }">

    <section class="justify-between flex items-center pb-2">

        @if (isset($heading))
            <div class="flex items-center gap-2 truncate" wire:ignore>
                <h2 class="text-[1.4rem] font-bold dark:text-white" dusk="heading">{{$heading}}</h2>
            </div>
        @endif

        <div class="flex gap-x-4 items-center">

            <button @click="showProfile = !showProfile" class="flex items-center focus:outline-hidden">
                <img 
                    src="{{ Auth::user()->avatar ? Storage::url(Auth::user()->avatar) : 'https://ui-avatars.com/api/?name='.urlencode(Auth::user()->name).'&size=32' }}" 
                    class="w-7 h-7 rounded-full object-cover"
                >
            </button>

            {{-- Logout --}}
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="flex items-center focus:outline-hidden">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5 sm:size-6 dark:text-white">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0 0 13.5 3h-6a2.25 2.25 0 0 0-2.25 2.25v13.5A2.25 2.25 0 0 0 7.5 21h6a2.25 2.25 0 0 0 2.25-2.25V15M12 9l-3 3m0 0 3 3m-3-3h12.75" />
                    </svg>
                </button>
            </form>

            {{-- Panel-action:Create Chat Action--}}
            @if ($createChatAction)
            <x-wirechat::actions.new-chat widget="{{$this->isWidget()}}" panel="{{$this->panel}}" >
                <button id="open-new-chat-modal-button" class="flex items-center focus:outline-hidden">
                    <x-wirechat::icon
                        :icon="$this->panel()->createChatActionIcon()"
                        default="wirechat::icons.messages-plus"
                        class="size-5"
                        :icon-attributes="$this->panel()->createChatActionIconAttributes()"
                    />
                </button>
            </x-wirechat::actions.new-chat>
            @endif

        </div>
    </section>

    {{-- Panel Edit Profil --}}
    <div x-show="showProfile" x-cloak class="absolute top-14 right-3 z-50 w-72 rounded-lg shadow-lg bg-white dark:bg-zinc-900 border dark:border-zinc-700">
        <livewire:edit-profile />
    </div>

    {{-- Search input --}}
    @if ($chatsSearch)
        <section class="mt-4">
            <div class="px-2 rounded-lg dark:bg-[var(--wc-dark-secondary)] bg-[var(--wc-light-secondary)] grid grid-cols-12 items-center">
                <label for="chats-search-field" class="col-span-1">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="size-5 w-5 h-5 dark:text-gray-300">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                </label>
                <input id="chats-search-field" name="chats_search" maxlength="100" type="search" wire:model.live.debounce='search'
                    placeholder="{{ __('wirechat::chats.inputs.search.placeholder') }}" autocomplete="off"
                    class="wc-input col-span-11 border-0 py-2 bg-inherit dark:text-white outline-hidden w-full focus:outline-hidden focus:ring-0 hover:ring-0">
            </div>
        </section>
    @endif

</header>

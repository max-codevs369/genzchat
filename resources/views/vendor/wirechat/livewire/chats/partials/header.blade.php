@use("Wirechat\Wirechat\Facades\Wirechat")

@php
    $me = Auth::user();
    $initials = $me->initials();
@endphp

<header class="px-3 z-10 sticky top-0 w-full pt-3 pb-2" dusk="header" x-data="{ showProfile: false }" @keydown.escape.window="showProfile = false">

    <section class="justify-between flex items-center gap-3 pb-2">

        @if (isset($heading))
            <div class="flex items-center gap-2.5 min-w-0" wire:ignore>
                <span class="gz-mark" aria-hidden="true"></span>
                <h2 class="text-xl font-semibold truncate dark:text-white" dusk="heading">{{ $heading }}</h2>
            </div>
        @endif

        <div class="flex gap-x-1 items-center shrink-0">

            <div x-data="gzNotif" x-cloak>
                <button type="button" x-show="state !== 'unsupported'" @click="toggle()" :disabled="busy"
                    class="gz-icon-btn" :aria-pressed="state === 'on'"
                    :aria-label="state === 'on' ? 'Matikan notifikasi' : (state === 'blocked' ? 'Notifikasi diblokir browser' : 'Nyalakan notifikasi')"
                    :title="state === 'on' ? 'Notifikasi aktif' : (state === 'blocked' ? 'Notifikasi diblokir di pengaturan browser' : 'Nyalakan notifikasi')">
                    <svg x-show="state === 'on'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="size-5 text-[var(--wc-brand-primary)]"><path fill-rule="evenodd" d="M5.25 9a6.75 6.75 0 0 1 13.5 0v.75c0 2.123.8 4.057 2.118 5.52a.75.75 0 0 1-.297 1.206c-1.544.57-3.16.99-4.831 1.243a3.75 3.75 0 1 1-7.48 0 24.585 24.585 0 0 1-4.831-1.244.75.75 0 0 1-.298-1.205A8.217 8.217 0 0 0 5.25 9.75V9Zm4.502 8.9a2.25 2.25 0 1 0 4.496 0 25.057 25.057 0 0 1-4.496 0Z" clip-rule="evenodd"/></svg>
                    <svg x-show="state !== 'on'" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6" stroke="currentColor" class="size-5"><path stroke-linecap="round" stroke-linejoin="round" d="M9.143 17.082a24.248 24.248 0 0 0 3.844.148m-3.844-.148a23.856 23.856 0 0 1-5.455-1.31 8.964 8.964 0 0 0 2.3-5.542m3.155 6.852a3 3 0 0 0 5.667 1.97m1.965-2.277L21 21m-4.225-4.225a23.81 23.81 0 0 0 3.536-1.003A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6.53 6.53m10.245 10.245L6.53 6.53M3 3l3.53 3.53"/></svg>
                </button>
            </div>

            @if ($createChatAction)
            <x-wirechat::actions.new-chat widget="{{$this->isWidget()}}" panel="{{$this->panel}}" >
                <button id="open-new-chat-modal-button" type="button" class="gz-icon-btn" aria-label="Obrolan baru" title="Obrolan baru">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="size-[22px]" aria-hidden="true"><path d="M12 20.5a8.5 8.5 0 1 0-7.4-4.3L3.5 20.5l4.4-1.1a8.5 8.5 0 0 0 4.1 1.1Z"/><path d="M12 8.5v7M8.5 12h7"/></svg>
                </button>
            </x-wirechat::actions.new-chat>
            @endif

            <button type="button" @click="showProfile = !showProfile" :aria-expanded="showProfile" aria-label="Profil dan pengaturan" title="Profil dan pengaturan"
                class="ms-1 rounded-full focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--wc-brand-primary)] focus-visible:ring-offset-2 dark:focus-visible:ring-offset-[#17212b]">
                @if ($me->getAvatarUrl())
                    <img src="{{ $me->getAvatarUrl() }}" alt="" width="34" height="34" class="size-[34px] rounded-full object-cover">
                @else
                    <span class="gz-initials size-[34px] text-xs" aria-hidden="true">{{ $initials }}</span>
                @endif
            </button>
        </div>
    </section>

    <div wire:ignore data-gz-status-strip x-data class="gz-status-strip" role="list" aria-label="Status">
        <div role="listitem" class="gz-status-item">
            <button type="button" class="gz-status-btn" @click="$store.gzStatus.mine ? $store.gzStatus.open($store.gzStatus.mine) : $store.gzStatus.compose('text')"
                :aria-label="$store.gzStatus.mine ? 'Lihat status saya' : 'Buat status'">
                <span class="gz-ring" :class="$store.gzStatus.mine ? 'is-mine' : 'is-empty'">
                    <span class="gz-ring-avatar">
                        @if ($me->getAvatarUrl())
                            <img src="{{ $me->getAvatarUrl() }}" alt="" width="52" height="52">
                        @else
                            <span class="gz-ring-initials">{{ $initials }}</span>
                        @endif
                    </span>
                </span>
                <span class="gz-status-name">Status saya</span>
            </button>
            <button type="button" class="gz-status-add" @click="$store.gzStatus.compose('text')" aria-label="Tambah status" title="Tambah status">
                <svg viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M8 3.5v9M3.5 8h9"/></svg>
            </button>
        </div>
        <template x-for="g in $store.gzStatus.others" :key="g.user.id">
            <div role="listitem" class="gz-status-item">
                <button type="button" class="gz-status-btn" @click="$store.gzStatus.open(g)" :aria-label="'Lihat status ' + g.user.name + (g.allSeen ? '' : ', belum dilihat')">
                    <span class="gz-ring" :class="g.allSeen ? 'is-seen' : 'is-new'">
                        <x-gz.status-ring user="g.user" />
                    </span>
                    <span class="gz-status-name" x-text="g.user.name.split(' ')[0]"></span>
                </button>
            </div>
        </template>
    </div>

    <div x-show="showProfile" x-cloak x-transition.opacity.duration.150ms class="fixed inset-0 z-40 bg-black/30 sm:bg-transparent" @click="showProfile = false"></div>
    <div x-show="showProfile" x-cloak x-trap.noscroll="showProfile"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-3 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
        role="dialog" aria-modal="true" aria-label="Profil dan pengaturan"
        class="fixed inset-x-0 bottom-0 z-50 max-h-[88dvh] overflow-y-auto rounded-t-3xl bg-white shadow-2xl ring-1 ring-black/5 dark:bg-[#17212b] dark:ring-white/10 sm:absolute sm:inset-x-auto sm:bottom-auto sm:right-3 sm:top-16 sm:w-80 sm:rounded-2xl pb-[env(safe-area-inset-bottom)]">
        <livewire:edit-profile />
    </div>

    <div x-data="gzNotif" x-cloak x-show="state === 'off' && !dismissed" role="region" aria-label="Notifikasi"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-3" x-transition:enter-end="opacity-100 translate-y-0"
        x-transition:leave="transition ease-in duration-150" x-transition:leave-end="opacity-0 translate-y-3"
        class="gz-notif-card">
        <span class="mt-0.5 grid size-8 shrink-0 place-items-center rounded-full bg-[var(--wc-brand-primary)] text-white" aria-hidden="true">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="size-4"><path fill-rule="evenodd" d="M10 2a6 6 0 0 0-6 6c0 1.887-.454 3.665-1.257 5.234a.75.75 0 0 0 .515 1.076 32.91 32.91 0 0 0 3.256.508 3.5 3.5 0 0 0 6.972 0 32.903 32.903 0 0 0 3.256-.508.75.75 0 0 0 .515-1.076A11.448 11.448 0 0 1 16 8a6 6 0 0 0-6-6Zm0 14.5a2 2 0 0 1-1.95-1.557 33.54 33.54 0 0 0 3.9 0A2 2 0 0 1 10 16.5Z" clip-rule="evenodd"/></svg>
        </span>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold dark:text-white">Biar nggak ketinggalan chat</p>
            <p class="mt-0.5 text-xs leading-relaxed text-[#5f6b76] dark:text-[#8596a8]" x-text="iosHint ? 'Di iPhone, pasang dulu lewat Bagikan → Tambah ke Layar Utama, lalu buka dari ikon GenZ Chat.' : 'Nyalakan notifikasi biar chat dari teman tetap masuk walau aplikasinya ditutup.'"></p>
            <div class="mt-2 flex gap-2">
                <button type="button" x-show="!iosHint" @click="toggle()" :disabled="busy" class="rounded-full bg-[#2475c9] px-3.5 py-1.5 text-xs font-semibold text-white transition hover:bg-[#1f68b4] disabled:opacity-60" x-text="busy ? 'Menyalakan…' : 'Nyalakan'">Nyalakan</button>
                <button type="button" @click="dismiss()" class="rounded-full px-3 py-1.5 text-xs font-medium text-[#5f6b76] transition hover:bg-black/5 dark:text-[#aab6c2] dark:hover:bg-white/10">Nanti saja</button>
            </div>
        </div>
    </div>

    @if ($chatsSearch)
        <section class="mt-3">
            <div class="flex items-center gap-2 px-3 rounded-full dark:bg-[#242f3d] bg-[#f1f3f4] focus-within:bg-white focus-within:ring-2 focus-within:ring-[#3390ec] dark:focus-within:bg-[#17212b] transition">
                <label for="chats-search-field" class="shrink-0">
                    <span class="sr-only">Cari obrolan</span>
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.6"
                        stroke="currentColor" class="size-5 text-[#8a96a3]" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z" />
                    </svg>
                </label>
                <input id="chats-search-field" name="chats_search" maxlength="100" type="search" wire:model.live.debounce='search'
                    placeholder="{{ __('wirechat::chats.inputs.search.placeholder') }}" autocomplete="off"
                    class="wc-input border-0 py-2.5 px-0 bg-transparent dark:text-white outline-hidden w-full focus:outline-hidden focus:ring-0 hover:ring-0">
            </div>
        </section>
    @endif

</header>

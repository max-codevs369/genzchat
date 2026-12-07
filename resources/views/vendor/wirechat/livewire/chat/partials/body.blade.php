@php $gzState = $this->receipts; @endphp
<main
    x-ref="main-chat-body"
    x-data="{
        el: null,

        // paging guards
        loadingOlder: false,
        loadingNewer: false,
        pendingPrependRestore: false,

        // prepend anchor
        anchorId: null,
        anchorOffset: 0,

        // jump target (only valid for a short time)
        jumpTargetId: null,
        jumpLockUntil: 0,

        // cancels old retries
        jumpSeq: 0,

        // prevent infinite spam on load events
        mediaFixQueued: false,

        // manual scroll detection
        lastScrollTop: 0,

        // initial load guard
        initializing: true,

        captureAnchor() {
            const container = this.el;
            if (!container) return;

            const containerTop = container.getBoundingClientRect().top;
            const nodes = container.querySelectorAll('[data-message-id]');

            for (const node of nodes) {
                const rect = node.getBoundingClientRect();
                if (rect.bottom >= containerTop + 1) {
                    this.anchorId = node.getAttribute('data-message-id');
                    this.anchorOffset = rect.top - containerTop;
                    return;
                }
            }

            this.anchorId = null;
            this.anchorOffset = 0;
        },

        restoreToAnchor() {
            const container = this.el;
            if (!container || !this.anchorId) return;

            const containerTop = container.getBoundingClientRect().top;
            const node = container.querySelector(`[data-message-id='${this.anchorId}']`);
            if (!node) return;

            const rect = node.getBoundingClientRect();
            const newOffset = rect.top - containerTop;

            container.scrollTop += (newOffset - this.anchorOffset);
        },

        restoreAfterOlderLoaded() {
            if (!this.pendingPrependRestore) return;
            this.pendingPrependRestore = false;
            this.loadingOlder = false;

            requestAnimationFrame(() => {
                this.restoreToAnchor();
                requestAnimationFrame(() => this.restoreToAnchor());
            });
        },

        isNearTop() {
            const c = this.el;
            return c && c.scrollTop <= 10 && !this.loadingOlder && !this.pendingPrependRestore;
        },

        isNearBottom() {
            const c = this.el;
            return c && (c.scrollHeight - (c.scrollTop + c.clientHeight)) <= 30 && !this.loadingNewer;
        },

        async loadOlderWithStableScroll() {
            if (this.loadingOlder || this.pendingPrependRestore) return;
            if (!$wire.canLoadOlder) return;

            this.jumpTargetId = null;
            this.jumpLockUntil = 0;
            this.loadingOlder = true;
            this.captureAnchor();
            this.pendingPrependRestore = true;

            try {
                await $wire.loadOlder();

                if (!this.pendingPrependRestore) {
                    this.loadingOlder = false;
                }
            } catch (error) {
                this.pendingPrependRestore = false;
                this.loadingOlder = false;
            }
        },

        loadNewerIfNeeded() {
            if (this.loadingNewer) return;
            if (!$wire.canLoadNewer) return;

            this.loadingNewer = true;

            $wire.loadNewer().finally(() => {
                this.loadingNewer = false;
            });
        },

        scrollToMessageCenter(id) {
            const container = this.el;
            if (!container) return false;

            const node = container.querySelector(`[data-message-id='${id}']`);
            if (!node) return false;

            const nodeTop = node.offsetTop;
            const nodeH = node.offsetHeight;
            const cH = container.clientHeight;

            const target = Math.max(0, nodeTop - (cH / 2) + (nodeH / 2));
            container.scrollTop = target;

            node.classList.add('gz-flash');
            setTimeout(() => node.classList.remove('gz-flash'), 1400);

            return true;
        },

        scrollToMessageCenterWithRetry(id, tries = 40) {
            this.jumpSeq++;
            const seq = this.jumpSeq;

            this.jumpTargetId = id;
            this.jumpLockUntil = Date.now() + 1200;

            const tick = () => {
                if (seq !== this.jumpSeq) return;

                if (this.scrollToMessageCenter(id)) return;
                if (tries <= 0) return;

                tries--;
                requestAnimationFrame(tick);
            };

            requestAnimationFrame(tick);
        },

        onAnyMediaLoad() {
            if (this.mediaFixQueued) return;
            this.mediaFixQueued = true;

            requestAnimationFrame(() => {
                this.mediaFixQueued = false;

                if (this.pendingPrependRestore || this.loadingOlder) {
                    this.restoreToAnchor();
                    requestAnimationFrame(() => this.restoreToAnchor());
                    return;
                }

                if (this.initializing) {
                    this.scrollToBottom();
                    requestAnimationFrame(() => this.scrollToBottom());
                    return;
                }

                if (this.jumpTargetId && Date.now() < this.jumpLockUntil) {
                    this.scrollToMessageCenter(this.jumpTargetId);
                    requestAnimationFrame(() => this.scrollToMessageCenter(this.jumpTargetId));
                }
            });
        },

        scrollToBottom() {
            if (!this.el) return;
            this.el.scrollTop = this.el.scrollHeight;
            this.lastScrollTop = this.el.scrollTop;
        },

        onScroll() {
            const c = this.el;
            if (!c) return;

            const currentTop = c.scrollTop;
            const delta = Math.abs(currentTop - this.lastScrollTop);

            if (delta > 8) {
                this.jumpTargetId = null;
                this.jumpLockUntil = 0;
            }

            this.lastScrollTop = currentTop;

            if (this.isNearTop()) this.loadOlderWithStableScroll();
            if (this.isNearBottom()) this.loadNewerIfNeeded();
        },
    }"
        x-init="
        el = $el;
        lastScrollTop = el.scrollTop;

        setTimeout(() => {
            requestAnimationFrame(() => {
                scrollToBottom();
            });
        }, 100);

        setTimeout(() => {
            initializing = false;
        }, 220);
        "
    @scroll="onScroll()"
    x-on:load.capture="$data.onAnyMediaLoad()"
    x-on:error.capture="$data.onAnyMediaLoad()"

        @scroll-bottom.window="
        requestAnimationFrame(() => {
            el.style.overflowY = 'hidden';
            scrollToBottom();
            el.style.overflowY = 'auto';
        });
    "

        @scroll-to-message.window="$data.scrollToMessageCenterWithRetry($event.detail.id)"
        @older-loaded.window="$data.restoreAfterOlderLoaded()"

    x-cloak
    x-bind:class="{'opacity-0 pointer-events-none': initializing}"
     class='gz-thread flex flex-col h-full transition-opacity duration-150 relative px-2 py-3 sm:px-4 md:px-6 grow overscroll-contain overflow-x-hidden w-full my-auto'
    style="contain: layout paint"
    data-gz-conv="{{ $conversation->id }}"
    data-gz-d="{{ $gzState['d'] ?? '' }}"
    data-gz-r="{{ $gzState['r'] ?? '' }}"
>

    <div x-cloak wire:loading.delay.class.remove="invisible" wire:target="loadOlder" class="invisible transition-all duration-300 ">
        <x-wirechat::loading-spin />
    </div>

    @php
        $previousMessage = null;
        $gzReceipts = $this->receipts;
        $canReply = !$isGroup || $conversation->group?->allowsMembersToSendMessages() || $authParticipant->isAdmin();
    @endphp

    @if ($loadedMessages)
        @foreach ($loadedMessages as $date => $messageGroup)

            <div wire:key="group-{{ md5($date) }}" class="gz-date">
                <span>{{ $date }}</span>
            </div>

            @foreach ($messageGroup as $key => $message)
                @php
                    $belongsToAuth = $message->belongsToAuth();
                    $parent = $message->parent ?? null;
                    $attachment = $message->attachment ?? null;
                    $meta = \App\Support\Receipts::meta($attachment);
                    $kind = $meta['kind'] ?? null;
                    $isEmoji = $message->isEmoji();
                    $previousMessage = $key > 0 ? $messageGroup->get($key - 1) : null;
                    $nextMessage = $key < $messageGroup->count() - 1 ? $messageGroup->get($key + 1) : null;
                    $sameAsPrevious = $previousMessage && $message->sendable_id === $previousMessage->sendable_id && $message->sendable_type === $previousMessage->sendable_type;
                    $sameAsNext = $nextMessage && $message->sendable_id === $nextMessage->sendable_id && $message->sendable_type === $nextMessage->sendable_type;
                    $tick = $belongsToAuth ? \App\Support\Receipts::tick($message, $gzReceipts) : null;
                    $revoked = (bool) $message->revoked_at;
                    $metaData = ['message' => $message, 'belongsToAuth' => $belongsToAuth, 'tick' => $revoked ? null : $tick];
                    $canEveryone = !$revoked && ($message->ownedBy($this->auth) || ($authParticipant->isAdmin() && $isGroup));
                @endphp
                <div
                    @class(['gz-row', 'is-out' => $belongsToAuth, 'is-in' => !$belongsToAuth, 'is-joined' => $sameAsPrevious])
                    data-message-id="{{ $message->id }}"
                    id="message-{{ $message->id }}"
                    wire:key="msg-{{ $message->id }}"
                    data-gz-id="{{ encrypt($message->id) }}"
                    @if ($canReply && !$revoked) data-gz-swipe="1" @endif
                    @if ($canEveryone) data-gz-everyone="1" @endif
                    @if ($message->body && !$revoked) data-gz-copy="{{ $message->body }}" @endif
                >
                    <span class="gz-swipe-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>
                    </span>

                    @if (!$belongsToAuth && !$isPrivate)
                        <div class="gz-row-avatar">
                            @unless ($sameAsNext)
                                <x-wirechat::avatar src="{{ $message->sendable?->wirechat_avatar_url ?? null }}" class="h-8 w-8" />
                            @endunless
                        </div>
                    @endif

                    <div class="gz-row-body group">
                        <div class="gz-actions">
                            @if ($canReply && !$revoked)
                                <button type="button" data-gz-reply class="gz-action-btn" aria-label="Balas">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="size-4" aria-hidden="true"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>
                                </button>
                            @endif
                            <button type="button" data-gz-menu class="gz-action-btn" aria-label="Opsi pesan" aria-haspopup="menu">
                                <svg viewBox="0 0 24 24" fill="currentColor" class="size-4" aria-hidden="true"><circle cx="5" cy="12" r="1.8"/><circle cx="12" cy="12" r="1.8"/><circle cx="19" cy="12" r="1.8"/></svg>
                            </button>
                        </div>

                        <div class="gz-stack">
                            @if ($revoked)
                                <div @class(['gz-bubble gz-revoked', 'has-tail' => !$sameAsNext])>
                                    @include('wirechat::livewire.chat.partials.gz-sender')
                                    <div class="gz-text"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="8.5"/><path d="m6 18 12-12"/></svg>{{ $belongsToAuth ? 'Kamu menghapus pesan ini' : 'Pesan ini telah dihapus' }}<span class="gz-meta-spacer" aria-hidden="true"></span></div>
                                    @include('wirechat::livewire.chat.partials.gz-meta', $metaData + ['inText' => true])
                                </div>
                            @elseif ($kind === 'sticker')
                                @include('wirechat::livewire.chat.partials.gz-reply-quote')
                                <div class="gz-sticker">
                                    <img src="{{ asset('stickers/'.($meta['key'] ?? 'halo').'.svg') }}" alt="Stiker {{ config('stickers.'.($meta['key'] ?? '')) }}" width="148" height="148" loading="lazy" draggable="false">
                                    @include('wirechat::livewire.chat.partials.gz-meta', $metaData + ['floating' => true])
                                </div>
                            @elseif ($kind === 'voice')
                                <div @class(['gz-bubble', 'gz-voice-bubble', 'has-tail' => !$sameAsNext])>
                                    @include('wirechat::livewire.chat.partials.gz-sender')
                                    @include('wirechat::livewire.chat.partials.gz-reply-quote')
                                    @include('wirechat::livewire.chat.partials.gz-voice')
                                </div>
                            @elseif ($attachment)
                                <div @class(['gz-bubble gz-media-bubble', 'has-tail' => !$sameAsNext && !$message->body])>
                                    @include('wirechat::livewire.chat.partials.gz-sender')
                                    @include('wirechat::livewire.chat.partials.gz-reply-quote')
                                    @if ($attachment->isVideo())
                                        <div class="gz-media">
                                            <x-wirechat::video height="max-h-[400px]" :cover="false" source="{{ $attachment?->url }}" />
                                            @include('wirechat::livewire.chat.partials.gz-meta', $metaData + ['floating' => true])
                                        </div>
                                    @elseif ($attachment->isImage())
                                        @include('wirechat::livewire.chat.partials.image')
                                    @else
                                        @include('wirechat::livewire.chat.partials.file')
                                    @endif
                                </div>
                            @elseif ($isEmoji)
                                <div class="gz-sticker gz-emoji">
                                    <p>{{ $message->body }}</p>
                                    @include('wirechat::livewire.chat.partials.gz-meta', $metaData + ['floating' => true])
                                </div>
                            @endif

                            @if ($message->body && !$isEmoji && !$revoked)
                                @include('wirechat::livewire.chat.partials.message', ['sameAsNext' => $sameAsNext, 'showQuote' => !$attachment])
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        @endforeach
    @endif

</main>

<div x-data="gzMenu" x-cloak @gz-menu.window="open($event.detail)" @keydown.escape.window="close()" @resize.window="close()">
    <div x-show="shown" class="fixed inset-0 z-[55]" @click="close()" @contextmenu.prevent="close()"></div>
    <div x-show="shown" x-ref="menu" role="menu" aria-label="Opsi pesan" :style="`left:${x}px;top:${y}px`"
        x-transition:enter="transition ease-out duration-100" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
        class="gz-menu">
        <button type="button" role="menuitem" x-show="item.reply" @click="reply()" class="gz-menu-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 14 4 9l5-5"/><path d="M4 9h10.5a5.5 5.5 0 0 1 0 11H11"/></svg>Balas
        </button>
        <button type="button" role="menuitem" x-show="item.copy" @click="copy()" class="gz-menu-item">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="8.5" y="8.5" width="12" height="12" rx="2.5"/><path d="M15.5 8.5V6a2.5 2.5 0 0 0-2.5-2.5H6A2.5 2.5 0 0 0 3.5 6v7A2.5 2.5 0 0 0 6 15.5h2.5"/></svg>Salin teks
        </button>
        @if ($this->panel()->hasDeleteMessageActions())
            <button type="button" role="menuitem" @click="remove()" class="gz-menu-item text-red-600 dark:text-red-400">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M5.5 7l1 12a2 2 0 0 0 2 1.8h7a2 2 0 0 0 2-1.8l1-12M9 7V4.5h6V7"/></svg>Hapus
            </button>
        @endif
    </div>
</div>

<div x-data="{ open: false, id: null, everyone: false }" x-cloak
    @gz-delete.window="id = $event.detail.id; everyone = $event.detail.everyone; open = true"
    @keydown.escape.window="open = false">
    <div x-show="open" x-transition.opacity.duration.150ms class="fixed inset-0 z-[60] bg-black/40" @click="open = false"></div>
    <div x-show="open" x-trap.noscroll="open" role="alertdialog" aria-modal="true" aria-labelledby="gz-del-title"
        x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
        x-transition:leave="transition ease-in duration-100" x-transition:leave-end="opacity-0"
        class="gz-sheet">
        <h2 id="gz-del-title" class="text-[17px] font-semibold text-[var(--gz-text)]">Hapus pesan?</h2>
        <p class="mt-1 text-sm text-[var(--gz-muted)]" x-text="everyone ? 'Kalau dihapus untuk semua, temanmu akan melihat tulisan “Pesan ini telah dihapus”.' : 'Pesan ini cuma hilang dari HP kamu. Orang lain masih bisa melihatnya.'"></p>
        <div class="mt-4 flex flex-col gap-1">
            <button type="button" x-show="everyone" @click="open = false; $wire.deleteForEveryone(id)" class="gz-sheet-btn text-red-600 dark:text-red-400">Hapus untuk semua</button>
            <button type="button" @click="open = false; $wire.deleteForMe(id)" class="gz-sheet-btn text-red-600 dark:text-red-400">Hapus untuk saya</button>
            <button type="button" @click="open = false" class="gz-sheet-btn text-[var(--gz-text)]">Batal</button>
        </div>
    </div>
</div>

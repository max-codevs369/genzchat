<div x-data="gzStatusViewer" x-cloak @gz-status-open.window="start($event.detail)" @gz-status-removed.window="removed($event.detail.id)" @keydown.escape.window="shown && (viewersOpen ? viewersOpen = false : close())"
    @keydown.arrow-right.window="shown && next()" @keydown.arrow-left.window="shown && prev()">
    <div x-show="shown" x-transition.opacity.duration.150ms class="gz-story" role="dialog" aria-modal="true" aria-label="Status" x-trap="shown">
        <template x-if="item">
            <div class="gz-story-frame">
                <div class="gz-story-bars" aria-hidden="true">
                    <template x-for="(it, idx) in group.items" :key="it.id">
                        <span><i :style="`width:${bar(idx)}%`"></i></span>
                    </template>
                </div>
                <div class="gz-story-top">
                    <span class="gz-ring-avatar size-10">
                        <template x-if="group.user.avatar"><img :src="group.user.avatar" alt="" width="40" height="40"></template>
                        <span x-show="!group.user.avatar" x-text="group.user.initials" class="gz-ring-initials text-sm"></span>
                    </span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-[15px] font-semibold" x-text="group.user.name"></p>
                        <p class="text-xs text-white/75" x-text="item.time"></p>
                    </div>
                    <button type="button" class="gz-story-icon" @click="paused = !paused" :aria-label="paused ? 'Lanjutkan' : 'Jeda'">
                        <svg x-show="!paused" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="6.5" y="5" width="3.5" height="14" rx="1"/><rect x="14" y="5" width="3.5" height="14" rx="1"/></svg>
                        <svg x-show="paused" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a.8.8 0 0 0 1.2.7l10-6.5a.8.8 0 0 0 0-1.4l-10-6.5A.8.8 0 0 0 8 5.5Z"/></svg>
                    </button>
                    <button type="button" x-show="group.mine" class="gz-story-icon" @click="remove()" aria-label="Hapus status ini">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 7h16M10 11v6M14 11v6M5.5 7l1 12a2 2 0 0 0 2 1.8h7a2 2 0 0 0 2-1.8l1-12M9 7V4.5h6V7"/></svg>
                    </button>
                    <button type="button" class="gz-story-icon" @click="close()" aria-label="Tutup">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                    </button>
                </div>

                <div class="gz-story-stage" @click="tap($event)" @pointerdown="paused = true" @pointerup="paused = false" @pointerleave="paused = false" @contextmenu.prevent>
                    <template x-if="item.type === 'text'">
                        <div class="gz-story-text" :style="`background:${item.bg}`"><p x-text="item.body"></p></div>
                    </template>
                    <template x-if="item.type === 'photo'">
                        <div class="gz-story-photo">
                            <img :src="item.media" alt="Foto status" @load="ready = true" x-on:error="ready = true" draggable="false">
                            <p x-show="item.body" x-text="item.body" class="gz-story-caption"></p>
                        </div>
                    </template>
                </div>

                <button type="button" x-show="group.mine" class="gz-story-views" @click="openViewers()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="3"/></svg>
                    <span x-text="(item.views || 0) + ' dilihat'"></span>
                </button>

                <div x-show="viewersOpen" x-transition.opacity class="absolute inset-0 z-10 bg-black/50" @click="viewersOpen = false"></div>
                <div x-show="viewersOpen" x-transition:enter="transition ease-out duration-200" x-transition:enter-start="translate-y-full" x-transition:enter-end="translate-y-0"
                    class="gz-story-sheet" role="dialog" aria-label="Dilihat oleh">
                    <h2 class="text-[15px] font-semibold text-[var(--gz-text)]" x-text="'Dilihat oleh ' + viewers.length"></h2>
                    <p x-show="!viewers.length" class="py-6 text-center text-sm text-[var(--gz-muted)]">Belum ada yang melihat.</p>
                    <ul class="mt-2 max-h-[45dvh] overflow-y-auto">
                        <template x-for="(v, k) in viewers" :key="k">
                            <li class="flex items-center gap-3 py-2">
                                <span class="gz-ring-avatar size-10">
                                    <template x-if="v.avatar"><img :src="v.avatar" alt="" width="40" height="40"></template>
                                    <span x-show="!v.avatar" x-text="v.initials" class="gz-ring-initials text-sm"></span>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-[15px] text-[var(--gz-text)]" x-text="v.name"></span>
                                    <span class="block text-xs text-[var(--gz-muted)]" x-text="v.time"></span>
                                </span>
                            </li>
                        </template>
                    </ul>
                </div>
            </div>
        </template>
    </div>
</div>

<div x-data="gzStatusComposer" x-cloak @gz-status-compose.window="start($event.detail)" @keydown.escape.window="shown && close()">
    <input type="file" accept="image/*" class="hidden" x-ref="file" @change="pick($event)">
    <div x-show="shown" x-transition.opacity.duration.150ms class="gz-story" role="dialog" aria-modal="true" aria-label="Buat status" x-trap="shown">
        <div class="gz-story-frame" :style="mode === 'text' ? `background:${color}` : ''">
            <div class="gz-story-top">
                <button type="button" class="gz-story-icon" @click="close()" aria-label="Batal">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
                </button>
                <p class="flex-1 text-[15px] font-semibold">Status baru</p>
                <button type="button" x-show="mode === 'text'" class="gz-story-icon" @click="bg++" aria-label="Ganti warna latar" title="Ganti warna">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3.5a8.5 8.5 0 1 0 0 17c1.2 0 1.8-.8 1.8-1.7 0-1.2-1-1.6-1-2.6 0-.9.7-1.5 1.7-1.5h2a3.9 3.9 0 0 0 4-4C20.5 6.6 16.7 3.5 12 3.5Z"/><circle cx="7.8" cy="11" r="1.1" fill="currentColor"/><circle cx="10.5" cy="7.4" r="1.1" fill="currentColor"/><circle cx="15" cy="7.6" r="1.1" fill="currentColor"/></svg>
                </button>
                <button type="button" class="gz-story-icon" @click="$refs.file.click()" aria-label="Pilih foto" title="Foto">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="3"/><circle cx="9" cy="10" r="1.8"/><path d="m21 15.5-4.5-4.5L8 19.5"/></svg>
                </button>
            </div>

            <div class="gz-story-stage">
                <template x-if="mode === 'text'">
                    <div class="gz-story-text">
                        <textarea x-ref="text" x-model="text" maxlength="700" rows="4" placeholder="Ketik status" aria-label="Isi status"></textarea>
                    </div>
                </template>
                <template x-if="mode === 'photo' && preview">
                    <div class="gz-story-photo"><img :src="preview" alt="Pratinjau foto status"></div>
                </template>
            </div>

            <div class="gz-story-send">
                <input x-show="mode === 'photo'" type="text" x-model="caption" maxlength="700" placeholder="Tambahkan keterangan…" aria-label="Keterangan foto" class="gz-story-input" @keydown.enter.prevent="send()">
                <span x-show="mode === 'text'" class="flex-1 text-xs text-white/80">Status hilang sendiri setelah 24 jam.</span>
                <button type="button" class="gz-story-go" :disabled="sending || (mode === 'text' ? !text.trim() : !file)" @click="send()" aria-label="Kirim status">
                    <svg x-show="!sending" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4.4 19.6 21 12 4.4 4.4l-.1 5.9L15 12 4.3 13.7Z"/></svg>
                    <span x-show="sending" class="size-5 animate-spin rounded-full border-2 border-white/40 border-t-white"></span>
                </button>
            </div>
        </div>
    </div>
</div>

@persist('gz-call')
<div x-data="gzCall" x-cloak>
    <audio x-ref="remoteAudio" autoplay playsinline class="hidden"></audio>
    <div x-show="shown" x-transition.opacity.duration.200ms class="gz-call" role="dialog" aria-modal="true" :aria-label="video ? 'Panggilan video' : 'Panggilan suara'">
        <video x-ref="remoteVideo" autoplay playsinline muted x-show="video && remoteVideo && state === 'active'" class="gz-call-remote"></video>
        <video x-ref="localVideo" autoplay playsinline muted x-show="video && !cameraOff && state !== 'incoming' && state !== 'ended'" class="gz-call-local" :class="[facing === 'user' && 'is-mirror', state === 'active' && remoteVideo ? 'is-pip' : 'is-full']"></video>
        <div x-show="video && !cameraOff && state !== 'incoming' && state !== 'ended' && !(state === 'active' && remoteVideo)" class="gz-call-shade" aria-hidden="true"></div>

        <div class="gz-call-head" :class="(video && remoteVideo && state === 'active') && 'is-compact'">
            <span class="gz-call-avatar" x-show="!(video && remoteVideo && state === 'active')">
                <template x-if="peer?.avatar"><img :src="peer.avatar" alt="" width="112" height="112"></template>
                <span x-show="!peer?.avatar" x-text="peer?.initials"></span>
                <i x-show="state === 'incoming' || state === 'outgoing'" class="gz-call-pulse" aria-hidden="true"></i>
            </span>
            <p class="gz-call-name" x-text="peer?.name"></p>
            <p class="gz-call-label" aria-live="polite" x-text="label"></p>
            <p x-show="state === 'active' && note" class="text-sm text-amber-300" x-text="note"></p>
        </div>



        <div class="gz-call-bar">
            <template x-if="state === 'incoming'">
                <div class="flex w-full items-center justify-around">
                    <button type="button" class="gz-call-btn is-red" @click="decline()" aria-label="Tolak">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 9c-2.6 0-5 .6-7.3 1.8-.6.3-1 1-.9 1.7l.3 2.1c.1.7.8 1.2 1.5 1.1l3-.5c.6-.1 1-.6 1.1-1.2l.2-1.6a11 11 0 0 1 4.2 0l.2 1.6c.1.6.5 1.1 1.1 1.2l3 .5c.7.1 1.4-.4 1.5-1.1l.3-2.1c.1-.7-.3-1.4-.9-1.7A15.6 15.6 0 0 0 12 9Z"/></svg>
                    </button>
                    <button type="button" class="gz-call-btn is-green" @click="accept()" :aria-label="video ? 'Terima panggilan video' : 'Terima panggilan'">
                        <svg x-show="!video" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.6 3.5h2.2l1.6 4.2-2 1.4a11.5 11.5 0 0 0 6.5 6.5l1.4-2 4.2 1.6v2.2a2.1 2.1 0 0 1-2.3 2.1A16.6 16.6 0 0 1 4.5 5.8a2.1 2.1 0 0 1 2.1-2.3Z"/></svg>
                        <svg x-show="video" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="2.5" y="6" width="13.5" height="12" rx="3"/><path d="m16.5 10.3 4.4-2.8a.7.7 0 0 1 1.1.6v7.8a.7.7 0 0 1-1.1.6l-4.4-2.8Z"/></svg>
                    </button>
                </div>
            </template>
            <template x-if="state !== 'incoming' && state !== 'ended'">
                <div class="flex w-full items-center justify-center gap-4">
                    <button type="button" x-show="video" class="gz-call-btn" @click="flip()" aria-label="Ganti kamera">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8.5h2.6l1.6-2.3h7.6l1.6 2.3H20a1 1 0 0 1 1 1V18a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9.5a1 1 0 0 1 1-1Z"/><path d="M9 13.2a3 3 0 0 1 5.3-1.8M15 13.8a3 3 0 0 1-5.3 1.8"/><path d="m14.6 9.9-.3 1.6-1.6-.3M9.4 17.1l.3-1.6 1.6.3"/></svg>
                    </button>
                    <button type="button" x-show="video" class="gz-call-btn" :class="cameraOff && 'is-on'" @click="toggleCamera()" :aria-pressed="cameraOff" :aria-label="cameraOff ? 'Nyalakan kamera' : 'Matikan kamera'">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.75" y="6.25" width="13" height="11.5" rx="2.75"/><path d="m15.75 10.5 4.6-2.9a.6.6 0 0 1 .9.5v7.8a.6.6 0 0 1-.9.5l-4.6-2.9"/><path x-show="cameraOff" d="M3 3l18 18"/></svg>
                    </button>
                    <button type="button" class="gz-call-btn" :class="muted && 'is-on'" @click="toggleMute()" :aria-pressed="muted" :aria-label="muted ? 'Nyalakan mikrofon' : 'Bisukan mikrofon'">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21"/><path x-show="muted" d="M3 3l18 18"/></svg>
                    </button>
                    <button type="button" class="gz-call-btn is-red" @click="hangup()" aria-label="Akhiri panggilan">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 9c-2.6 0-5 .6-7.3 1.8-.6.3-1 1-.9 1.7l.3 2.1c.1.7.8 1.2 1.5 1.1l3-.5c.6-.1 1-.6 1.1-1.2l.2-1.6a11 11 0 0 1 4.2 0l.2 1.6c.1.6.5 1.1 1.1 1.2l3 .5c.7.1 1.4-.4 1.5-1.1l.3-2.1c.1-.7-.3-1.4-.9-1.7A15.6 15.6 0 0 0 12 9Z"/></svg>
                    </button>
                </div>
            </template>
        </div>
    </div>
</div>
@endpersist

@persist('gz-gcall')
<div x-data="gzGroupCall" x-cloak>
    <div x-show="shown" x-transition.opacity.duration.200ms class="gz-call gz-gcall" role="dialog" aria-modal="true" :aria-label="call?.video ? 'Panggilan video grup' : 'Panggilan suara grup'">
        <div class="gz-call-head" :class="state === 'active' && 'is-compact'">
            <span class="gz-call-avatar" x-show="state !== 'active'">
                <template x-if="call?.group?.avatar"><img :src="call.group.avatar" alt="" width="112" height="112"></template>
                <span x-show="!call?.group?.avatar" x-text="call?.group?.initials"></span>
                <i x-show="state === 'incoming'" class="gz-call-pulse" aria-hidden="true"></i>
            </span>
            <p class="gz-call-name" x-text="call?.group?.name"></p>
            <p class="gz-call-label" aria-live="polite" x-text="label"></p>
        </div>

        <div x-show="state === 'active'" class="gz-grid" :data-n="Math.min(count, 9)">
            <div class="gz-tile">
                <video data-gz-local-video autoplay playsinline muted x-show="call?.video && !cameraOff" :class="facing === 'user' && 'is-mirror'"></video>
                <span class="gz-tile-face" x-show="!call?.video || cameraOff">
                    <span class="gz-tile-avatar">Kamu</span>
                </span>
                <span class="gz-tile-name">Kamu<svg x-show="muted" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-label="Mikrofon mati"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21M3 3l18 18"/></svg></span>
            </div>
            <template x-for="peer in peers" :key="peer.id">
                <div class="gz-tile" :class="!peer.connected && 'is-waiting'">
                    <video :data-gz-peer-video="peer.id" autoplay playsinline x-show="call?.video && peer.camera && peer.connected"></video>
                    <span class="gz-tile-face" x-show="!(call?.video && peer.camera && peer.connected)">
                        <span class="gz-tile-avatar">
                            <template x-if="peer.avatar"><img :src="peer.avatar" alt=""></template>
                            <span x-show="!peer.avatar" x-text="peer.initials"></span>
                        </span>
                    </span>
                    <span class="gz-tile-name"><span class="truncate" x-text="peer.name.split(' ')[0]"></span><span x-show="!peer.connected" class="text-white/70">· <span x-text="peer.failed ? 'terputus' : 'menyambung…'"></span></span><svg x-show="!peer.mic" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-label="Mikrofon mati"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21M3 3l18 18"/></svg></span>
                </div>
            </template>
        </div>

        <div class="gz-call-bar">
            <template x-if="state === 'incoming'">
                <div class="flex w-full items-center justify-around">
                    <button type="button" class="gz-call-btn is-red" @click="decline()" aria-label="Tolak">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 9c-2.6 0-5 .6-7.3 1.8-.6.3-1 1-.9 1.7l.3 2.1c.1.7.8 1.2 1.5 1.1l3-.5c.6-.1 1-.6 1.1-1.2l.2-1.6a11 11 0 0 1 4.2 0l.2 1.6c.1.6.5 1.1 1.1 1.2l3 .5c.7.1 1.4-.4 1.5-1.1l.3-2.1c.1-.7-.3-1.4-.9-1.7A15.6 15.6 0 0 0 12 9Z"/></svg>
                    </button>
                    <button type="button" class="gz-call-btn is-green" @click="accept()" aria-label="Gabung ke panggilan grup">
                        <svg x-show="!call?.video" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.6 3.5h2.2l1.6 4.2-2 1.4a11.5 11.5 0 0 0 6.5 6.5l1.4-2 4.2 1.6v2.2a2.1 2.1 0 0 1-2.3 2.1A16.6 16.6 0 0 1 4.5 5.8a2.1 2.1 0 0 1 2.1-2.3Z"/></svg>
                        <svg x-show="call?.video" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="2.5" y="6" width="13.5" height="12" rx="3"/><path d="m16.5 10.3 4.4-2.8a.7.7 0 0 1 1.1.6v7.8a.7.7 0 0 1-1.1.6l-4.4-2.8Z"/></svg>
                    </button>
                </div>
            </template>
            <template x-if="state === 'active' || state === 'joining'">
                <div class="flex w-full items-center justify-center gap-4">
                    <button type="button" x-show="call?.video" class="gz-call-btn" @click="flip()" aria-label="Ganti kamera">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 8.5h2.6l1.6-2.3h7.6l1.6 2.3H20a1 1 0 0 1 1 1V18a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9.5a1 1 0 0 1 1-1Z"/><path d="M9 13.2a3 3 0 0 1 5.3-1.8M15 13.8a3 3 0 0 1-5.3 1.8"/><path d="m14.6 9.9-.3 1.6-1.6-.3M9.4 17.1l.3-1.6 1.6.3"/></svg>
                    </button>
                    <button type="button" x-show="call?.video" class="gz-call-btn" :class="cameraOff && 'is-on'" @click="toggleCamera()" :aria-pressed="cameraOff" :aria-label="cameraOff ? 'Nyalakan kamera' : 'Matikan kamera'">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2.75" y="6.25" width="13" height="11.5" rx="2.75"/><path d="m15.75 10.5 4.6-2.9a.6.6 0 0 1 .9.5v7.8a.6.6 0 0 1-.9.5l-4.6-2.9"/><path x-show="cameraOff" d="M3 3l18 18"/></svg>
                    </button>
                    <button type="button" class="gz-call-btn" :class="muted && 'is-on'" @click="toggleMute()" :aria-pressed="muted" :aria-label="muted ? 'Nyalakan mikrofon' : 'Bisukan mikrofon'">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="9" y="3" width="6" height="11" rx="3"/><path d="M5.5 11a6.5 6.5 0 0 0 13 0M12 17.5V21"/><path x-show="muted" d="M3 3l18 18"/></svg>
                    </button>
                    <button type="button" class="gz-call-btn is-red" @click="leave()" aria-label="Keluar dari panggilan">
                        <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 9c-2.6 0-5 .6-7.3 1.8-.6.3-1 1-.9 1.7l.3 2.1c.1.7.8 1.2 1.5 1.1l3-.5c.6-.1 1-.6 1.1-1.2l.2-1.6a11 11 0 0 1 4.2 0l.2 1.6c.1.6.5 1.1 1.1 1.2l3 .5c.7.1 1.4-.4 1.5-1.1l.3-2.1c.1-.7-.3-1.4-.9-1.7A15.6 15.6 0 0 0 12 9Z"/></svg>
                    </button>
                </div>
            </template>
        </div>
    </div>
</div>
@endpersist

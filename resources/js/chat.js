import { toast } from './toast';
import { initSound, playSound } from './sound';
import { applyPresence, clearTyping, initPresence, sendTyping } from './presence';

const RANK = { sent: 0, delivered: 1, read: 2 };
const LABEL = { sent: 'Terkirim', delivered: 'Diterima', read: 'Dibaca' };
const receipts = new Map();

function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function component(el) {
    const id = el?.closest('[wire\\:id]')?.getAttribute('wire:id');
    return id ? window.Livewire?.find(id) : null;
}

function format(seconds) {
    const s = Math.max(0, Math.floor(seconds || 0));
    return `${Math.floor(s / 60)}:${String(s % 60).padStart(2, '0')}`;
}

function tickFor(ts, state) {
    if (state.r && state.r >= ts) return 'read';
    if (state.d && state.d >= ts) return 'delivered';
    return 'sent';
}

function applyReceipts() {
    document.querySelectorAll('[data-gz-conv]').forEach((scope) => {
        const state = receipts.get(scope.dataset.gzConv);
        if (!state) return;
        scope.querySelectorAll('[data-gz-tick]').forEach((tick) => {
            const next = tickFor(Number(tick.dataset.ts), state);
            if (RANK[next] > RANK[tick.dataset.state ?? 'sent']) {
                tick.dataset.state = next;
                tick.setAttribute('aria-label', LABEL[next]);
            }
        });
    });
}

const newestSeen = new Map();

function newestRow(thread) {
    let best = null;
    let bestId = 0;
    thread.querySelectorAll('.gz-row[id^="message-"]').forEach((row) => {
        const id = Number(row.id.slice(8));
        if (id > bestId) {
            bestId = id;
            best = row;
        }
    });
    return [best, bestId];
}

function checkNewRows() {
    document.querySelectorAll('main.gz-thread[data-gz-conv]').forEach((thread) => {
        const conv = thread.dataset.gzConv;
        const [row, id] = newestRow(thread);
        if (!row) return;
        const known = newestSeen.get(conv);
        newestSeen.set(conv, Math.max(id, known ?? 0));
        if (known === undefined || id <= known) return;
        playSound(row.classList.contains('is-out') ? 'sent' : 'incoming');
    });
}

function openConversation() {
    return document.querySelector('main.gz-thread[data-gz-conv]')?.dataset.gzConv ?? null;
}

let applyQueued = false;
function queueApply() {
    if (applyQueued) return;
    applyQueued = true;
    requestAnimationFrame(() => {
        applyQueued = false;
        applyReceipts();
        checkNewRows();
        applyPresence();
    });
}

let deliveredTimer;
function pingDelivered() {
    clearTimeout(deliveredTimer);
    deliveredTimer = setTimeout(() => {
        fetch('/receipts/delivered', {
            method: 'POST',
            credentials: 'same-origin',
            keepalive: true,
            headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
        }).catch(() => {});
    }, 350);
}

function markSeen() {
    if (document.visibilityState !== 'visible') return;
    const thread = document.querySelector('main[data-gz-conv]');
    if (thread) component(thread)?.markSeen();
}

function initReceipts() {
    const channel = document.querySelector('meta[name="gz-user-channel"]')?.content;
    if (!channel) return;

    pingDelivered();
    window.addEventListener('online', pingDelivered);
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState !== 'visible') return;
        pingDelivered();
        markSeen();
    });
    window.addEventListener('gz-arrived', markSeen);
    window.addEventListener('focus', markSeen);

    new MutationObserver(queueApply).observe(document.body, { childList: true, subtree: true });
    queueApply();

    const listen = () => {
        if (!window.Echo) return;
        window.Echo.private(channel)
            .listen('.gz.msgchange', (event) => {
                if (String(event.conversation) !== openConversation()) return;
                const wire = component(document.querySelector('main.gz-thread'));
                wire?.$refresh();
                if (event.react) playSound('elsewhere');
            })
            .listen('.gz.receipt', (event) => {
                receipts.set(String(event.conversation), { d: event.d, r: event.r });
                queueApply();
            })
            .listen('.Wirechat\\Wirechat\\Events\\NotifyParticipant', (event) => {
                pingDelivered();
                clearTyping(String(event?.message?.conversation_id));
                if (String(event?.message?.conversation_id) !== openConversation()) playSound('elsewhere');
            });
    };
    listen();
    initPresence(channel);
    replyFromLink();
    document.addEventListener('livewire:navigated', replyFromLink);
}

function replyFromLink() {
    const params = new URLSearchParams(location.search);
    const id = params.get('reply');
    if (!id) return;
    params.delete('reply');
    history.replaceState(null, '', location.pathname + (params.toString() ? `?${params}` : ''));
    let tries = 0;
    const attempt = () => {
        const row = document.querySelector(`.gz-row[data-message-id="${CSS.escape(id)}"]`);
        const wire = row && component(row);
        if (!wire) {
            if (++tries < 40) setTimeout(attempt, 150);
            return;
        }
        wire.setReply(row.dataset.gzId).then(() => {
            row.scrollIntoView({ block: 'center' });
            document.getElementById('chat-input-field')?.focus();
        });
    };
    attempt();
}

function initSwipe() {
    let drag = null;

    let pressTimer;

    document.addEventListener('click', (e) => {
        const chip = e.target.closest('[data-gz-reacts]');
        if (chip) {
            try {
                const row = chip.closest('[data-gz-id]');
                window.dispatchEvent(new CustomEvent('gz-reacts', { detail: { people: JSON.parse(chip.dataset.people || '[]'), remove: () => component(row)?.removeReaction(row.dataset.gzId) } }));
            } catch {}
            return;
        }
        const button = e.target.closest('[data-gz-reply], [data-gz-menu]');
        const row = button?.closest('[data-gz-id]');
        if (!row) return;
        if (button.hasAttribute('data-gz-reply')) {
            component(row)?.setReply(row.dataset.gzId);
            return;
        }
        const rect = button.getBoundingClientRect();
        openMenu(row, rect.left + rect.width / 2, rect.bottom + 4);
    });

    document.addEventListener('contextmenu', (e) => {
        const row = e.target.closest('[data-gz-id]');
        if (!row || e.target.closest('a, audio, video, input, textarea')) return;
        e.preventDefault();
        openMenu(row, e.clientX, e.clientY);
    });

    document.addEventListener('pointerdown', (e) => {
        if (e.pointerType === 'mouse' || e.button > 0) return;
        const row = e.target.closest('[data-gz-id]');
        if (!row || e.target.closest('button, a, audio, video, input, textarea, [role="slider"]')) return;
        drag = { row, id: e.pointerId, x: e.clientX, y: e.clientY, lock: null, ready: false, swipe: row.hasAttribute('data-gz-swipe') };
        clearTimeout(pressTimer);
        pressTimer = setTimeout(() => {
            if (!drag || drag.row !== row || drag.lock) return;
            const { x, y } = drag;
            drag = null;
            navigator.vibrate?.(18);
            openMenu(row, x, y);
        }, 480);
    }, { passive: true });

    document.addEventListener('pointermove', (e) => {
        if (!drag || e.pointerId !== drag.id) return;
        const dx = e.clientX - drag.x;
        const dy = e.clientY - drag.y;
        if (drag.lock === null) {
            if (Math.abs(dx) < 8 && Math.abs(dy) < 8) return;
            drag.lock = drag.swipe && dx > 0 && Math.abs(dx) > Math.abs(dy) * 1.4 ? 'x' : 'y';
            clearTimeout(pressTimer);
            if (drag.lock === 'x') drag.row.classList.add('is-swiping');
        }
        if (drag.lock !== 'x') return;
        const offset = Math.max(0, dx <= 72 ? dx : 72 + (dx - 72) * 0.25);
        drag.row.style.setProperty('--swipe', `${offset}px`);
        const ready = offset >= 58;
        if (ready !== drag.ready) {
            drag.ready = ready;
            drag.row.classList.toggle('is-ready', ready);
            if (ready) navigator.vibrate?.(12);
        }
    }, { passive: true });

    const end = (e) => {
        clearTimeout(pressTimer);
        if (!drag || e.pointerId !== drag.id) return;
        const { row, ready } = drag;
        drag = null;
        row.classList.remove('is-swiping', 'is-ready');
        row.style.setProperty('--swipe', '0px');
        if (ready) component(row)?.setReply(row.dataset.gzId);
    };
    document.addEventListener('pointerup', end);
    document.addEventListener('pointercancel', end);
}

function pendingBubble(text) {
    const thread = document.querySelector('main.gz-thread');
    if (!thread) return null;
    const row = document.createElement('div');
    row.className = 'gz-row is-out gz-pending';
    const now = new Date();
    row.innerHTML = '<div class="gz-row-body"><div class="gz-stack"><div class="gz-bubble has-tail"><div class="gz-text"></div><span class="gz-meta is-pinned"><time></time><svg class="gz-clock" viewBox="0 0 16 16" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-label="Mengirim"><circle cx="8" cy="8" r="6"/><path d="M8 4.8V8l2 1.4"/></svg></span></div></div></div>';
    const bar = document.querySelector('.gz-reply-bar[data-gz-reply-name]');
    if (bar) {
        const quote = document.createElement('div');
        quote.className = 'gz-quote';
        const name = document.createElement('span');
        name.className = 'gz-quote-name';
        name.textContent = bar.dataset.gzReplyName;
        const preview = document.createElement('span');
        preview.className = 'gz-quote-text';
        preview.innerHTML = bar.querySelector('[data-gz-reply-text]')?.innerHTML ?? '';
        quote.append(name, preview);
        row.querySelector('.gz-bubble').prepend(quote);
    }
    const body = row.querySelector('.gz-text');
    body.textContent = text;
    body.insertAdjacentHTML('beforeend', '<span class="gz-meta-spacer" aria-hidden="true"></span>');
    row.querySelector('time').textContent = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
    const rows = thread.querySelectorAll('.gz-row');
    const last = rows[rows.length - 1];
    if (last) last.after(row);
    else thread.append(row);
    thread.scrollTop = thread.scrollHeight;
    return row;
}

export function sendNow(wire, textarea) {
    if ((wire.media && wire.media.length) || (wire.files && wire.files.length)) return wire.sendMessage();
    const text = (textarea?.value || '').trim();
    if (!text) return null;
    const conv = openConversation();
    const pending = pendingBubble(text);
    textarea._x_model?.set('');
    textarea.value = '';
    textarea.style.height = 'auto';
    sendTyping(conv, 'stop');
    return wire.sendText(text).then(() => {
        setTimeout(() => pending?.isConnected && pending.remove(), 4000);
    }).catch(() => {
        pending?.classList.add('is-failed');
        toast('Pesan gagal terkirim. Cek koneksimu.');
    });
}

function openMenu(row, x, y) {
    window.dispatchEvent(new CustomEvent('gz-menu', {
        detail: {
            x,
            y,
            id: row.dataset.gzId,
            reply: row.hasAttribute('data-gz-swipe'),
            copy: row.dataset.gzCopy ?? '',
            everyone: row.hasAttribute('data-gz-everyone'),
            live: row.hasAttribute('data-gz-live'),
            edit: row.hasAttribute('data-gz-edit'),
            pinned: row.hasAttribute('data-gz-pinned'),
            starred: row.hasAttribute('data-gz-starred'),
            mine: row.dataset.gzMine || null,
            wire: component(row)?.id,
        },
    }));
}

function menu() {
    return {
        shown: false,
        x: 0,
        y: 0,
        item: { reply: false, copy: '', everyone: false, live: false, edit: false, pinned: false, starred: false, mine: null },
        open(detail) {
            this.item = detail;
            this.shown = true;
            this.x = detail.x;
            this.y = detail.y;
            this.$nextTick(() => {
                const box = this.$refs.menu.getBoundingClientRect();
                this.x = Math.max(8, Math.min(detail.x - box.width / 2, window.innerWidth - box.width - 8));
                this.y = detail.y + box.height > window.innerHeight - 8 ? Math.max(8, detail.y - box.height - 8) : detail.y;
                this.$refs.menu.querySelector('button:not([style*="display: none"])')?.focus({ preventScroll: true });
            });
        },
        close() {
            this.shown = false;
        },
        reply() {
            this.close();
            window.Livewire.find(this.item.wire)?.setReply(this.item.id);
        },
        async copy() {
            this.close();
            try {
                await navigator.clipboard.writeText(this.item.copy);
                toast('Pesan disalin');
            } catch {
                toast('Gagal menyalin pesan');
            }
        },
        remove() {
            this.close();
            window.dispatchEvent(new CustomEvent('gz-delete', { detail: { id: this.item.id, everyone: this.item.everyone } }));
        },
        wire() {
            return window.Livewire.find(this.item.wire);
        },
        react(emoji) {
            this.close();
            const row = document.querySelector(`[data-gz-id="${CSS.escape(this.item.id)}"]`);
            row?.querySelector('.gz-stack')?.classList.add('gz-pop');
            this.wire()?.react(this.item.id, emoji);
        },
        call(method) {
            this.close();
            this.wire()?.[method](this.item.id);
        },
        edit() {
            this.close();
            window.dispatchEvent(new CustomEvent('gz-edit', { detail: { id: this.item.id, text: this.item.copy, wire: this.item.wire } }));
        },
        forward() {
            this.close();
            window.dispatchEvent(new CustomEvent('gz-forward', { detail: { id: this.item.id, wire: this.item.wire } }));
        },
    };
}

function editor() {
    return {
        open: false,
        text: '',
        id: null,
        wire: null,
        start(detail) {
            Object.assign(this, { id: detail.id, text: detail.text, wire: detail.wire, open: true });
            this.$nextTick(() => {
                const field = this.$refs.field;
                field.focus();
                field.setSelectionRange(field.value.length, field.value.length);
            });
        },
        save() {
            const text = this.text.trim();
            if (!text) return;
            this.open = false;
            const row = document.querySelector(`[data-gz-id="${CSS.escape(this.id)}"] .gz-text`);
            if (row?.firstChild?.nodeType === 3) row.firstChild.textContent = text;
            window.Livewire.find(this.wire)?.editText(this.id, text);
        },
    };
}

function forwarder() {
    return {
        open: false,
        loading: false,
        sending: false,
        q: '',
        targets: [],
        picked: [],
        id: null,
        wire: null,
        get filtered() {
            const q = this.q.trim().toLowerCase();
            return q ? this.targets.filter((t) => t.name.toLowerCase().includes(q)) : this.targets;
        },
        async start(detail) {
            Object.assign(this, { id: detail.id, wire: detail.wire, picked: [], q: '', open: true, sending: false });
            if (this.targets.length) return;
            this.loading = true;
            this.targets = (await window.Livewire.find(this.wire)?.forwardTargets()) || [];
            this.loading = false;
        },
        async send() {
            if (!this.picked.length) return;
            this.sending = true;
            await window.Livewire.find(this.wire)?.forward(this.id, this.picked);
            this.open = false;
            this.sending = false;
        },
    };
}

function recorder() {
    return {
        active: false,
        locked: false,
        sending: false,
        down: false,
        slide: 0,
        elapsed: 0,
        levels: Array(32).fill(8),
        get clock() {
            return format(this.elapsed / 1000);
        },
        init() {
            let beat = null;
            this.$watch('active', (on) => {
                const conv = openConversation();
                clearInterval(beat);
                if (on) {
                    sendTyping(conv, 'recording');
                    beat = setInterval(() => sendTyping(conv, 'recording'), 2600);
                } else {
                    sendTyping(conv, 'stop');
                }
            });
        },
        async press(e) {
            if (this.active || this.sending) return;
            this.down = true;
            this.startX = e.clientX;
            this.pressedAt = performance.now();
            try {
                e.currentTarget.setPointerCapture?.(e.pointerId);
            } catch {}
            await this.start();
            if (this.active && !this.down) this.locked = true;
        },
        drag(e) {
            if (!this.active || this.locked || !this.down) return;
            this.slide = Math.max(0, this.startX - e.clientX);
            if (this.slide > 110) {
                this.down = false;
                this.cancel();
            }
        },
        release() {
            const wasDown = this.down;
            this.down = false;
            if (!wasDown || !this.active || this.locked) return;
            if (performance.now() - this.pressedAt < 350) {
                this.locked = true;
                return;
            }
            this.finish();
        },
        async toggleKey() {
            if (this.active) return this.finish();
            await this.start();
            this.locked = this.active;
        },
        async start() {
            if (!navigator.mediaDevices?.getUserMedia || !window.MediaRecorder) {
                toast('Browser ini belum bisa merekam suara.');
                return;
            }
            try {
                this.stream = await navigator.mediaDevices.getUserMedia({ audio: { echoCancellation: true, noiseSuppression: true } });
            } catch (err) {
                toast(err?.name === 'NotAllowedError'
                    ? 'Izin mikrofon ditolak. Buka ikon gembok di samping alamat situs, lalu izinkan Mikrofon.'
                    : 'Mikrofon tidak ketemu atau sedang dipakai aplikasi lain.');
                return;
            }
            const type = ['audio/webm;codecs=opus', 'audio/mp4', 'audio/ogg;codecs=opus', 'audio/webm']
                .find((t) => MediaRecorder.isTypeSupported?.(t)) || '';
            this.chunks = [];
            this.samples = [];
            this.recorder = new MediaRecorder(this.stream, type ? { mimeType: type, audioBitsPerSecond: 32000 } : undefined);
            this.recorder.ondataavailable = (ev) => ev.data.size && this.chunks.push(ev.data);
            this.recorder.start(250);

            try {
                this.ctx = new (window.AudioContext || window.webkitAudioContext)();
                const analyser = this.ctx.createAnalyser();
                analyser.fftSize = 512;
                this.ctx.createMediaStreamSource(this.stream).connect(analyser);
                this.buffer = new Uint8Array(analyser.fftSize);
                this.analyser = analyser;
            } catch {
                this.analyser = null;
            }

            this.startedAt = performance.now();
            this.elapsed = 0;
            this.active = true;
            navigator.vibrate?.(15);
            this.timer = setInterval(() => this.tick(), 80);
        },
        tick() {
            this.elapsed = performance.now() - this.startedAt;
            let level = 8;
            if (this.analyser) {
                this.analyser.getByteTimeDomainData(this.buffer);
                let sum = 0;
                for (const v of this.buffer) sum += ((v - 128) / 128) ** 2;
                level = Math.min(100, Math.max(8, Math.sqrt(sum / this.buffer.length) * 420));
            }
            this.samples.push(level);
            this.levels = [...this.levels.slice(1), level];
            if (this.elapsed >= 5 * 60 * 1000) this.finish();
        },
        stopAll() {
            clearInterval(this.timer);
            this.stream?.getTracks().forEach((t) => t.stop());
            this.ctx?.close().catch(() => {});
            this.active = false;
            this.locked = false;
            this.slide = 0;
            this.levels = Array(32).fill(8);
        },
        cancel() {
            if (this.recorder && this.recorder.state !== 'inactive') {
                this.recorder.onstop = null;
                this.recorder.stop();
            }
            this.stopAll();
            navigator.vibrate?.([10, 40, 10]);
        },
        finish() {
            if (!this.active || !this.recorder) return;
            const seconds = Math.round((performance.now() - this.startedAt) / 1000);
            if (seconds < 1) {
                this.cancel();
                toast('Tahan tombol mic lebih lama untuk merekam.');
                return;
            }
            const samples = this.samples;
            const recorder = this.recorder;
            recorder.onstop = () => {
                const blob = new Blob(this.chunks, { type: recorder.mimeType || 'audio/webm' });
                this.upload(blob, seconds, this.peaks(samples));
            };
            recorder.stop();
            this.stopAll();
            this.sending = true;
        },
        peaks(samples) {
            const count = 40;
            const size = Math.max(1, samples.length / count);
            const out = [];
            for (let i = 0; i < count; i++) {
                const slice = samples.slice(Math.floor(i * size), Math.floor((i + 1) * size) || 1);
                out.push(slice.length ? Math.max(...slice) : 8);
            }
            const max = Math.max(...out, 1);
            return out.map((v) => Math.round(Math.max(10, (v / max) * 100)));
        },
        upload(blob, seconds, peaks) {
            const ext = blob.type.includes('mp4') ? 'm4a' : blob.type.includes('ogg') ? 'ogg' : 'webm';
            const file = new File([blob], `pesan-suara.${ext}`, { type: blob.type });
            this.$wire.upload('voice', file,
                () => this.$wire.sendVoice(seconds, peaks).finally(() => { this.sending = false; }),
                () => {
                    this.sending = false;
                    toast('Pesan suara gagal terkirim. Coba lagi ya.');
                });
        },
    };
}

function voice(duration) {
    return {
        playing: false,
        progress: 0,
        position: 0,
        rate: 1,
        duration,
        get label() {
            return format(this.playing || this.position > 0 ? this.position : this.duration);
        },
        length() {
            const a = this.$refs.audio;
            return Number.isFinite(a.duration) && a.duration > 0 ? a.duration : this.duration;
        },
        init() {
            const a = this.$refs.audio;
            a.addEventListener('timeupdate', () => {
                this.position = a.currentTime;
                this.progress = Math.min(1, a.currentTime / (this.length() || 1));
            });
            a.addEventListener('play', () => {
                this.playing = true;
                document.querySelectorAll('.gz-voice audio').forEach((other) => other !== a && other.pause());
            });
            a.addEventListener('pause', () => { this.playing = false; });
            a.addEventListener('ended', () => {
                this.playing = false;
                this.progress = 0;
                this.position = 0;
            });
        },
        toggle() {
            const a = this.$refs.audio;
            if (a.paused) {
                a.playbackRate = this.rate;
                a.play().catch(() => toast('Pesan suara ini belum bisa diputar di browser ini.'));
            } else {
                a.pause();
            }
        },
        jump(fraction) {
            const a = this.$refs.audio;
            const set = () => { a.currentTime = fraction * this.length(); };
            if (a.readyState === 0) {
                a.preload = 'auto';
                a.addEventListener('loadedmetadata', set, { once: true });
                a.load();
            } else {
                set();
            }
            this.progress = fraction;
            this.position = fraction * this.length();
        },
        seek(e) {
            const box = this.$refs.wave.getBoundingClientRect();
            this.jump(Math.min(1, Math.max(0, (e.clientX - box.left) / box.width)));
        },
        nudge(step) {
            this.jump(Math.min(1, Math.max(0, (this.position + step) / (this.length() || 1))));
        },
        cycleRate() {
            this.rate = this.rate === 1 ? 1.5 : this.rate === 1.5 ? 2 : 1;
            this.$refs.audio.playbackRate = this.rate;
        },
    };
}

export function registerChat(Alpine) {
    Alpine.data('gzRecorder', recorder);
    Alpine.data('gzVoice', voice);
    Alpine.data('gzMenu', menu);
    Alpine.data('gzEdit', editor);
    Alpine.data('gzForward', forwarder);
}

export function initChat() {
    initSound();
    initSwipe();
    initReceipts();
}

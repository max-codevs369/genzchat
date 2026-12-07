import { toast as showToast } from './toast';

function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

async function api(url, options = {}) {
    const res = await fetch(url, {
        credentials: 'same-origin',
        ...options,
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), ...(options.headers || {}) },
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw Object.assign(new Error(data.message || 'Gagal'), { data });
    return data;
}

function toast(message) {
    showToast(message);
}

const store = {
    loaded: false,
    me: null,
    mine: null,
    others: [],
    backgrounds: [],
    async load() {
        try {
            const data = await api('/status/feed');
            Object.assign(this, data, { loaded: true });
        } catch {}
    },
    open(group, start = null) {
        window.dispatchEvent(new CustomEvent('gz-status-open', { detail: { group, start } }));
    },
    compose(mode = 'text') {
        window.dispatchEvent(new CustomEvent('gz-status-compose', { detail: { mode } }));
    },
};

function viewer() {
    return {
        shown: false,
        queue: [],
        g: 0,
        i: 0,
        progress: 0,
        paused: false,
        ready: false,
        viewersOpen: false,
        viewers: [],
        raf: null,
        last: 0,
        get group() {
            return this.queue[this.g] || null;
        },
        get item() {
            return this.group?.items[this.i] || null;
        },
        get duration() {
            return this.item?.type === 'photo' ? 6000 : Math.min(9000, 4000 + (this.item?.body?.length || 0) * 35);
        },
        start(detail) {
            const s = Alpine.store('gzStatus');
            const others = s.others || [];
            if (detail.group.mine) this.queue = [detail.group];
            else {
                const at = others.findIndex((o) => o.user.id === detail.group.user.id);
                this.queue = at >= 0 ? others.slice(at) : [detail.group];
            }
            this.g = 0;
            const first = this.group.items.findIndex((x) => !x.seen);
            this.i = detail.start ?? (detail.group.mine || first < 0 ? 0 : first);
            this.shown = true;
            this.viewersOpen = false;
            document.documentElement.classList.add('overflow-hidden');
            this.show();
        },
        show() {
            this.progress = 0;
            this.paused = false;
            this.ready = this.item?.type !== 'photo';
            this.markSeen();
            cancelAnimationFrame(this.raf);
            this.last = performance.now();
            const tick = (now) => {
                if (!this.shown) return;
                if (!this.paused && this.ready && !this.viewersOpen) {
                    this.progress += (now - this.last) / this.duration;
                    if (this.progress >= 1) return this.next();
                }
                this.last = now;
                this.raf = requestAnimationFrame(tick);
            };
            this.raf = requestAnimationFrame(tick);
        },
        markSeen() {
            const item = this.item;
            if (!item || item.seen || this.group.mine) return;
            item.seen = true;
            this.group.unseen = Math.max(0, (this.group.unseen || 1) - 1);
            this.group.allSeen = this.group.unseen === 0;
            api(`/status/${item.id}/view`, { method: 'POST' }).catch(() => {});
        },
        next() {
            if (this.i < this.group.items.length - 1) this.i++;
            else if (this.g < this.queue.length - 1) {
                this.g++;
                this.i = 0;
            } else return this.close();
            this.show();
        },
        prev() {
            if (this.i > 0) this.i--;
            else if (this.g > 0) {
                this.g--;
                this.i = this.group.items.length - 1;
            }
            this.show();
        },
        tap(e) {
            const rect = e.currentTarget.getBoundingClientRect();
            if (e.clientX - rect.left < rect.width * 0.3) this.prev();
            else this.next();
        },
        close() {
            this.shown = false;
            this.viewersOpen = false;
            cancelAnimationFrame(this.raf);
            document.documentElement.classList.remove('overflow-hidden');
            const s = Alpine.store('gzStatus');
            s.others = [...s.others].sort((a, b) => Number(a.allSeen) - Number(b.allSeen));
        },
        bar(index) {
            if (index < this.i) return 100;
            if (index > this.i) return 0;
            return Math.min(100, this.progress * 100);
        },
        async openViewers() {
            this.viewersOpen = true;
            this.viewers = [];
            try {
                this.viewers = await api(`/status/${this.item.id}/viewers`);
            } catch {}
        },
        async remove() {
            const item = this.item;
            if (!item) return;
            try {
                await api(`/status/${item.id}`, { method: 'DELETE' });
                toast('Status dihapus', 'success');
                this.group.items.splice(this.i, 1);
                const s = Alpine.store('gzStatus');
                if (!this.group.items.length) {
                    s.mine = null;
                    return this.close();
                }
                this.i = Math.min(this.i, this.group.items.length - 1);
                this.show();
            } catch {
                toast('Gagal menghapus status', 'warning');
            }
        },
    };
}

function composer() {
    return {
        shown: false,
        mode: 'text',
        text: '',
        caption: '',
        bg: 0,
        file: null,
        preview: null,
        sending: false,
        get color() {
            const list = Alpine.store('gzStatus').backgrounds;
            return list[this.bg % (list.length || 1)] || '#3390ec';
        },
        start(detail) {
            this.reset();
            this.mode = detail.mode;
            this.shown = true;
            document.documentElement.classList.add('overflow-hidden');
            this.$nextTick(() => {
                if (this.mode === 'photo') this.$refs.file.click();
                else this.$refs.text?.focus();
            });
        },
        reset() {
            if (this.preview) URL.revokeObjectURL(this.preview);
            Object.assign(this, { text: '', caption: '', file: null, preview: null, sending: false });
        },
        pick(e) {
            const file = e.target.files?.[0];
            e.target.value = '';
            if (!file) {
                if (!this.file) this.mode = 'text';
                return;
            }
            if (!file.type.startsWith('image/')) return toast('Pilih file gambar ya', 'warning');
            if (file.size > 8 * 1024 * 1024) return toast('Foto maksimal 8 MB', 'warning');
            if (this.preview) URL.revokeObjectURL(this.preview);
            this.file = file;
            this.preview = URL.createObjectURL(file);
            this.mode = 'photo';
        },
        close() {
            this.shown = false;
            this.reset();
            document.documentElement.classList.remove('overflow-hidden');
        },
        async send() {
            const body = new FormData();
            if (this.mode === 'photo') {
                if (!this.file) return;
                body.append('photo', this.file);
                if (this.caption.trim()) body.append('body', this.caption.trim());
            } else {
                if (!this.text.trim()) return;
                body.append('body', this.text.trim());
                body.append('background', this.color);
            }
            this.sending = true;
            try {
                await api('/status', { method: 'POST', body });
                await Alpine.store('gzStatus').load();
                toast('Status terkirim. Hilang otomatis dalam 24 jam.', 'success');
                this.close();
            } catch (e) {
                toast(e.data?.message || 'Status gagal dikirim', 'warning');
                this.sending = false;
            }
        },
    };
}

export function registerStatus(Alpine) {
    Alpine.store('gzStatus', store);
    Alpine.data('gzStatusViewer', viewer);
    Alpine.data('gzStatusComposer', composer);
}

export function initStatus(channel) {
    const s = window.Alpine?.store('gzStatus');
    if (!s || !document.querySelector('[data-gz-status-strip]')) return;
    if (!s.loaded) s.load();
    if (initStatus.listening || !window.Echo) return;
    initStatus.listening = true;
    let timer;
    const reload = () => {
        clearTimeout(timer);
        timer = setTimeout(() => s.load(), 400);
    };
    window.Echo.private(channel).listen('.gz.status', reload).listen('.gz.status-view', reload);
}

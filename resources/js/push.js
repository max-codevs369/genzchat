const OPT_OUT = 'gz_push_off';
const DISMISSED = 'gz_push_prompt_dismissed';

export function pushSupported() {
    return 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
}

export function needsInstallForPush() {
    const ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
    const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone;
    return ios && !standalone;
}

function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

async function post(url, body, keepalive = false) {
    const res = await fetch(url, {
        method: 'POST',
        credentials: 'same-origin',
        keepalive,
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': csrf(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        body: JSON.stringify(body),
    });
    if (!res.ok) throw new Error('Server menolak permintaan notifikasi.');
    return res.json();
}

function keyToBytes(base64) {
    const padding = '='.repeat((4 - (base64.length % 4)) % 4);
    const raw = atob((base64 + padding).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(raw, (c) => c.charCodeAt(0));
}

function sameKey(sub, bytes) {
    const current = sub.options?.applicationServerKey;
    if (!current) return false;
    const a = new Uint8Array(current);
    return a.length === bytes.length && a.every((b, i) => b === bytes[i]);
}

export function registerWorker() {
    if (!('serviceWorker' in navigator)) return Promise.resolve(null);
    return navigator.serviceWorker.register('/sw.js', { scope: '/', updateViaCache: 'none' }).catch(() => null);
}

async function registration() {
    await registerWorker();
    return navigator.serviceWorker.ready;
}

export async function currentSubscription() {
    if (!pushSupported()) return null;
    const reg = await navigator.serviceWorker.getRegistration('/');
    return reg ? reg.pushManager.getSubscription() : null;
}

export async function enablePush() {
    if (!pushSupported()) throw new Error('Browser ini belum mendukung notifikasi.');
    const permission = Notification.permission === 'granted' ? 'granted' : await Notification.requestPermission();
    if (permission !== 'granted') throw new Error('Izin notifikasi ditolak. Aktifkan lewat ikon gembok di samping alamat situs.');
    const reg = await registration();
    const { key } = await fetch('/push/key', { headers: { Accept: 'application/json' } }).then((r) => r.json());
    if (!key) throw new Error('Server belum siap mengirim notifikasi.');
    const bytes = keyToBytes(key);
    let sub = await reg.pushManager.getSubscription();
    if (sub && !sameKey(sub, bytes)) {
        await sub.unsubscribe();
        sub = null;
    }
    if (!sub) sub = await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: bytes });
    const encoding = (PushManager.supportedContentEncodings || []).includes('aes128gcm') ? 'aes128gcm' : 'aesgcm';
    await post('/push/subscribe', { ...sub.toJSON(), encoding });
    localStorage.removeItem(OPT_OUT);
    return sub;
}

export async function disablePush({ remember = true } = {}) {
    if (remember) localStorage.setItem(OPT_OUT, '1');
    const sub = await currentSubscription();
    if (!sub) return;
    await post('/push/unsubscribe', { endpoint: sub.endpoint }, true).catch(() => {});
    await sub.unsubscribe().catch(() => {});
}

export async function pushState() {
    if (!pushSupported()) return needsInstallForPush() ? 'off' : 'unsupported';
    if (Notification.permission === 'denied') return 'blocked';
    const sub = await currentSubscription();
    return sub && Notification.permission === 'granted' ? 'on' : 'off';
}

export async function syncPush() {
    if (!pushSupported() || Notification.permission !== 'granted' || localStorage.getItem(OPT_OUT) === '1') return;
    try {
        await enablePush();
    } catch {
        return;
    }
}

export function registerAlpine(Alpine) {
    Alpine.store('gzPush', {
        state: 'unsupported',
        busy: false,
        dismissed: localStorage.getItem(DISMISSED) === '1',
        iosHint: needsInstallForPush(),
        async refresh() {
            this.state = await pushState();
        },
    });

    Alpine.data('gzNotif', () => ({
        get state() {
            return Alpine.store('gzPush').state;
        },
        get busy() {
            return Alpine.store('gzPush').busy;
        },
        get dismissed() {
            return Alpine.store('gzPush').dismissed;
        },
        get iosHint() {
            return Alpine.store('gzPush').iosHint;
        },
        dismiss() {
            localStorage.setItem(DISMISSED, '1');
            Alpine.store('gzPush').dismissed = true;
        },
        async toggle() {
            const store = Alpine.store('gzPush');
            if (store.busy) return;
            if (store.state === 'blocked') {
                window.dispatchEvent(new CustomEvent('gz-toast', { detail: 'Notifikasi diblokir. Buka ikon gembok di samping alamat situs, lalu izinkan Notifikasi.' }));
                return;
            }
            store.busy = true;
            try {
                if (store.state === 'on') {
                    await disablePush();
                    window.dispatchEvent(new CustomEvent('gz-toast', { detail: 'Notifikasi dimatikan di perangkat ini.' }));
                } else {
                    await enablePush();
                    window.dispatchEvent(new CustomEvent('gz-toast', { detail: 'Notifikasi aktif. Pesan baru akan tetap masuk walau aplikasi ditutup.' }));
                }
            } catch (e) {
                window.dispatchEvent(new CustomEvent('gz-toast', { detail: e.message }));
            } finally {
                await store.refresh();
                store.busy = false;
            }
        },
    }));

    Alpine.store('gzInstall', {
        available: false,
        event: null,
        async prompt() {
            if (!this.event) return;
            this.event.prompt();
            await this.event.userChoice.catch(() => null);
            this.event = null;
            this.available = false;
        },
    });

    window.addEventListener('beforeinstallprompt', (e) => {
        e.preventDefault();
        const store = Alpine.store('gzInstall');
        store.event = e;
        store.available = true;
    });
    window.addEventListener('appinstalled', () => {
        Alpine.store('gzInstall').available = false;
    });
}

export function watchLogout() {
    document.addEventListener('submit', async (e) => {
        const form = e.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-gz-logout') || form.dataset.done) return;
        e.preventDefault();
        form.dataset.done = '1';
        await Promise.race([disablePush({ remember: false }), new Promise((r) => setTimeout(r, 1500))]);
        form.submit();
    }, true);
}

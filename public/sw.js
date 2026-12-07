const CACHE = 'genz-v6';
const OFFLINE = '/offline.html';
const PRECACHE = [OFFLINE, '/icon-192x192.png', '/badge-96.png', '/favicon.ico'];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(CACHE).then((cache) => cache.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys()
            .then((keys) => Promise.all(keys.filter((key) => key !== CACHE).map((key) => caches.delete(key))))
            .then(() => self.clients.claim()),
    );
});

self.addEventListener('message', (event) => {
    if (event.data?.type === 'SKIP_WAITING') self.skipWaiting();
});

self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;
    const url = new URL(request.url);
    if (url.origin !== self.location.origin) return;

    if (request.mode === 'navigate') {
        event.respondWith(fetch(request).catch(() => caches.match(OFFLINE)));
        return;
    }

    const immutable = url.pathname.startsWith('/build/') || url.pathname.startsWith('/fonts/');
    const icon = /^\/(icon-[\w-]+|badge-96|apple-touch-icon)\.png$/.test(url.pathname) || url.pathname === '/favicon.ico';
    if (!immutable && !icon) return;

    event.respondWith(
        caches.match(request).then((cached) => {
            if (cached) return cached;
            return fetch(request).then((response) => {
                if (response.ok) {
                    const copy = response.clone();
                    caches.open(CACHE).then((cache) => cache.put(request, copy));
                }
                return response;
            });
        }),
    );
});

function lookingAt(clients, url) {
    const target = new URL(url, self.location.origin).pathname;
    return clients.some((client) => client.visibilityState === 'visible' && client.focused !== false && new URL(client.url).pathname === target);
}

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch {
        data = { body: event.data ? event.data.text() : '' };
    }
    const url = data.data?.url || data.url || '/chats';

    const ack = data.data?.ack;

    const acked = ack ? fetch(ack, { method: 'POST', credentials: 'omit', keepalive: true }).catch(() => {}) : Promise.resolve();

    event.waitUntil(Promise.all([acked, (async () => {
        const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        clients.forEach((client) => client.postMessage({ type: 'gz:push', url }));
        if (lookingAt(clients, url)) return;
        if (String(data.tag || '').startsWith('call-') && clients.some((c) => c.visibilityState === 'visible')) return;
        await self.registration.showNotification(data.title || 'GenZ Chat', {
            body: data.body || 'Ada pesan baru',
            icon: data.icon || '/icon-192x192.png',
            badge: data.badge || '/badge-96.png',
            tag: data.tag || 'genz',
            renotify: true,
            silent: false,
            vibrate: data.vibrate || [180, 80, 180],
            timestamp: Date.now(),
            data: { url },
        });
    })()]));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = new URL(event.notification.data?.url || '/chats', self.location.origin).href;
    event.waitUntil((async () => {
        const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        const exact = clients.find((client) => client.url === url);
        if (exact) return exact.focus();
        const any = clients.find((client) => client.url.startsWith(self.location.origin));
        if (any) {
            await any.focus();
            return any.navigate(url).catch(() => self.clients.openWindow(url));
        }
        return self.clients.openWindow(url);
    })());
});

self.addEventListener('pushsubscriptionchange', (event) => {
    const old = event.oldSubscription;
    event.waitUntil((async () => {
        let options = old?.options;
        if (!options?.applicationServerKey) {
            const { key } = await fetch('/push/key').then((r) => r.json());
            const raw = atob((key + '='.repeat((4 - (key.length % 4)) % 4)).replace(/-/g, '+').replace(/_/g, '/'));
            options = { userVisibleOnly: true, applicationServerKey: Uint8Array.from(raw, (c) => c.charCodeAt(0)) };
        }
        const fresh = event.newSubscription || await self.registration.pushManager.subscribe(options);
        if (!old?.endpoint) return;
        await fetch('/push/renew', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ old_endpoint: old.endpoint, ...fresh.toJSON() }),
        });
    })().catch(() => {}));
});

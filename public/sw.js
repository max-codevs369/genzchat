const CACHE = 'genz-v10';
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

async function closeTagged(tag) {
    const open = await self.registration.getNotifications({ tag });
    open.forEach((n) => n.close());
}

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch {
        data = { body: event.data ? event.data.text() : '' };
    }
    const extra = data.data || {};
    const url = extra.url || data.url || '/chats';

    const ack = extra.ack;

    const acked = ack ? fetch(ack, { method: 'POST', credentials: 'omit', keepalive: true }).catch(() => {}) : Promise.resolve();

    event.waitUntil(Promise.all([acked, (async () => {
        const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
        const visible = clients.some((c) => c.visibilityState === 'visible');
        clients.forEach((client) => client.postMessage({ type: 'gz:push', url }));

        if (extra.kind === 'call-end') {
            await closeTagged(extra.ringTag || 'call-' + extra.call);
            if (visible) return;
        } else if (extra.kind === 'call') {
            if (visible) return;
            await self.registration.showNotification(data.title || 'GenZ Chat', {
                body: data.body || 'Panggilan masuk',
                icon: data.icon || '/icon-192x192.png',
                badge: data.badge || '/badge-96.png',
                tag: data.tag,
                renotify: true,
                requireInteraction: true,
                silent: false,
                vibrate: data.vibrate || [600, 300, 600, 300, 600],
                actions: data.actions || [],
                timestamp: Date.now(),
                data: extra,
            });
            return;
        } else if (lookingAt(clients, url)) {
            return;
        }

        await self.registration.showNotification(data.title || 'GenZ Chat', {
            body: data.body || 'Ada pesan baru',
            icon: data.icon || '/icon-192x192.png',
            badge: data.badge || '/badge-96.png',
            tag: data.tag || 'genz',
            renotify: true,
            silent: false,
            vibrate: data.vibrate || [180, 80, 180],
            actions: data.actions || [],
            timestamp: Date.now(),
            data: { url, message: extra.message },
        });
    })()]));
});

async function openApp(url) {
    const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    const exact = clients.find((client) => client.url === url);
    if (exact) return exact.focus();
    const any = clients.find((client) => client.url.startsWith(self.location.origin));
    if (any) {
        await any.focus();
        return any.navigate(url).catch(() => self.clients.openWindow(url));
    }
    return self.clients.openWindow(url);
}

self.addEventListener('notificationclick', (event) => {
    const extra = event.notification.data || {};
    event.notification.close();

    if (extra.kind === 'call' && event.action === 'decline') {
        event.waitUntil(fetch(extra.decline, { method: 'POST', credentials: 'omit', keepalive: true }).catch(() => {}));
        return;
    }

    const target = new URL(extra.url || '/chats', self.location.origin);
    if (extra.kind === 'call' && event.action === 'answer') target.searchParams.set('answer', '1');
    if (event.action === 'reply' && extra.message) target.searchParams.set('reply', String(extra.message));
    if (extra.kind === 'call') {
        event.waitUntil(openCall(target, event.action === 'answer'));
        return;
    }
    event.waitUntil(openApp(target.href));
});

async function openCall(target, answer) {
    const clients = await self.clients.matchAll({ type: 'window', includeUncontrolled: true });
    const page = clients.find((client) => new URL(client.url).pathname.startsWith('/chats'));
    if (!page) return openApp(target.href);
    await page.focus().catch(() => {});
    const group = target.searchParams.has('gcall');
    page.postMessage({ type: 'gz:call', group, call: Number(target.searchParams.get(group ? 'gcall' : 'call')), answer });
}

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

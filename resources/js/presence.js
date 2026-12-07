const online = new Set();
const typing = new Map();
let lastTypingSent = 0;
let typingConv = null;
let started = false;

function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function post(url, body = {}) {
    return fetch(url, {
        method: 'POST',
        keepalive: true,
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf(), Accept: 'application/json' },
        body: JSON.stringify(body),
    }).catch(() => {});
}

function clock(date = new Date()) {
    return `${String(date.getHours()).padStart(2, '0')}:${String(date.getMinutes()).padStart(2, '0')}`;
}

function typingText(entry, group) {
    const verb = entry.state === 'recording' ? 'merekam suara…' : 'mengetik…';
    return group ? `${entry.name} ${verb}` : verb;
}

export function applyPresence() {
    const now = Date.now();
    for (const [conv, entry] of typing) if (entry.until < now) typing.delete(conv);

    document.querySelectorAll('[data-gz-online]').forEach((el) => {
        el.classList.toggle('is-online', online.has(Number(el.dataset.gzOnline)));
    });

    document.querySelectorAll('[data-gz-sub]').forEach((el) => {
        const entry = typing.get(el.dataset.conv);
        let text = el.dataset.idle || '';
        let live = false;
        if (entry) {
            text = typingText(entry, el.dataset.group === '1');
            live = true;
        } else if (el.dataset.peer && online.has(Number(el.dataset.peer))) {
            text = 'online';
            live = true;
        }
        if (el.textContent !== text) el.textContent = text;
        el.classList.toggle('is-live', live);
    });

    document.querySelectorAll('[data-gz-preview]').forEach((el) => {
        const entry = typing.get(el.dataset.gzPreview);
        let line = el.querySelector(':scope > .gz-typing-line');
        if (entry) {
            if (!line) {
                line = document.createElement('span');
                line.className = 'gz-typing-line';
                el.prepend(line);
            }
            line.textContent = typingText(entry, false);
            el.classList.add('is-typing');
        } else {
            line?.remove();
            el.classList.remove('is-typing');
        }
    });
}

function track(conv, entry) {
    if (entry.state === 'stop') typing.delete(conv);
    else typing.set(conv, { ...entry, until: Date.now() + 5000 });
    applyPresence();
    setTimeout(applyPresence, 5200);
}

export function sendTyping(conversation, state = 'typing') {
    if (!conversation) return;
    const now = Date.now();
    if (state !== 'stop' && conversation === typingConv && now - lastTypingSent < 2500) return;
    if (state === 'stop' && typingConv !== conversation) return;
    lastTypingSent = state === 'stop' ? 0 : now;
    typingConv = state === 'stop' ? null : conversation;
    post('/presence/typing', { conversation, state });
}

export function clearTyping(conversation, user) {
    const entry = typing.get(conversation);
    if (entry && (!user || entry.user === user)) {
        typing.delete(conversation);
        applyPresence();
    }
}

export function isOnline(id) {
    return online.has(Number(id));
}

export function initPresence(channel) {
    if (started || !window.Echo) return;
    started = true;

    window.Echo.join('online')
        .here((members) => {
            members.forEach((m) => online.add(Number(m.id)));
            applyPresence();
        })
        .joining((m) => {
            online.add(Number(m.id));
            applyPresence();
        })
        .leaving((m) => {
            online.delete(Number(m.id));
            document.querySelectorAll(`[data-gz-sub][data-peer="${m.id}"]`).forEach((el) => {
                el.dataset.idle = `terakhir dilihat hari ini ${clock()}`;
            });
            applyPresence();
        });

    window.Echo.private(channel).listen('.gz.typing', (event) => {
        track(String(event.conversation), event);
    });

    document.addEventListener('input', (e) => {
        if (e.target.id !== 'chat-input-field') return;
        const conv = document.querySelector('main.gz-thread[data-gz-conv]')?.dataset.gzConv;
        if (e.target.value.trim()) sendTyping(conv);
        else sendTyping(conv, 'stop');
    });

    post('/presence/ping');
    setInterval(() => {
        if (document.visibilityState === 'visible') post('/presence/ping');
    }, 60000);
    document.addEventListener('visibilitychange', () => post('/presence/ping'));
    window.addEventListener('pagehide', () => post('/presence/ping'));
}

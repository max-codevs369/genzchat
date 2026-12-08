import { playEnd, startRing, stopRing } from './sound';
import { toast } from './toast';

function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

export async function api(url, body) {
    const res = await fetch(url, {
        method: body === undefined ? 'GET' : 'POST',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf() },
        body: body === undefined ? undefined : JSON.stringify(body),
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw Object.assign(new Error(data.message || 'error'), { status: res.status, data });
    return data;
}

let iceConfig = null;
let iceUntil = 0;
const els = {};

export async function ice() {
    if (!iceConfig || Date.now() > iceUntil) {
        try {
            const data = await api('/call/ice');
            iceConfig = { iceServers: data.iceServers };
            iceUntil = Date.now() + Math.max(300, (data.ttl || 3600) / 2) * 1000;
        } catch {
            if (!iceConfig) return { iceServers: [{ urls: 'stun:stun.l.google.com:19302' }] };
        }
    }
    return iceConfig;
}

export function sdp(text) {
    const body = String(text || '').replace(/\r?\n/g, '\r\n').trimEnd();
    return body + '\r\n';
}

export function gathered(pc) {
    if (pc.iceGatheringState === 'complete') return Promise.resolve();
    return new Promise((resolve) => {
        let finished = false;
        let grace = null;
        const done = () => {
            if (finished) return;
            finished = true;
            clearTimeout(grace);
            clearTimeout(limit);
            pc.removeEventListener('icegatheringstatechange', check);
            pc.removeEventListener('icecandidate', found);
            resolve();
        };
        const check = () => pc.iceGatheringState === 'complete' && done();
        const found = (e) => {
            if (e.candidate?.type === 'relay' && !grace) grace = setTimeout(done, 250);
        };
        pc.addEventListener('icegatheringstatechange', check);
        pc.addEventListener('icecandidate', found);
        const limit = setTimeout(done, 5000);
        if (/ typ relay/.test(pc.localDescription?.sdp || '')) grace = setTimeout(done, 250);
    });
}

const reasons = {
    declined: 'Panggilan ditolak',
    busy: 'Sedang dalam panggilan lain',
    missed: 'Tidak dijawab',
    cancelled: 'Panggilan dibatalkan',
    ended: 'Panggilan selesai',
    failed: 'Koneksi terputus',
};

function call() {
    return {
        state: 'idle',
        id: null,
        video: false,
        peer: null,
        note: '',
        muted: false,
        cameraOff: false,
        facing: 'user',
        seconds: 0,
        remoteVideo: false,
        pc: null,
        local: null,
        timer: null,
        ringTimeout: null,
        lostTimer: null,
        get label() {
            if (this.state === 'outgoing') return this.note || 'Memanggil…';
            if (this.state === 'incoming') return this.video ? 'Panggilan video masuk' : 'Panggilan suara masuk';
            if (this.state === 'connecting') return 'Menyambungkan…';
            if (this.state === 'active') return `${String(Math.floor(this.seconds / 60)).padStart(2, '0')}:${String(this.seconds % 60).padStart(2, '0')}`;
            return this.note;
        },
        get shown() {
            return this.state !== 'idle';
        },
        init() {
            window.gzCall = this;
            ['remoteAudio', 'remoteVideo', 'localVideo'].forEach((name) => (els[name] = this.$el.querySelector(`[x-ref="${name}"]`)));
            const channel = document.querySelector('meta[name="gz-user-channel"]')?.content;
            if (channel && window.Echo) {
                window.Echo.private(channel)
                    .listen('.gz.call', (e) => this.incoming(e))
                    .listen('.gz.call-answer', (e) => this.answered(e))
                    .listen('.gz.call-end', (e) => this.remoteEnded(e))
                    .listen('.gz.call-ringing', (e) => this.ringingAt(e.id));
            }
            document.addEventListener('click', (e) => {
                const again = e.target.closest('[data-gz-callback]');
                if (again) {
                    document.querySelector(`header [data-gz-call="${again.dataset.gzCallback}"], header [data-gz-gcall="${again.dataset.gzCallback}"]`)?.click();
                    return;
                }
                const button = e.target.closest('[data-gz-call]');
                if (button) this.start(button.dataset.conv, button.dataset.gzCall === 'video', { name: button.dataset.name, avatar: button.dataset.avatar || null, initials: button.dataset.initials });
            });
            const pending = new URLSearchParams(location.search).get('call');
            if (pending) this.resume(pending, new URLSearchParams(location.search).get('answer') === '1');
            navigator.serviceWorker?.addEventListener('message', (e) => {
                if (e.data?.type !== 'gz:call' || e.data.group) return;
                if (Number(this.id) === e.data.call && this.state === 'incoming') {
                    if (e.data.answer) this.accept();
                    return;
                }
                if (this.state === 'idle') this.resume(e.data.call, e.data.answer);
            });
            window.addEventListener('pagehide', () => {
                if (this.id && ['outgoing', 'connecting', 'active'].includes(this.state)) navigator.sendBeacon?.(`/call/${this.id}/end?_token=${encodeURIComponent(csrf())}`, new Blob([JSON.stringify({ reason: 'ended' })], { type: 'application/json' }));
            });
        },
        async media(video) {
            const constraints = { audio: { echoCancellation: true, noiseSuppression: true, autoGainControl: true }, video: video ? { facingMode: this.facing, width: { ideal: 1280 }, height: { ideal: 720 } } : false };
            try {
                return await navigator.mediaDevices.getUserMedia(constraints);
            } catch (err) {
                if (video) {
                    try {
                        toast('Kamera tidak bisa dipakai, lanjut dengan suara saja.');
                        this.video = false;
                        return await navigator.mediaDevices.getUserMedia({ audio: constraints.audio, video: false });
                    } catch {}
                }
                throw err;
            }
        },
        async peerConnection() {
            const pc = new RTCPeerConnection(await ice());
            this.local.getTracks().forEach((t) => pc.addTrack(t, this.local));
            pc.ontrack = (e) => {
                const stream = e.streams[0];
                els.remoteAudio.srcObject = stream;
                els.remoteVideo.srcObject = stream;
                els.remoteAudio.play().catch(() => {});
                this.remoteVideo = stream.getVideoTracks().length > 0;
                stream.onaddtrack = () => (this.remoteVideo = stream.getVideoTracks().length > 0);
            };
            pc.onconnectionstatechange = () => {
                const s = pc.connectionState;
                if (s === 'connected') {
                    clearTimeout(this.lostTimer);
                    if (this.state !== 'active') this.connected();
                } else if (s === 'disconnected') {
                    this.note = 'Menyambungkan ulang…';
                    clearTimeout(this.lostTimer);
                    this.lostTimer = setTimeout(() => pc.connectionState !== 'connected' && this.hangup('failed'), 15000);
                } else if (s === 'failed') {
                    console.warn('[gz-call] connection failed');
                    this.hangup('failed');
                }
            };
            this.pc = pc;
            return pc;
        },
        showLocal() {
            this.$nextTick(() => {
                if (els.localVideo) els.localVideo.srcObject = this.local;
            });
        },
        async start(conversation, video, peer) {
            if (this.state !== 'idle' || window.gzGroupCall?.busy) return toast('Masih ada panggilan yang berjalan');
            if (!navigator.mediaDevices?.getUserMedia || !window.RTCPeerConnection) return toast('Browser ini belum mendukung panggilan');
            this.reset();
            this.video = video;
            this.peer = peer;
            this.state = 'outgoing';
            this.note = 'Menyiapkan…';
            try {
                this.local = await this.media(video);
            } catch {
                this.cleanup();
                return toast('Izinkan akses mikrofon' + (video ? ' dan kamera' : '') + ' dulu di browser.');
            }
            this.showLocal();
            try {
                const pc = await this.peerConnection();
                await pc.setLocalDescription(await pc.createOffer());
                await gathered(pc);
                if (this.state !== 'outgoing') return;
                const res = await api('/call', { conversation, video: this.video, offer: pc.localDescription.sdp });
                this.id = res.id;
                this.note = this.ringingFor === res.id ? 'Berdering…' : 'Memanggil…';
                startRing('outgoing');
                this.ringTimeout = setTimeout(() => this.state === 'outgoing' && this.hangup('missed'), 45000);
            } catch (err) {
                this.finish(err.status === 409 ? reasons.busy : err.status === 429 ? 'Terlalu sering menelepon, tunggu sebentar ya' : 'Panggilan gagal dimulai');
            }
        },
        ringingAt(id) {
            if (this.state !== 'outgoing') return;
            if (this.id === null) this.ringingFor = id;
            else if (this.id === id) this.note = 'Berdering…';
        },
        async incoming(e) {
            if (this.state !== 'idle' || window.gzGroupCall?.busy) {
                if (e.id !== this.id) api(`/call/${e.id}/end`, { reason: 'busy' }).catch(() => {});
                return;
            }
            this.reset();
            Object.assign(this, { id: e.id, video: e.video, peer: e.peer, state: 'incoming' });
            startRing('incoming');
            api(`/call/${e.id}/ringing`, {}).catch(() => {});
            if (navigator.vibrate && navigator.userActivation?.hasBeenActive) navigator.vibrate([400, 200, 400]);
            this.ringTimeout = setTimeout(() => this.state === 'incoming' && this.finish(reasons.missed), 60000);
        },
        async resume(id, answer = false) {
            history.replaceState(null, '', location.pathname);
            try {
                const data = await api(`/call/${id}`);
                if (data.status === 'ringing' && data.incoming && this.state === 'idle') {
                    await this.incoming(data);
                    if (answer) this.accept();
                } else if (data.incoming && data.status !== 'active') {
                    toast(data.status === 'missed' || data.status === 'cancelled' ? 'Panggilan sudah berakhir, kamu melewatkannya' : 'Panggilan sudah berakhir');
                }
            } catch {}
        },
        async accept() {
            if (this.state !== 'incoming') return;
            stopRing();
            this.state = 'connecting';
            try {
                const data = await api(`/call/${this.id}`);
                if (data.status !== 'ringing' || !data.offer) return this.finish(reasons.cancelled);
                this.local = await this.media(this.video);
                this.showLocal();
                const pc = await this.peerConnection();
                await pc.setRemoteDescription({ type: 'offer', sdp: sdp(data.offer) });
                await pc.setLocalDescription(await pc.createAnswer());
                await gathered(pc);
                await api(`/call/${this.id}/answer`, { answer: pc.localDescription.sdp });
            } catch (err) {
                console.warn('[gz-call] accept', err);
                if (err?.name === 'NotAllowedError' || err?.name === 'NotFoundError') {
                    toast('Izinkan akses mikrofon dulu di browser.');
                    return this.hangup('declined');
                }
                this.hangup('failed');
            }
        },
        async answered(e) {
            if (e.id !== this.id || this.state !== 'outgoing') return;
            stopRing();
            clearTimeout(this.ringTimeout);
            this.state = 'connecting';
            try {
                const data = await api(`/call/${this.id}`);
                await this.pc.setRemoteDescription({ type: 'answer', sdp: sdp(data.answer) });
            } catch (err) {
                console.warn('[gz-call] answer', err);
                this.hangup('failed');
            }
        },
        connected() {
            stopRing();
            clearTimeout(this.ringTimeout);
            this.state = 'active';
            this.note = '';
            this.seconds = 0;
            clearInterval(this.timer);
            this.timer = setInterval(() => this.seconds++, 1000);
        },
        decline() {
            this.hangup('declined');
        },
        hangup(reason = 'ended') {
            const id = this.id;
            const wasActive = this.state === 'active';
            if (id) api(`/call/${id}/end`, { reason }).catch(() => {});
            this.finish(wasActive ? reasons.ended : reason === 'failed' ? reasons.failed : reason === 'missed' ? reasons.missed : '');
        },
        remoteEnded(e) {
            if (e.id !== this.id) return;
            this.finish(reasons[e.reason] || reasons.ended);
        },
        finish(message) {
            this.cleanup();
            playEnd();
            if (message) {
                this.note = message;
                this.state = 'ended';
                setTimeout(() => this.state === 'ended' && (this.state = 'idle'), 1600);
            } else {
                this.state = 'idle';
            }
        },
        cleanup() {
            stopRing();
            clearTimeout(this.ringTimeout);
            clearTimeout(this.lostTimer);
            clearInterval(this.timer);
            this.pc?.close();
            this.pc = null;
            this.local?.getTracks().forEach((t) => t.stop());
            this.local = null;
            if (els.remoteAudio) els.remoteAudio.srcObject = null;
            if (els.remoteVideo) els.remoteVideo.srcObject = null;
            this.remoteVideo = false;
            this.id = null;
        },
        reset() {
            Object.assign(this, { muted: false, cameraOff: false, seconds: 0, note: '', remoteVideo: false, facing: 'user', ringingFor: null });
        },
        toggleMute() {
            this.muted = !this.muted;
            this.local?.getAudioTracks().forEach((t) => (t.enabled = !this.muted));
        },
        toggleCamera() {
            this.cameraOff = !this.cameraOff;
            this.local?.getVideoTracks().forEach((t) => (t.enabled = !this.cameraOff));
        },
        async flip() {
            if (!this.local || !this.video) return;
            this.facing = this.facing === 'user' ? 'environment' : 'user';
            try {
                const fresh = await navigator.mediaDevices.getUserMedia({ video: { facingMode: this.facing } });
                const track = fresh.getVideoTracks()[0];
                const sender = this.pc?.getSenders().find((s) => s.track?.kind === 'video');
                await sender?.replaceTrack(track);
                this.local.getVideoTracks().forEach((t) => {
                    t.stop();
                    this.local.removeTrack(t);
                });
                this.local.addTrack(track);
                this.showLocal();
            } catch {
                toast('Kamera lain tidak tersedia');
            }
        },
    };
}

export function registerCall(Alpine) {
    Alpine.data('gzCall', call);
}

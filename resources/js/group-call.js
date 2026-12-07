import { api, gathered, ice, sdp } from './call';
import { playEnd, startRing, stopRing } from './sound';
import { toast } from './toast';

const pcs = new Map();
const streams = new Map();
let local = null;
let iceCfg = null;

function csrf() {
    return document.querySelector('meta[name="csrf-token"]')?.content || '';
}

function groupCall() {
    return {
        state: 'idle',
        call: null,
        peers: [],
        muted: false,
        cameraOff: false,
        facing: 'user',
        seconds: 0,
        note: '',
        timer: null,
        beatTimer: null,
        ringTimeout: null,
        get shown() {
            return this.state !== 'idle';
        },
        get busy() {
            return this.state === 'joining' || this.state === 'active';
        },
        get count() {
            return this.peers.length + 1;
        },
        get label() {
            if (this.state === 'incoming') return `${this.call?.starter?.name?.split(' ')[0] || 'Teman'} mengajak ${this.call?.video ? 'panggilan video' : 'panggilan suara'} grup`;
            if (this.state === 'joining') return 'Menyambungkan…';
            if (this.state === 'active') {
                const t = `${String(Math.floor(this.seconds / 60)).padStart(2, '0')}:${String(this.seconds % 60).padStart(2, '0')}`;
                return this.peers.length ? `${this.count} orang · ${t}` : `Menunggu yang lain bergabung… ${t}`;
            }
            return this.note;
        },
        init() {
            window.gzGroupCall = this;
            const channel = document.querySelector('meta[name="gz-user-channel"]')?.content;
            if (channel && window.Echo) {
                window.Echo.private(channel)
                    .listen('.gz.gcall', (e) => this.incoming(e))
                    .listen('.gz.gcall-member', (e) => this.member(e))
                    .listen('.gz.gcall-signal', (e) => this.onSignal(e))
                    .listen('.gz.gcall-state', (e) => this.peerState(e))
                    .listen('.gz.gcall-end', (e) => {
                        if (this.state === 'incoming' && this.call?.id === e.call) this.finish('Panggilan grup sudah berakhir');
                    });
            }
            document.addEventListener('click', (e) => {
                const start = e.target.closest('[data-gz-gcall]');
                if (start) return this.start(start.dataset.conv, start.dataset.gzGcall === 'video');
                const join = e.target.closest('[data-gz-gcall-join]');
                if (join) this.joinById(Number(join.dataset.gzGcallJoin));
            });
            const params = new URLSearchParams(location.search);
            if (params.get('gcall')) this.resume(Number(params.get('gcall')), params.get('answer') === '1');
            navigator.serviceWorker?.addEventListener('message', (e) => {
                if (e.data?.type !== 'gz:call' || !e.data.group) return;
                if (this.state === 'active' || this.state === 'joining') return;
                if (this.state === 'incoming' && this.call?.id === e.data.call) {
                    if (e.data.answer) this.accept();
                    return;
                }
                this.resume(e.data.call, e.data.answer);
            });
            window.addEventListener('pagehide', () => {
                if (this.call && (this.state === 'active' || this.state === 'joining')) {
                    navigator.sendBeacon?.(`/group-call/${this.call.id}/leave?_token=${encodeURIComponent(csrf())}`);
                }
            });
        },
        otherCallBusy() {
            return window.gzCall && window.gzCall.state !== 'idle';
        },
        async start(conversation, video) {
            if (this.busy || this.otherCallBusy()) return toast('Masih ada panggilan yang berjalan');
            if (!navigator.mediaDevices?.getUserMedia || !window.RTCPeerConnection) return toast('Browser ini belum mendukung panggilan');
            this.reset();
            this.state = 'joining';
            this.note = '';
            try {
                local = await this.media(video);
            } catch {
                this.state = 'idle';
                return toast('Izinkan akses mikrofon' + (video ? ' dan kamera' : '') + ' dulu di browser.');
            }
            try {
                const data = await api('/group-call', { conversation, video });
                await this.enter(data);
            } catch (err) {
                this.cleanup();
                this.state = 'idle';
                toast(err.status === 409 ? 'Panggilan grup sudah penuh (maks. 8 orang)' : err.status === 429 ? 'Terlalu sering menelepon, tunggu sebentar ya' : 'Panggilan grup gagal dimulai');
            }
        },
        async joinById(id) {
            if (this.busy || this.otherCallBusy()) return toast('Masih ada panggilan yang berjalan');
            this.reset();
            this.state = 'joining';
            try {
                const info = await api(`/group-call/${id}`);
                local = await this.media(info.video);
                const data = await api(`/group-call/${id}/join`, {});
                await this.enter(data);
            } catch (err) {
                this.cleanup();
                this.state = 'idle';
                if (err?.name === 'NotAllowedError' || err?.name === 'NotFoundError') return toast('Izinkan akses mikrofon dulu di browser.');
                toast(err.status === 410 ? 'Panggilan grup sudah berakhir' : err.status === 409 ? 'Panggilan grup sudah penuh (maks. 8 orang)' : 'Gagal bergabung ke panggilan');
            }
        },
        async resume(id, answer) {
            const params = new URLSearchParams(location.search);
            params.delete('gcall');
            params.delete('answer');
            history.replaceState(null, '', location.pathname + (params.toString() ? `?${params}` : ''));
            try {
                const info = await api(`/group-call/${id}`);
                if (info.status !== 'active') return toast('Panggilan grup sudah berakhir');
                if (answer) return this.joinById(id);
                if (info.mine === 'ringing' || info.mine === 'declined' || info.mine === 'left') this.incoming(info);
            } catch {}
        },
        async media(video) {
            const audio = { echoCancellation: true, noiseSuppression: true, autoGainControl: true };
            try {
                return await navigator.mediaDevices.getUserMedia({ audio, video: video ? { facingMode: this.facing, width: { ideal: 640 }, height: { ideal: 480 } } : false });
            } catch (err) {
                if (!video) throw err;
                toast('Kamera tidak bisa dipakai, lanjut dengan suara saja.');
                this.cameraOff = true;
                return navigator.mediaDevices.getUserMedia({ audio, video: false });
            }
        },
        async enter(data) {
            this.call = data;
            this.state = 'active';
            this.seconds = 0;
            clearInterval(this.timer);
            this.timer = setInterval(() => this.seconds++, 1000);
            clearInterval(this.beatTimer);
            this.beatTimer = setInterval(() => this.beat(), 20000);
            this.attach();
            for (const person of data.members || []) {
                this.addPeer(person);
                this.offerTo(person.id).catch(() => {});
            }
            if (this.cameraOff) this.sendState();
        },
        incoming(e) {
            if (this.state !== 'idle' || this.otherCallBusy()) return;
            this.reset();
            this.call = e;
            this.state = 'incoming';
            startRing('incoming');
            if (navigator.vibrate && navigator.userActivation?.hasBeenActive) navigator.vibrate([400, 200, 400]);
            clearTimeout(this.ringTimeout);
            this.ringTimeout = setTimeout(() => this.state === 'incoming' && this.finish('Panggilan tak terjawab'), 45000);
        },
        accept() {
            if (this.state !== 'incoming') return;
            stopRing();
            clearTimeout(this.ringTimeout);
            this.joinById(this.call.id);
        },
        decline() {
            if (this.call) api(`/group-call/${this.call.id}/decline`, {}).catch(() => {});
            this.finish('');
        },
        leave() {
            if (this.call) api(`/group-call/${this.call.id}/leave`, {}).catch(() => {});
            this.finish('Kamu keluar dari panggilan');
        },
        async beat() {
            if (!this.call || this.state !== 'active') return;
            try {
                const res = await api(`/group-call/${this.call.id}/beat`, {});
                if (res.status !== 'active' || res.mine !== 'joined') this.finish('Panggilan grup berakhir');
            } catch {}
        },
        addPeer(person) {
            const existing = this.peers.find((p) => p.id === person.id);
            if (existing) return Object.assign(existing, person);
            this.peers.push({ camera: true, mic: true, connected: false, ...person });
        },
        removePeer(id) {
            pcs.get(id)?.close();
            pcs.delete(id);
            streams.delete(id);
            this.peers = this.peers.filter((p) => p.id !== id);
        },
        member(e) {
            if (!this.call || e.call !== this.call.id || this.state !== 'active') return;
            if (e.event === 'join') this.addPeer({ id: e.id, name: e.name, avatar: e.avatar, initials: e.initials });
            else this.removePeer(e.user);
        },
        peerState(e) {
            if (!this.call || e.call !== this.call.id) return;
            const peer = this.peers.find((p) => p.id === e.user);
            if (peer) Object.assign(peer, { camera: e.camera, mic: e.mic });
        },
        makePc(id) {
            pcs.get(id)?.close();
            const pc = new RTCPeerConnection(iceCfg);
            local?.getTracks().forEach((t) => pc.addTrack(t, local));
            pc.ontrack = (e) => {
                streams.set(id, e.streams[0]);
                this.attach();
            };
            pc.onconnectionstatechange = () => {
                const peer = this.peers.find((p) => p.id === id);
                if (peer) peer.connected = pc.connectionState === 'connected';
                if (pc.connectionState === 'failed') {
                    console.warn('[gz-gcall] peer failed', id);
                    if (peer) peer.failed = true;
                }
            };
            pcs.set(id, pc);
            return pc;
        },
        async offerTo(id) {
            iceCfg = await ice();
            const pc = this.makePc(id);
            await pc.setLocalDescription(await pc.createOffer());
            await gathered(pc);
            if (!this.call || this.state !== 'active') return;
            await api(`/group-call/${this.call.id}/signal`, { to: id, kind: 'offer', sdp: pc.localDescription.sdp });
        },
        async onSignal(e) {
            if (!this.call || e.call !== this.call.id || this.state !== 'active') return;
            try {
                const signal = await api(`/group-call/signal/${e.key}`);
                if (signal.kind === 'offer') {
                    if (!this.peers.find((p) => p.id === signal.from)) this.addPeer({ id: signal.from, name: 'Peserta', initials: '?' });
                    iceCfg = await ice();
                    const pc = this.makePc(signal.from);
                    await pc.setRemoteDescription({ type: 'offer', sdp: sdp(signal.sdp) });
                    await pc.setLocalDescription(await pc.createAnswer());
                    await gathered(pc);
                    await api(`/group-call/${this.call.id}/signal`, { to: signal.from, kind: 'answer', sdp: pc.localDescription.sdp });
                    if (this.muted || this.cameraOff) this.sendState();
                } else {
                    await pcs.get(signal.from)?.setRemoteDescription({ type: 'answer', sdp: sdp(signal.sdp) });
                }
            } catch (err) {
                console.warn('[gz-gcall] signal', err);
            }
        },
        attach() {
            this.$nextTick(() => {
                document.querySelectorAll('[data-gz-peer-video]').forEach((video) => {
                    const stream = streams.get(Number(video.dataset.gzPeerVideo));
                    if (stream && video.srcObject !== stream) {
                        video.srcObject = stream;
                        video.play().catch(() => {});
                    }
                });
                const mine = document.querySelector('[data-gz-local-video]');
                if (mine && local && mine.srcObject !== local) mine.srcObject = local;
            });
        },
        hasVideo(id) {
            return Boolean(streams.get(id)?.getVideoTracks().length);
        },
        sendState() {
            if (this.call) api(`/group-call/${this.call.id}/state`, { camera: !this.cameraOff, mic: !this.muted }).catch(() => {});
        },
        toggleMute() {
            this.muted = !this.muted;
            local?.getAudioTracks().forEach((t) => (t.enabled = !this.muted));
            this.sendState();
        },
        toggleCamera() {
            if (!local?.getVideoTracks().length) return toast('Kamera tidak tersedia');
            this.cameraOff = !this.cameraOff;
            local.getVideoTracks().forEach((t) => (t.enabled = !this.cameraOff));
            this.sendState();
        },
        async flip() {
            if (!local?.getVideoTracks().length) return;
            this.facing = this.facing === 'user' ? 'environment' : 'user';
            try {
                const fresh = await navigator.mediaDevices.getUserMedia({ video: { facingMode: this.facing } });
                const track = fresh.getVideoTracks()[0];
                for (const pc of pcs.values()) await pc.getSenders().find((s) => s.track?.kind === 'video')?.replaceTrack(track);
                local.getVideoTracks().forEach((t) => {
                    t.stop();
                    local.removeTrack(t);
                });
                local.addTrack(track);
                const mine = document.querySelector('[data-gz-local-video]');
                if (mine) mine.srcObject = local;
            } catch {
                toast('Kamera lain tidak tersedia');
            }
        },
        finish(message) {
            this.cleanup();
            if (this.state !== 'idle') playEnd();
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
            clearInterval(this.timer);
            clearInterval(this.beatTimer);
            for (const pc of pcs.values()) pc.close();
            pcs.clear();
            streams.clear();
            local?.getTracks().forEach((t) => t.stop());
            local = null;
            this.peers = [];
        },
        reset() {
            Object.assign(this, { muted: false, cameraOff: false, facing: 'user', seconds: 0, note: '', peers: [] });
        },
    };
}

export function registerGroupCall(Alpine) {
    Alpine.data('gzGroupCall', groupCall);
}

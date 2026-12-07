let ctx = null;
let lastPlayed = 0;

function unlock() {
    if (ctx) {
        if (ctx.state === 'suspended') ctx.resume().catch(() => {});
        return;
    }
    const AudioContext = window.AudioContext || window.webkitAudioContext;
    if (!AudioContext) return;
    ctx = new AudioContext();
}

function tone(start, frequency, length, volume, type = 'sine', slideTo = null) {
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();
    osc.type = type;
    osc.frequency.setValueAtTime(frequency, start);
    if (slideTo) osc.frequency.exponentialRampToValueAtTime(slideTo, start + length);
    gain.gain.setValueAtTime(0.0001, start);
    gain.gain.exponentialRampToValueAtTime(volume, start + 0.012);
    gain.gain.exponentialRampToValueAtTime(0.0001, start + length);
    osc.connect(gain).connect(ctx.destination);
    osc.start(start);
    osc.stop(start + length + 0.02);
}

const sounds = {
    incoming(t) {
        tone(t, 880, 0.12, 0.16, 'sine', 1320);
        tone(t + 0.09, 1320, 0.16, 0.12);
    },
    elsewhere(t) {
        tone(t, 784, 0.16, 0.18, 'triangle');
        tone(t + 0.13, 1175, 0.26, 0.15, 'triangle');
    },
    sent(t) {
        tone(t, 520, 0.09, 0.08, 'sine', 900);
    },
};

export function playSound(name) {
    if (localStorage.getItem('gz-sound') === 'off') return;
    if (!ctx || ctx.state !== 'running' || document.visibilityState !== 'visible') return;
    const now = performance.now();
    if (now - lastPlayed < 250) return;
    lastPlayed = now;
    sounds[name]?.(ctx.currentTime + 0.01);
}

export function initSound() {
    ['pointerdown', 'keydown', 'touchstart'].forEach((type) => window.addEventListener(type, unlock, { capture: true, passive: true }));
    document.addEventListener('visibilitychange', () => {
        if (document.visibilityState === 'visible' && ctx?.state === 'suspended') ctx.resume().catch(() => {});
    });
}

let ringTimer = null;

export function startRing(kind = 'incoming') {
    stopRing();
    unlock();
    const play = () => {
        if (!ctx || ctx.state !== 'running') return;
        const t = ctx.currentTime + 0.01;
        if (kind === 'incoming') {
            [0, 0.18, 0.36].forEach((d, k) => tone(t + d, [659, 784, 988][k], 0.16, 0.2, 'triangle'));
            [0, 0.18, 0.36].forEach((d, k) => tone(t + 0.9 + d, [659, 784, 988][k], 0.16, 0.2, 'triangle'));
        } else {
            tone(t, 425, 1.0, 0.06);
        }
    };
    play();
    ringTimer = setInterval(play, kind === 'incoming' ? 2600 : 3000);
}

export function stopRing() {
    clearInterval(ringTimer);
    ringTimer = null;
}

export function playEnd() {
    if (!ctx || ctx.state !== 'running') return;
    const t = ctx.currentTime + 0.01;
    tone(t, 480, 0.18, 0.1);
    tone(t + 0.22, 360, 0.28, 0.1);
}

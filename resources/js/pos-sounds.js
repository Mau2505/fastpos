const STORAGE_KEY = 'fastpos_sound_enabled';

let audioCtx = null;
let lastPlayedType = null;
let lastPlayedAt = 0;

function isEnabled() {
    try {
        const stored = localStorage.getItem(STORAGE_KEY);
        return stored === null ? true : stored !== 'false';
    } catch {
        return true;
    }
}

function setEnabled(enabled) {
    const value = Boolean(enabled);
    try {
        localStorage.setItem(STORAGE_KEY, value ? 'true' : 'false');
    } catch {
        // Ignorar si localStorage no está disponible
    }

    window.dispatchEvent(new CustomEvent('pos-sound-state-changed', {
        detail: { enabled: value },
    }));

    return value;
}

function getUnlockedContext() {
    if (typeof window === 'undefined') {
        return null;
    }

    if (!audioCtx) {
        const Ctx = window.AudioContext || window.webkitAudioContext;
        if (!Ctx) {
            return null;
        }
        audioCtx = new Ctx();
    }

    if (audioCtx.state === 'suspended') {
        audioCtx.resume().catch(() => {});
    }

    return audioCtx;
}

function unlockOnGesture() {
    const ctx = getUnlockedContext();
    if (!ctx) {
        return;
    }

    try {
        // Reproducir 1 sample silencioso para desbloquear audio real en Safari macOS/iOS y Chrome Android
        const buffer = ctx.createBuffer(1, 1, 22050);
        const source = ctx.createBufferSource();
        source.buffer = buffer;
        source.connect(ctx.destination);
        source.start(0);
    } catch {
        // Ignorar si el navegador ya desbloqueó el contexto
    }

    const cleanupIfRunning = () => {
        if (ctx.state === 'running') {
            document.removeEventListener('pointerdown', unlockOnGesture);
            document.removeEventListener('touchstart', unlockOnGesture);
            document.removeEventListener('click', unlockOnGesture);
            document.removeEventListener('keydown', unlockOnGesture);
        }
    };

    if (ctx.state === 'suspended') {
        ctx.resume().then(cleanupIfRunning).catch(() => {});
    } else {
        cleanupIfRunning();
    }
}

function scheduleTone(ctx, { freq, endFreq = null, start, duration, type = 'sine', volume = 0.3 }) {
    const osc = ctx.createOscillator();
    const gain = ctx.createGain();

    osc.type = type;
    osc.frequency.setValueAtTime(freq, start);
    if (endFreq !== null) {
        osc.frequency.exponentialRampToValueAtTime(endFreq, start + duration);
    }

    gain.gain.setValueAtTime(0.001, start);
    gain.gain.exponentialRampToValueAtTime(volume, start + 0.015);
    gain.gain.exponentialRampToValueAtTime(0.001, start + duration);

    osc.connect(gain);
    gain.connect(ctx.destination);

    osc.start(start);
    osc.stop(start + duration + 0.02);
}

function playTone(ctx, soundType) {
    const now = ctx.currentTime;

    switch (soundType) {
        case 'newOrder':
            // Timbre enérgico de doble tono para cocina (~0.42s)
            scheduleTone(ctx, { freq: 880, start: now, duration: 0.16, type: 'triangle', volume: 0.32 });
            scheduleTone(ctx, { freq: 1174.66, start: now + 0.14, duration: 0.28, type: 'triangle', volume: 0.35 });
            break;

        case 'orderReady':
            // Campana clásica de servicio ascendente C6 -> E6 -> G6 (~0.62s)
            scheduleTone(ctx, { freq: 1046.5, start: now, duration: 0.22, type: 'sine', volume: 0.3 });
            scheduleTone(ctx, { freq: 1318.51, start: now + 0.14, duration: 0.24, type: 'sine', volume: 0.32 });
            scheduleTone(ctx, { freq: 1567.98, start: now + 0.28, duration: 0.34, type: 'sine', volume: 0.34 });
            break;

        case 'orderPaid':
            // Timbre corto y limpio tipo caja registradora / moneda (~0.27s)
            scheduleTone(ctx, { freq: 1046.5, start: now, duration: 0.1, type: 'sine', volume: 0.3 });
            scheduleTone(ctx, { freq: 1567.98, start: now + 0.08, duration: 0.19, type: 'sine', volume: 0.34 });
            break;

        case 'alert':
            // Doble tono grave/medio distintivo para cancelaciones y modificaciones (~0.35s)
            scheduleTone(ctx, { freq: 440, start: now, duration: 0.15, type: 'triangle', volume: 0.28 });
            scheduleTone(ctx, { freq: 349.23, start: now + 0.15, duration: 0.2, type: 'triangle', volume: 0.3 });
            break;

        case 'sent':
            // Pop suave y audible de confirmación (~0.12s)
            scheduleTone(ctx, { freq: 540, endFreq: 820, start: now, duration: 0.12, type: 'sine', volume: 0.26 });
            break;

        default:
            // Fallback por defecto para nombres desconocidos
            scheduleTone(ctx, { freq: 880, start: now, duration: 0.18, type: 'sine', volume: 0.28 });
            break;
    }
}

function play(soundType = 'newOrder', force = false) {
    if (!force && !isEnabled()) {
        return;
    }

    const type = soundType || 'newOrder';

    // Evitar doble reproducción cuando pos-toast y pos-sound llegan en el mismo ciclo
    const nowMs = Date.now();
    if (!force && lastPlayedType === type && (nowMs - lastPlayedAt) < 250) {
        return;
    }
    lastPlayedType = type;
    lastPlayedAt = nowMs;

    const ctx = getUnlockedContext();
    if (!ctx) {
        return;
    }

    if (ctx.state === 'suspended') {
        ctx.resume()
            .then(() => playTone(ctx, type))
            .catch(() => {});
        return;
    }

    playTone(ctx, type);
}

function toggle(previewType = 'orderPaid') {
    const next = setEnabled(!isEnabled());
    if (next) {
        play(previewType, true);
    }
    return next;
}

const PosSounds = {
    isEnabled,
    setEnabled,
    toggle,
    play,
    unlock: unlockOnGesture,
    getUnlockedContext,
};

if (typeof window !== 'undefined' && !window.__fastposSoundsInitialized) {
    window.__fastposSoundsInitialized = true;

    document.addEventListener('pointerdown', unlockOnGesture, { passive: true });
    document.addEventListener('touchstart', unlockOnGesture, { passive: true });
    document.addEventListener('click', unlockOnGesture, { passive: true });
    document.addEventListener('keydown', unlockOnGesture, { passive: true });

    window.addEventListener('pos-sound', (event) => {
        const type = event.detail?.type ?? event.detail?.[0]?.type ?? 'newOrder';
        play(type);
    });
}

export default PosSounds;

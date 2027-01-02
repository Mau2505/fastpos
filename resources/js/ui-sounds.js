import PosSounds from './pos-sounds';

let lastSuccessAt = 0;

function withUnlockedContext(callback) {
    if (!PosSounds.isEnabled()) {
        return;
    }

    const ctx = PosSounds.getUnlockedContext();
    if (!ctx) {
        return;
    }

    if (ctx.state === 'suspended') {
        ctx.resume()
            .then(() => callback(ctx))
            .catch(() => {});
        return;
    }

    callback(ctx);
}

/**
 * Sonido muy corto y sutil tipo tecla mecánica / terminal POS (~35ms).
 */
export function playKeyTick() {
    withUnlockedContext((ctx) => {
        const now = ctx.currentTime;
        const osc = ctx.createOscillator();
        const gain = ctx.createGain();

        osc.type = 'triangle';
        osc.frequency.setValueAtTime(1180, now);
        osc.frequency.exponentialRampToValueAtTime(640, now + 0.032);

        gain.gain.setValueAtTime(0.001, now);
        gain.gain.exponentialRampToValueAtTime(0.11, now + 0.005);
        gain.gain.exponentialRampToValueAtTime(0.001, now + 0.035);

        osc.connect(gain);
        gain.connect(ctx.destination);

        osc.start(now);
        osc.stop(now + 0.04);
    });
}

/**
 * Acorde ascendente agradable (2 notas tipo chime de confirmación, ~350ms).
 */
export function playLoginSuccess() {
    const nowMs = Date.now();
    if ((nowMs - lastSuccessAt) < 1000) {
        return;
    }
    lastSuccessAt = nowMs;

    withUnlockedContext((ctx) => {
        const now = ctx.currentTime;

        const playNote = (freq, start, duration, volume) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();

            osc.type = 'sine';
            osc.frequency.setValueAtTime(freq, start);

            gain.gain.setValueAtTime(0.001, start);
            gain.gain.exponentialRampToValueAtTime(volume, start + 0.018);
            gain.gain.exponentialRampToValueAtTime(0.001, start + duration);

            osc.connect(gain);
            gain.connect(ctx.destination);

            osc.start(start);
            osc.stop(start + duration + 0.02);
        };

        // C6 -> G6 chime limpio y profesional
        playNote(1046.5, now, 0.16, 0.24);
        playNote(1567.98, now + 0.11, 0.26, 0.26);
    });
}

/**
 * Doble tono grave corto (~250ms) para credenciales o PIN incorrectos.
 */
export function playLoginError() {
    withUnlockedContext((ctx) => {
        const now = ctx.currentTime;

        const playBuzz = (freq, start, duration, volume) => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();

            osc.type = 'triangle';
            osc.frequency.setValueAtTime(freq, start);

            gain.gain.setValueAtTime(0.001, start);
            gain.gain.exponentialRampToValueAtTime(volume, start + 0.012);
            gain.gain.exponentialRampToValueAtTime(0.001, start + duration);

            osc.connect(gain);
            gain.connect(ctx.destination);

            osc.start(start);
            osc.stop(start + duration + 0.02);
        };

        playBuzz(250, now, 0.11, 0.25);
        playBuzz(185, now + 0.12, 0.14, 0.27);
    });
}

/**
 * Campana / timbre claro y distintivo de cocina para nuevos pedidos en el KDS (~520ms).
 */
let lastBellAt = 0;
export function playKitchenBell() {
    const nowMs = Date.now();
    if ((nowMs - lastBellAt) < 400) {
        return;
    }
    lastBellAt = nowMs;

    withUnlockedContext((ctx) => {
        const now = ctx.currentTime;

        const ring = (freq, start, duration, volume, type = 'sine') => {
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();

            osc.type = type;
            osc.frequency.setValueAtTime(freq, start);

            gain.gain.setValueAtTime(0.001, start);
            gain.gain.exponentialRampToValueAtTime(volume, start + 0.012);
            gain.gain.exponentialRampToValueAtTime(0.001, start + duration);

            osc.connect(gain);
            gain.connect(ctx.destination);

            osc.start(start);
            osc.stop(start + duration + 0.03);
        };

        // Campana brillante de servicio de cocina (doble golpe armónico A5 -> D6 -> G6)
        ring(880, now, 0.22, 0.32, 'triangle');
        ring(1760, now, 0.16, 0.14, 'sine');
        ring(1174.66, now + 0.15, 0.26, 0.34, 'triangle');
        ring(1567.98, now + 0.26, 0.28, 0.32, 'sine');
    });
}

const UiSounds = {
    playKeyTick,
    playLoginSuccess,
    playLoginError,
    playKitchenBell,
};

export default UiSounds;

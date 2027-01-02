import './bootstrap';
import PosSounds from './pos-sounds';
import UiSounds from './ui-sounds';

if (typeof window !== 'undefined') {
    window.PosSounds = PosSounds;
    window.UiSounds = UiSounds;

    /**
     * Formatea segundos transcurridos entre startedAtMs y nowMs como MM:SS (o H:MM:SS si supera 1 hora).
     */
    window.formatElapsedFrom = (startedAtMs, nowMs) => {
        const totalSeconds = Math.max(0, Math.floor((nowMs - startedAtMs) / 1000));
        const hours = Math.floor(totalSeconds / 3600);
        const minutes = Math.floor((totalSeconds % 3600) / 60);
        const seconds = totalSeconds % 60;

        if (hours > 0) {
            return `${hours}:${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
        }

        return `${minutes}:${String(seconds).padStart(2, '0')}`;
    };

    /**
     * Único reloj global reactivo en Alpine.js (100% inmune a wire:poll de Livewire).
     */
    const initFastposClockStore = () => {
        if (!window.Alpine) {
            return;
        }

        if (!window.Alpine.store('clock')) {
            window.Alpine.store('clock', { now: Date.now() });
        }

        if (!window.__fastposClockInterval) {
            window.__fastposClockInterval = setInterval(() => {
                const store = window.Alpine?.store('clock');
                if (store) {
                    store.now = Date.now();
                }
            }, 1000);
        }
    };

    if (window.Alpine) {
        initFastposClockStore();
    }

    if (!window.__fastposClockListenerBound) {
        window.__fastposClockListenerBound = true;
        document.addEventListener('alpine:init', initFastposClockStore);
    }
}

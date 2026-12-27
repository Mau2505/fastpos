<div wire:poll.6s.visible="checkNotifications"
     x-data="{
        toasts: [],
        nextKey: 1,
        pushToast(payload) {
            const data = Array.isArray(payload) ? (payload[0] ?? {}) : (payload ?? {});
            const id = this.nextKey++;
            const type = data.type ?? 'order_sent';

            const toast = {
                id,
                type,
                title: data.title ?? 'Notificación',
                message: data.message ?? '',
                time: data.time ?? '',
                sound: data.sound || 'newOrder',
            };

            this.toasts.push(toast);
            if (this.toasts.length > 4) {
                this.toasts = this.toasts.slice(-4);
            }

            window.PosSounds?.play(toast.sound);

            setTimeout(() => this.dismiss(id), 7000);
        },
        dismiss(id) {
            this.toasts = this.toasts.filter((t) => t.id !== id);
        },
        borderClass(type) {
            if (type === 'order_ready') return 'border-l-emerald-500 border-emerald-500/30';
            if (type === 'order_paid') return 'border-l-sky-500 border-sky-500/30';
            if (type === 'order_cancelled') return 'border-l-rose-500 border-rose-500/30';
            if (type === 'order_modified') return 'border-l-amber-500 border-amber-500/30';
            return 'border-l-orange-500 border-orange-500/30';
        },
        badgeClass(type) {
            if (type === 'order_ready') return 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400';
            if (type === 'order_paid') return 'bg-sky-500/15 text-sky-600 dark:text-sky-400';
            if (type === 'order_cancelled') return 'bg-rose-500/15 text-rose-600 dark:text-rose-400';
            if (type === 'order_modified') return 'bg-amber-500/15 text-amber-600 dark:text-amber-400';
            return 'bg-orange-500/15 text-orange-600 dark:text-orange-400';
        },
        iconFor(type) {
            if (type === 'order_ready') return '🍽️';
            if (type === 'order_paid') return '💵';
            if (type === 'order_cancelled') return '⚠️';
            if (type === 'order_modified') return '✏️';
            return '🔥';
        }
     }"
     @pos-toast.window="pushToast($event.detail)"
     class="fixed top-20 right-4 z-50 flex flex-col gap-2.5 w-80 sm:w-96 pointer-events-none">

    <template x-for="toast in toasts" :key="toast.id">
        <div x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-x-6 scale-95"
             x-transition:enter-end="opacity-100 translate-x-0 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-x-0 scale-100"
             x-transition:leave-end="opacity-0 translate-x-6 scale-95"
             :class="borderClass(toast.type)"
             class="pointer-events-auto rounded-2xl border border-l-4 shadow-2xl backdrop-blur-md bg-white/95 dark:bg-[#181B20]/95 p-3.5 flex items-start gap-3">

            <span :class="badgeClass(toast.type)"
                  class="w-9 h-9 rounded-xl flex items-center justify-center text-lg shrink-0"
                  x-text="iconFor(toast.type)"></span>

            <div class="min-w-0 flex-1 space-y-0.5">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-extrabold uppercase tracking-wider text-stone-900 dark:text-white truncate"
                          x-text="toast.title"></span>
                    <span class="text-[10px] font-mono font-semibold text-stone-400 shrink-0"
                          x-text="toast.time"></span>
                </div>
                <p class="text-xs sm:text-sm font-medium text-stone-700 dark:text-stone-200 leading-snug break-words"
                   x-text="toast.message"></p>
            </div>

            <button type="button"
                    @click="dismiss(toast.id)"
                    aria-label="Cerrar notificación"
                    class="w-6 h-6 rounded-lg text-stone-400 hover:text-stone-700 dark:hover:text-white hover:bg-stone-100 dark:hover:bg-white/10 flex items-center justify-center text-xs font-bold shrink-0 transition cursor-pointer">
                &#10005;
            </button>
        </div>
    </template>
</div>

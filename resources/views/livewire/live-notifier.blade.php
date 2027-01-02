<div wire:poll.visible.6s="checkNotifications"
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
            if (type === 'order_ready' || type === 'order_paid') return 'border-l-emerald-600 dark:border-l-emerald-500 border-[#E7E2DC] dark:border-[#292522]';
            if (type === 'order_cancelled') return 'border-l-rose-600 dark:border-l-rose-500 border-[#E7E2DC] dark:border-[#292522]';
            if (type === 'order_modified') return 'border-l-sky-600 dark:border-l-sky-400 border-[#E7E2DC] dark:border-[#292522]';
            return 'border-l-[#B45309] dark:border-l-[#D97706] border-[#E7E2DC] dark:border-[#292522]';
        },
        iconBoxClass(type) {
            if (type === 'order_ready' || type === 'order_paid') return 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/25';
            if (type === 'order_cancelled') return 'bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/25';
            if (type === 'order_modified') return 'bg-sky-500/15 text-sky-600 dark:text-sky-400 border border-sky-500/25';
            return 'bg-[#B45309]/12 dark:bg-[#D97706]/15 text-[#B45309] dark:text-amber-400 border border-[#B45309]/25 dark:border-[#D97706]/30';
        },
        progressClass(type) {
            if (type === 'order_ready' || type === 'order_paid') return 'bg-gradient-to-r from-emerald-600 to-teal-500';
            if (type === 'order_cancelled') return 'bg-gradient-to-r from-rose-600 to-red-500';
            if (type === 'order_modified') return 'bg-gradient-to-r from-sky-600 to-cyan-500';
            return 'bg-gradient-to-r from-[#B45309] to-[#D97706]';
        },
        categoryBadgeClass(type) {
            if (type === 'order_ready' || type === 'order_paid') return 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/25';
            if (type === 'order_cancelled') return 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/25';
            if (type === 'order_modified') return 'bg-sky-500/15 text-sky-700 dark:text-sky-300 border-sky-500/25';
            return 'bg-[#B45309]/12 dark:bg-[#D97706]/15 text-[#B45309] dark:text-amber-400 border-[#B45309]/25 dark:border-[#D97706]/30';
        },
        categoryLabel(toast) {
            const text = `${toast.title} ${toast.message}`.toLowerCase();
            if (text.includes('para llevar')) return 'Para Llevar';
            if (toast.type === 'order_paid') return 'Caja';
            if (toast.type === 'order_sent' || toast.type === 'order_preparing' || toast.type === 'order_ready') return 'Cocina';
            if (toast.type === 'order_modified' && text.includes('directo')) return 'Directo';
            if (toast.type === 'order_cancelled') return 'Alerta';
            return 'Sistema';
        },
        iconFor(type) {
            if (type === 'order_ready') return '🍽️';
            if (type === 'order_preparing') return '👨‍🍳';
            if (type === 'order_paid') return '💵';
            if (type === 'order_cancelled') return '⚠️';
            if (type === 'order_modified') return '🥤';
            return '🔥';
        }
     }"
     @pos-toast.window="pushToast($event.detail)"
     class="fixed top-20 left-1/2 -translate-x-1/2 sm:left-auto sm:translate-x-0 sm:right-4 z-50 flex flex-col gap-3 w-[92vw] sm:w-[420px] max-w-md pointer-events-none">

    <template x-for="toast in toasts" :key="toast.id">
        <div x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-3 sm:translate-y-0 sm:translate-x-6 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 sm:translate-x-6 scale-95"
             :class="borderClass(toast.type)"
             class="pointer-events-auto relative overflow-hidden rounded-2xl border border-l-4 shadow-2xl bg-white/95 dark:bg-[#181614]/95 backdrop-blur-md text-stone-900 dark:text-stone-100">

            <div class="p-4 sm:p-5 flex items-start gap-3.5">
                <span :class="iconBoxClass(toast.type)"
                      class="w-11 h-11 rounded-xl flex items-center justify-center text-xl shrink-0 shadow-xs"
                      x-text="iconFor(toast.type)"></span>

                <div class="min-w-0 flex-1 space-y-1">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="text-base sm:text-lg font-bold tracking-tight text-stone-900 dark:text-white leading-snug"
                            x-text="toast.title"></h3>

                        <button type="button"
                                @click="dismiss(toast.id)"
                                aria-label="Cerrar notificación"
                                class="w-8 h-8 -mt-1 -mr-1.5 rounded-xl text-stone-400 hover:text-stone-800 dark:hover:text-white hover:bg-stone-100 dark:hover:bg-white/10 active:scale-95 flex items-center justify-center text-sm font-bold shrink-0 transition cursor-pointer">
                            &#10005;
                        </button>
                    </div>

                    <p class="text-sm text-stone-700 dark:text-stone-200 leading-relaxed break-words"
                       x-text="toast.message"></p>

                    <div class="pt-1.5 flex items-center justify-between gap-2">
                        <span :class="categoryBadgeClass(toast.type)"
                              class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase tracking-wider"
                              x-text="categoryLabel(toast)"></span>
                        <span class="text-[11px] font-mono font-semibold text-stone-500 dark:text-stone-400 tabular-nums"
                              x-text="toast.time"></span>
                    </div>
                </div>
            </div>

            {{-- Barra animada de tiempo restante (7s) --}}
            <div class="h-1 w-full bg-stone-200/70 dark:bg-stone-800/80 overflow-hidden">
                <div :class="progressClass(toast.type)" class="h-full w-full animate-toast-progress-7s"></div>
            </div>
        </div>
    </template>
</div>

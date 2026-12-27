@php
    $kdsBusiness = \App\Models\BusinessSetting::current();
    $kdsLogoUrl = $kdsBusiness->logoUrl();
@endphp
<div wire:poll.4s
     class="space-y-6"
     x-data="{
        soundOn: localStorage.getItem('kds_sound') === 'on',
        audioCtx: null,
        ensureCtx() {
            if (!this.audioCtx) {
                const Ctx = window.AudioContext || window.webkitAudioContext;
                if (Ctx) this.audioCtx = new Ctx();
            }
            if (this.audioCtx && this.audioCtx.state === 'suspended') {
                this.audioCtx.resume();
            }
        },
        playChime(force = false) {
            if (!this.soundOn && !force) return;
            this.ensureCtx();
            if (!this.audioCtx) return;
            const now = this.audioCtx.currentTime;
            const playTone = (freq, start, duration) => {
                const osc = this.audioCtx.createOscillator();
                const gain = this.audioCtx.createGain();
                osc.type = 'triangle';
                osc.frequency.setValueAtTime(freq, start);
                gain.gain.setValueAtTime(0.001, start);
                gain.gain.exponentialRampToValueAtTime(0.22, start + 0.02);
                gain.gain.exponentialRampToValueAtTime(0.001, start + duration);
                osc.connect(gain);
                gain.connect(this.audioCtx.destination);
                osc.start(start);
                osc.stop(start + duration);
            };
            playTone(880, now, 0.16);
            playTone(1174.66, now + 0.14, 0.24);
        },
        toggleSound() {
            this.soundOn = !this.soundOn;
            localStorage.setItem('kds_sound', this.soundOn ? 'on' : 'off');
            if (this.soundOn) {
                this.playChime(true);
            }
        }
     }"
     @kds-new-order.window="playChime()">

    {{-- ENCABEZADO HERO DEL KDS (Identidad unificada con Carta Digital y Salón) --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#121417] via-[#1A1D24] to-[#121417] text-white border border-stone-800/90 shadow-xl p-5 sm:p-7">
        <div class="pointer-events-none absolute -top-24 -right-24 w-64 h-64 rounded-full bg-orange-600/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 w-56 h-56 rounded-full bg-amber-500/10 blur-3xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
            <div class="flex items-start sm:items-center gap-4">
                @if ($kdsLogoUrl)
                    <img src="{{ $kdsLogoUrl }}" alt="{{ $kdsBusiness->business_name }}"
                         class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl object-cover ring-2 ring-white/10 shadow-lg shrink-0 bg-white/5">
                @else
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-orange-500 to-amber-600 text-white font-extrabold text-xl flex items-center justify-center shadow-lg shadow-orange-600/30 shrink-0">
                        {{ mb_strtoupper(mb_substr($kdsBusiness->business_name, 0, 2)) }}
                    </div>
                @endif

                <div class="space-y-1.5">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-500/15 border border-orange-500/30 text-orange-300 text-[11px] font-bold uppercase tracking-wider">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-400"></span>
                        Cocina en Vivo &middot; KDS
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
                        Pantalla de Cocina
                    </h1>
                    <p class="text-xs sm:text-sm text-stone-400 max-w-md">
                        Comandas en tiempo real, tiempos de espera y despacho al instante.
                    </p>
                </div>
            </div>

            {{-- Controles alineados a la derecha --}}
            <div class="flex flex-col sm:flex-row lg:flex-col items-stretch sm:items-center lg:items-end gap-2.5 shrink-0">
                <div class="flex flex-wrap items-center justify-start sm:justify-end gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/5 border border-white/10 text-orange-300 text-xs font-mono font-bold tabular-nums">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-400 animate-pulse"></span>
                        {{ $activeOrders->count() }} activa(s)
                    </span>

                    {{-- Toggle Alerta Sonora Web Audio API --}}
                    <button type="button"
                            @click="toggleSound()"
                            :class="soundOn ? 'bg-emerald-600 text-white border-emerald-500 shadow-md shadow-emerald-600/20' : 'bg-white/10 text-stone-200 border-white/15 hover:bg-white/15'"
                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full border text-xs font-bold active:scale-95 transition cursor-pointer">
                        <span>&#128276;</span>
                        <span x-text="soundOn ? 'Sonido: ON' : 'Sonido: OFF'">Sonido: OFF</span>
                    </button>
                </div>

                {{-- Tabs Activas / Completadas --}}
                <div class="inline-flex rounded-full bg-white/5 p-1 border border-white/10">
                    <button type="button" wire:click="setViewMode('active')"
                            class="px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer {{ $viewMode === 'active' ? 'bg-gradient-to-r from-orange-600 to-amber-600 text-white shadow-sm' : 'text-stone-300 hover:text-white' }}">
                        En Preparación ({{ $activeOrders->count() }})
                    </button>
                    <button type="button" wire:click="setViewMode('completed')"
                            class="px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer {{ $viewMode === 'completed' ? 'bg-white/15 text-white shadow-sm' : 'text-stone-300 hover:text-white' }}">
                        Completados recientes ({{ $completedOrders->count() }})
                    </button>
                </div>
            </div>
        </div>
    </section>

    @if ($feedbackMessage)
        <div class="px-4 py-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 text-sm font-semibold flex items-center justify-between">
            <span>&#10003; {{ $feedbackMessage }}</span>
            <button wire:click="$set('feedbackMessage', null)" class="font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    @if ($viewMode === 'active')
        {{-- COLA ACTIVA EN COCINA --}}
        @if ($activeOrders->isEmpty())
            <div class="bg-white dark:bg-[#181B20] rounded-3xl border border-stone-200/80 dark:border-stone-800 shadow-sm p-14 text-center space-y-2">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-600 dark:text-emerald-400 text-2xl flex items-center justify-center font-bold">
                    &#10003;
                </div>
                <h2 class="text-xl font-extrabold text-stone-900 dark:text-stone-100">Cocina al día</h2>
                <p class="text-sm text-stone-500 dark:text-stone-400">No hay comandas pendientes. Los nuevos pedidos aparecerán automáticamente aquí.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5 items-start">
                @foreach ($activeOrders as $card)
                    @php
                        /** @var \App\Models\Order $order */
                        $order = $card['order'];
                        $minutes = $card['minutes'];
                        $urgency = $card['urgency'];

                        $borderClass = match ($urgency) {
                            'critical' => 'border-rose-600 dark:border-rose-500 ring-2 ring-rose-500/20',
                            'warning' => 'border-amber-500 dark:border-amber-500',
                            default => 'border-emerald-500 dark:border-emerald-600',
                        };

                        $headerClass = match ($urgency) {
                            'critical' => 'bg-rose-600 text-white',
                            'warning' => 'bg-amber-500 text-stone-950',
                            default => 'bg-emerald-600 text-white',
                        };
                    @endphp
                    <div wire:key="kds-order-{{ $order->id }}"
                         class="bg-white dark:bg-[#181B20] rounded-2xl border-2 {{ $borderClass }} shadow-md overflow-hidden flex flex-col">
                        {{-- Encabezado Semáforo --}}
                        <div class="px-5 py-3.5 {{ $headerClass }} flex items-center justify-between gap-3">
                            <div>
                                <div class="text-xl font-extrabold tracking-tight leading-tight flex items-center gap-2">
                                    <span>{{ $order->table_name }}</span>
                                    @if ($order->status === 'paid')
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-black/20">Pagada</span>
                                    @endif
                                </div>
                                <div class="text-xs font-mono font-bold opacity-90">
                                    Orden #{{ $order->id }} &middot; {{ $card['oldest_sent_at']->format('h:i A') }}
                                </div>
                            </div>

                            <div class="text-right shrink-0">
                                <div class="text-2xl font-mono font-extrabold tabular-nums leading-none">
                                    {{ $minutes }}m
                                </div>
                                <div class="text-[10px] font-bold uppercase opacity-90 mt-0.5">
                                    {{ $urgency === 'critical' ? 'Urgente' : ($urgency === 'warning' ? 'Atención' : 'En tiempo') }}
                                </div>
                            </div>
                        </div>

                        {{-- Lista de Platillos Pendientes --}}
                        <div class="divide-y divide-stone-200 dark:divide-stone-800 px-4 py-2 flex-1">
                            @foreach ($order->items as $item)
                                @php $isPreparing = $item->kitchen_status === 'preparing'; @endphp
                                <div wire:key="kds-item-{{ $item->id }}"
                                     class="py-3.5 flex items-start justify-between gap-2">
                                    <button type="button"
                                            wire:click="toggleItemStatus({{ $item->id }})"
                                            class="flex-1 text-left cursor-pointer group">
                                        <div class="flex items-baseline gap-2.5 flex-wrap">
                                            <span class="text-2xl font-mono font-extrabold tabular-nums text-orange-600 dark:text-orange-400 leading-none">
                                                {{ $item->quantity }}x
                                            </span>
                                            <span class="text-lg font-extrabold text-stone-900 dark:text-stone-100 leading-snug group-hover:text-orange-600 dark:group-hover:text-orange-400 transition">
                                                {{ $item->product?->name }}
                                            </span>
                                            @if ($isPreparing)
                                                <span class="px-2 py-0.5 rounded-full text-[11px] font-extrabold uppercase bg-amber-100 dark:bg-amber-950/80 text-amber-900 dark:text-amber-300 border border-amber-300 dark:border-amber-700">
                                                    Preparando...
                                                </span>
                                            @endif
                                        </div>

                                        {{-- Modificaciones en tamaño grande y alto contraste --}}
                                        @if ($item->modifiers->isNotEmpty())
                                            <div class="flex flex-wrap gap-1.5 mt-2">
                                                @foreach ($item->modifiers as $mod)
                                                    @if ($mod->type === 'remove')
                                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-sm font-extrabold uppercase tracking-wide bg-rose-600 text-white shadow-xs">
                                                            SIN {{ $mod->originalIngredient?->name }}
                                                        </span>
                                                    @elseif ($mod->type === 'swap')
                                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-sm font-extrabold uppercase tracking-wide bg-amber-500 text-stone-950 shadow-xs">
                                                            CAMBIO {{ $mod->originalIngredient?->name }} &rarr; {{ $mod->replacementIngredient?->name }}
                                                        </span>
                                                    @elseif ($mod->type === 'extra')
                                                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-sm font-extrabold uppercase tracking-wide bg-emerald-600 text-white shadow-xs">
                                                            + EXTRA {{ $mod->replacementIngredient?->name }}
                                                        </span>
                                                    @endif
                                                @endforeach
                                            </div>
                                        @endif

                                        {{-- Notas de cocina destacadas --}}
                                        @if ($item->notes)
                                            <div class="mt-2 px-3 py-1.5 rounded-lg bg-amber-100 dark:bg-amber-950/70 border-l-4 border-amber-500 text-amber-950 dark:text-amber-200 text-sm font-bold">
                                                NOTA: {{ $item->notes }}
                                            </div>
                                        @endif
                                    </button>

                                    <button type="button"
                                            wire:click="markItemReady({{ $item->id }})"
                                            title="Marcar solo este platillo como listo"
                                            class="shrink-0 w-9 h-9 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-emerald-600 text-stone-500 dark:text-stone-300 hover:text-white font-bold text-base active:scale-95 transition cursor-pointer flex items-center justify-center">
                                        &#10003;
                                    </button>
                                </div>
                            @endforeach
                        </div>

                        {{-- Botón Inferior Grande: Marcar Comanda Lista --}}
                        <div class="p-4 bg-[#FAF9F6] dark:bg-[#121418] border-t border-stone-200 dark:border-stone-800">
                            <button type="button"
                                    wire:click="markOrderReady({{ $order->id }})"
                                    class="w-full py-3.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-extrabold text-base shadow-sm transition cursor-pointer">
                                Marcar Comanda Lista &#10003;
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @else
        {{-- COMPLETADOS RECIENTES (Últimas 10 con botón Deshacer) --}}
        @if ($completedOrders->isEmpty())
            <div class="bg-white dark:bg-[#181B20] rounded-2xl border border-stone-200/80 dark:border-stone-800 p-12 text-center text-stone-400">
                Aún no hay comandas marcadas como listas.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach ($completedOrders as $cOrder)
                    @php
                        $readyAt = $cOrder->items->max('kitchen_ready_at');
                    @endphp
                    <div wire:key="kds-done-{{ $cOrder->id }}"
                         class="bg-white dark:bg-[#181B20] rounded-2xl border border-stone-200/80 dark:border-stone-800 shadow-sm overflow-hidden flex flex-col justify-between">
                        <div>
                            <div class="px-5 py-3 bg-[#121417] text-white flex items-center justify-between">
                                <div>
                                    <div class="font-bold text-base">{{ $cOrder->table_name }}</div>
                                    <div class="text-[11px] font-mono text-stone-400">Orden #{{ $cOrder->id }}</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-mono font-bold">
                                    Lista {{ $readyAt ? $readyAt->format('h:i A') : '' }}
                                </span>
                            </div>

                            <div class="p-4 space-y-2">
                                @foreach ($cOrder->items as $rItem)
                                    <div class="text-sm text-stone-600 dark:text-stone-300 flex items-baseline gap-2">
                                        <span class="font-mono font-bold text-stone-400">{{ $rItem->quantity }}x</span>
                                        <span class="line-through font-semibold">{{ $rItem->product?->name }}</span>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="px-4 py-3 bg-[#FAF9F6] dark:bg-[#121418] border-t border-stone-200 dark:border-stone-800">
                            <button type="button"
                                    wire:click="undoOrderReady({{ $cOrder->id }})"
                                    class="w-full py-2.5 px-4 rounded-xl bg-stone-200 dark:bg-stone-800 hover:bg-orange-600 text-stone-800 dark:text-stone-200 hover:text-white font-semibold text-xs sm:text-sm active:scale-95 transition cursor-pointer">
                                &#8634; Deshacer / Volver a cocina
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>

@php
    $kdsBusiness = \App\Models\BusinessSetting::current();
    $kdsLogoUrl = $kdsBusiness->logoUrl();
@endphp
<div wire:poll.visible.5s
     class="space-y-5"
     x-data="{
        soundOn: (typeof window.PosSounds !== 'undefined') ? window.PosSounds.isEnabled() : (localStorage.getItem('fastpos_sound_enabled') !== 'false'),
        toggleSound() {
            this.soundOn = window.PosSounds ? window.PosSounds.toggle('newOrder') : !this.soundOn;
            if (this.soundOn) {
                window.UiSounds?.playKitchenBell();
            }
        }
     }"
     @kitchen-new-order.window="window.UiSounds?.playKitchenBell()"
     @pos-sound-state-changed.window="soundOn = $event.detail.enabled">

    @if ($isKitchenUser)
        {{-- FRANJA COMPACTA EN MODO TABLET KDS (100% enfoque en comandas) --}}
        <div class="flex flex-wrap items-center justify-between gap-3 bg-white dark:bg-[#181614] rounded-2xl border border-[#E7E2DC] dark:border-[#292522] px-4 py-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#B45309]/12 dark:bg-[#D97706]/15 border border-[#B45309]/25 dark:border-[#D97706]/30 text-[#B45309] dark:text-amber-400 text-xs sm:text-sm font-mono font-bold tabular-nums">
                    <span class="w-2 h-2 rounded-full bg-[#B45309] dark:bg-amber-400 animate-pulse"></span>
                    {{ $activeOrders->count() }} comanda(s) activa(s)
                </span>
            </div>

            <div class="inline-flex rounded-xl bg-[#F7F5F2] dark:bg-[#121110] p-1 border border-[#E7E2DC] dark:border-[#292522]">
                <button type="button" wire:click="setViewMode('active')"
                        class="px-4 py-2 rounded-lg text-xs sm:text-sm font-bold transition cursor-pointer {{ $viewMode === 'active' ? 'bg-gradient-to-r from-[#B45309] to-[#D97706] text-white shadow-sm' : 'text-stone-600 dark:text-stone-300 hover:text-stone-900 dark:hover:text-white' }}">
                    En Preparación ({{ $activeOrders->count() }})
                </button>
                <button type="button" wire:click="setViewMode('completed')"
                        class="px-4 py-2 rounded-lg text-xs sm:text-sm font-bold transition cursor-pointer {{ $viewMode === 'completed' ? 'bg-[#181614] dark:bg-white/15 text-white shadow-sm' : 'text-stone-600 dark:text-stone-300 hover:text-stone-900 dark:hover:text-white' }}">
                    Completados ({{ $completedOrdersCount }})
                </button>
            </div>
        </div>
    @else
        {{-- ENCABEZADO HERO DEL KDS (Vista para Admin) --}}
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#181614] via-[#211D19] to-[#121110] text-white border border-stone-800/90 shadow-xl p-5 sm:p-7">
            <div class="pointer-events-none absolute -top-24 -right-24 w-64 h-64 rounded-full bg-[#B45309]/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-16 w-56 h-56 rounded-full bg-amber-500/10 blur-3xl"></div>

            <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
                <div class="flex items-start sm:items-center gap-4">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-full overflow-hidden ring-2 ring-amber-600/35 shadow-lg shrink-0 bg-[#181614]">
                        <img src="{{ $kdsLogoUrl }}" alt="{{ $kdsBusiness->business_name }}"
                             class="w-full h-full object-cover scale-[1.06] block">
                    </div>

                    <div class="space-y-1.5">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-[#B45309]/12 dark:bg-[#D97706]/15 border border-amber-600/30 text-amber-300 text-[11px] font-bold uppercase tracking-wider">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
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
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/5 border border-white/10 text-amber-300 text-xs font-mono font-bold tabular-nums">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400 animate-pulse"></span>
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
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer {{ $viewMode === 'active' ? 'bg-gradient-to-r from-[#B45309] to-[#D97706] text-white shadow-sm' : 'text-stone-300 hover:text-white' }}">
                            En Preparación ({{ $activeOrders->count() }})
                        </button>
                        <button type="button" wire:click="setViewMode('completed')"
                                class="px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer {{ $viewMode === 'completed' ? 'bg-white/15 text-white shadow-sm' : 'text-stone-300 hover:text-white' }}">
                            Completados recientes ({{ $completedOrdersCount }})
                        </button>
                    </div>
                </div>
            </div>
        </section>
    @endif

    @if ($feedbackMessage)
        <div class="px-4 py-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 text-sm font-semibold flex items-center justify-between">
            <span>&#10003; {{ $feedbackMessage }}</span>
            <button wire:click="$set('feedbackMessage', null)" class="font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    @if ($viewMode === 'active')
        {{-- COLA ACTIVA EN COCINA --}}
        @if ($activeOrders->isEmpty())
            <div class="bg-white dark:bg-[#181614] rounded-3xl border border-[#E7E2DC] dark:border-[#292522] shadow-sm p-14 text-center space-y-2">
                <div class="w-16 h-16 mx-auto rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-600 dark:text-emerald-400 text-3xl flex items-center justify-center font-bold">
                    &#10003;
                </div>
                <h2 class="text-2xl font-extrabold text-stone-900 dark:text-stone-100">Cocina al día</h2>
                <p class="text-sm sm:text-base text-stone-500 dark:text-stone-400">No hay comandas pendientes. Los nuevos pedidos aparecerán aquí con alerta sonora automática.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4 items-start">
                @foreach ($activeOrders as $card)
                    @php
                        /** @var \App\Models\Order $order */
                        $order = $card['order'];
                        $elapsedSeconds = (int) $card['elapsed_seconds'];
                        $minutes = (int) $card['minutes'];
                        $formattedTimer = sprintf('%d:%02d', $minutes, $elapsedSeconds % 60);
                        $urgency = $card['urgency'];
                        $isTakeawayOrder = $order->isTakeaway();
                        $hasQueued = $card['has_queued'];
                        $isNewFlash = $card['is_new'];
                        $totalItems = (int) $card['total_items'];
                        $readyItems = (int) $card['ready_items'];
                        $allPlated = (bool) $card['all_plated'];
                        $progressPct = $totalItems > 0 ? round(($readyItems / $totalItems) * 100) : 0;

                        $borderClass = match ($urgency) {
                            'critical' => 'border-rose-600 dark:border-rose-500 ring-2 ring-rose-500/25',
                            'warning' => 'border-amber-500 dark:border-amber-500 ring-2 ring-amber-500/20',
                            default => 'border-emerald-600 dark:border-emerald-500',
                        };

                        $headerClass = match ($urgency) {
                            'critical' => 'bg-rose-600 text-white',
                            'warning' => 'bg-amber-500 text-stone-950',
                            default => 'bg-emerald-600 text-white',
                        };
                    @endphp
                    <div wire:key="kds-order-{{ $order->id }}"
                         class="bg-white dark:bg-[#181614] rounded-2xl border-2 {{ $borderClass }} {{ $isNewFlash ? 'animate-kds-flash' : '' }} shadow-lg overflow-hidden flex flex-col">
                        {{-- Encabezado Semáforo de Alto Contraste --}}
                        <div class="px-5 py-4 {{ $headerClass }} flex items-center justify-between gap-3">
                            <div class="min-w-0 space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    @if ($isTakeawayOrder)
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-stone-950 text-amber-300 text-xs font-black uppercase tracking-wider shadow-xs">
                                            🛍️ PARA LLEVAR
                                        </span>
                                    @endif
                                    <span class="text-xl sm:text-2xl font-extrabold tracking-tight leading-tight truncate">
                                        {{ $order->table_name }}
                                    </span>
                                    @if ($order->status === 'paid')
                                        <span class="px-2 py-0.5 rounded-md text-[10px] font-black uppercase bg-black/20">Pagada</span>
                                    @endif
                                </div>
                                <div class="text-xs sm:text-sm font-mono font-bold opacity-90">
                                    Orden #{{ $order->id }} &middot; {{ $card['oldest_sent_at']->format('h:i A') }}
                                </div>
                            </div>

                            <div wire:key="timer-{{ $order->id }}"
                                 class="text-right shrink-0"
                                 data-server-elapsed="{{ $elapsedSeconds }}"
                                 x-data="{ startedAt: Date.now() - ({{ (int) $elapsedSeconds }} * 1000) }">
                                <div class="text-3xl font-mono font-extrabold tabular-nums leading-none">
                                    <span x-text="window.formatElapsedFrom(startedAt, $store.clock.now)">{{ $formattedTimer }}</span>
                                </div>
                                <div class="text-[10px] font-extrabold uppercase opacity-90 mt-0.5">
                                    {{ $urgency === 'critical' ? '+15 min' : ($urgency === 'warning' ? '+10 min' : 'En tiempo') }}
                                </div>
                            </div>
                        </div>

                        {{-- Barra de Progreso Interno (X de Y listos) --}}
                        <div class="px-4 py-2 bg-[#F7F5F2] dark:bg-[#121110] border-b border-[#E7E2DC] dark:border-[#292522] flex items-center justify-between gap-3">
                            <span class="text-xs font-mono font-bold text-stone-700 dark:text-stone-300 tabular-nums">
                                {{ $readyItems }} de {{ $totalItems }} listos
                            </span>
                            <div class="flex-1 h-2 rounded-full bg-stone-200 dark:bg-[#292522] overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#B45309] via-[#D97706] to-emerald-500 transition-all duration-300"
                                     style="width: {{ $progressPct }}%"></div>
                            </div>
                        </div>

                        {{-- Lista de Platillos (Tipografía grande + check interno sin falsas alertas) --}}
                        <div class="divide-y divide-[#E7E2DC] dark:divide-[#292522] px-4 py-2 flex-1">
                            @foreach ($order->items as $item)
                                @php
                                    $isPreparing = $item->kitchen_status === 'preparing';
                                    $isItemReady = in_array($item->kitchen_status, ['plated', 'ready'], true);
                                @endphp
                                <div wire:key="kds-item-{{ $item->id }}"
                                     class="py-3.5 flex items-start justify-between gap-2.5 {{ $isItemReady ? 'opacity-65' : '' }}">
                                    <button type="button"
                                            wire:click="toggleItemStatus({{ $item->id }})"
                                            class="flex-1 text-left cursor-pointer group">
                                        <div class="flex items-baseline gap-2.5 flex-wrap">
                                            <span class="text-2xl sm:text-3xl font-mono font-extrabold tabular-nums {{ $isItemReady ? 'text-emerald-600 dark:text-emerald-400' : 'text-[#B45309] dark:text-amber-400' }} leading-none">
                                                {{ $item->quantity }}x
                                            </span>
                                            <span class="text-lg sm:text-xl font-extrabold {{ $isItemReady ? 'line-through text-stone-500 dark:text-stone-400' : 'text-stone-900 dark:text-stone-100 group-hover:text-[#B45309] dark:group-hover:text-amber-400' }} leading-snug transition">
                                                {{ $item->product?->name }}
                                            </span>
                                            @if ($isItemReady)
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase bg-emerald-100 dark:bg-emerald-950/80 text-emerald-800 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                                                    &#10003; Emplatado
                                                </span>
                                            @elseif ($isPreparing)
                                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-extrabold uppercase bg-amber-100 dark:bg-amber-950/80 text-amber-900 dark:text-amber-300 border border-amber-300 dark:border-amber-700">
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

                                        {{-- Notas / observaciones resaltadas --}}
                                        @if ($item->notes)
                                            <div class="mt-2 px-3 py-2 rounded-xl bg-amber-100 dark:bg-amber-950/75 border-l-4 border-amber-600 text-amber-950 dark:text-amber-200 text-sm sm:text-base font-extrabold">
                                                NOTA: {{ $item->notes }}
                                            </div>
                                        @endif
                                    </button>

                                    <button type="button"
                                            wire:click="markItemReady({{ $item->id }})"
                                            title="{{ $isItemReady ? 'Desmarcar platillo' : 'Marcar platillo como emplatado (progreso interno)' }}"
                                            class="shrink-0 w-11 h-11 rounded-xl border font-bold text-lg active:scale-95 transition cursor-pointer flex items-center justify-center {{ $isItemReady ? 'bg-emerald-600 text-white border-emerald-600 shadow-sm' : 'bg-stone-100 dark:bg-[#221F1D] hover:bg-emerald-600 text-stone-500 dark:text-stone-300 hover:text-white border-[#E7E2DC] dark:border-[#292522]' }}">
                                        &#10003;
                                    </button>
                                </div>
                            @endforeach
                        </div>

                        {{-- Botones Táctiles Grandes (min-h-[48px]) --}}
                        <div class="p-4 bg-[#F7F5F2] dark:bg-[#121110] border-t border-[#E7E2DC] dark:border-[#292522] space-y-2.5">
                            @if ($hasQueued)
                                <button type="button"
                                        wire:click="startPreparingOrder({{ $order->id }})"
                                        class="w-full min-h-[48px] py-3 px-4 rounded-xl bg-gradient-to-r from-[#B45309] to-[#D97706] hover:from-[#92400E] hover:to-[#B45309] active:scale-[0.98] text-white font-bold tracking-wide text-sm sm:text-base shadow-md shadow-amber-900/15 transition-all duration-150 ease-out cursor-pointer">
                                    🔥 Empezar a Preparar
                                </button>
                            @endif

                            <button type="button"
                                    wire:click="markOrderReady({{ $order->id }})"
                                    class="w-full min-h-[48px] py-3.5 px-4 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 active:scale-[0.98] text-white font-extrabold tracking-wide text-base transition-all duration-150 ease-out cursor-pointer {{ $allPlated ? 'ring-2 ring-emerald-400/70 shadow-lg shadow-emerald-500/35 animate-pulse' : 'shadow-md shadow-emerald-600/20' }}">
                                &#10003; ¡Listo! Avisar al mesero
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @else
        {{-- COMPLETADOS RECIENTES (Últimas 10 con botón Deshacer) --}}
        @if ($completedOrders->isEmpty())
            <div class="bg-white dark:bg-[#181614] rounded-2xl border border-[#E7E2DC] dark:border-[#292522] p-12 text-center text-stone-400">
                Aún no hay comandas marcadas como listas.
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach ($completedOrders as $cOrder)
                    @php
                        $readyAt = $cOrder->items->max('kitchen_ready_at');
                    @endphp
                    <div wire:key="kds-done-{{ $cOrder->id }}"
                         class="bg-white dark:bg-[#181614] rounded-2xl border border-[#E7E2DC] dark:border-[#292522] shadow-sm overflow-hidden flex flex-col justify-between">
                        <div>
                            <div class="px-5 py-3 bg-[#181614] text-white flex items-center justify-between">
                                <div>
                                    <div class="font-bold text-base">{{ $cOrder->table_name }}</div>
                                    <div class="text-[11px] font-mono text-stone-400">Orden #{{ $cOrder->id }}</div>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-xs font-mono font-bold">
                                    Lista {{ $readyAt ? $readyAt->format('h:i A') : '' }}
                                </span>
                            </div>

                            <div class="p-4 space-y-2.5">
                                @foreach ($cOrder->items as $rItem)
                                    <div class="space-y-1">
                                        <div class="text-sm text-stone-700 dark:text-stone-200 flex items-baseline gap-2">
                                            <span class="font-mono font-bold text-[#B45309] dark:text-amber-400">{{ $rItem->quantity }}x</span>
                                            <span class="font-bold">{{ $rItem->product?->name }}</span>
                                        </div>
                                        @if ($rItem->modifiers->isNotEmpty())
                                            <div class="flex flex-wrap gap-1 pl-6">
                                                @foreach ($rItem->modifiers as $mod)
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-bold uppercase bg-stone-100 dark:bg-[#221F1D] text-stone-600 dark:text-stone-300 border border-[#E7E2DC] dark:border-[#292522]">
                                                        @if ($mod->type === 'remove')
                                                            SIN {{ $mod->originalIngredient?->name }}
                                                        @elseif ($mod->type === 'swap')
                                                            CAMBIO {{ $mod->replacementIngredient?->name }}
                                                        @else
                                                            + {{ $mod->replacementIngredient?->name }}
                                                        @endif
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                        @if ($rItem->notes)
                                            <div class="ml-6 px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/50 border-l-2 border-amber-500 text-amber-900 dark:text-amber-200 text-xs font-semibold">
                                                NOTA: {{ $rItem->notes }}
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div class="px-4 py-3 bg-[#F7F5F2] dark:bg-[#121110] border-t border-[#E7E2DC] dark:border-[#292522]">
                            <button type="button"
                                    wire:click="undoOrderReady({{ $cOrder->id }})"
                                    class="w-full min-h-[44px] py-2.5 px-4 rounded-xl bg-stone-200 dark:bg-[#221F1D] hover:bg-[#B45309] dark:hover:bg-[#D97706] text-stone-800 dark:text-stone-200 hover:text-white font-semibold text-xs sm:text-sm active:scale-[0.98] transition cursor-pointer">
                                &#8634; Deshacer / Volver a cocinar
                            </button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>

<div class="flex flex-col h-full min-h-0">
    {{-- Cabecera fija del ticket --}}
    <div class="shrink-0 px-5 py-3.5 bg-[#181614] text-white border-b border-white/10 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <div class="text-[10px] uppercase tracking-widest text-stone-400 font-bold flex items-center gap-1.5">
                <span class="w-1.5 h-1.5 rounded-full {{ $order->status === 'open' ? 'bg-[#D97706]' : 'bg-emerald-400' }}"></span>
                <span>Comandero</span>
            </div>
            <div class="font-extrabold text-base sm:text-lg tracking-tight truncate mt-0.5">
                {{ $order->table_name }}
                <span class="text-xs font-mono font-semibold text-stone-400 ml-1">#{{ $order->id }}</span>
            </div>
        </div>

        <div class="shrink-0 flex items-center gap-1.5 flex-wrap justify-end">
            @if ($sentKitchenCount > 0)
                <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 text-[10px] font-mono font-bold tabular-nums" title="Progreso en cocina">
                    🍽️ {{ $sentKitchenReadyCount }} de {{ $sentKitchenCount }} listos
                </span>
            @endif
            @if ($pendingKitchenCount > 0)
                <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/30 text-[10px] font-mono font-bold tabular-nums" title="Ítems por enviar a cocina">
                    {{ $pendingKitchenCount }} cocina
                </span>
            @elseif ($pendingDirectCount > 0)
                <span class="px-2 py-0.5 rounded-full bg-sky-500/20 text-sky-300 border border-sky-500/30 text-[10px] font-mono font-bold tabular-nums" title="Productos de entrega directa">
                    {{ $pendingDirectCount }} directo
                </span>
            @endif
            <span class="px-2.5 py-1 rounded-full bg-[#B45309]/20 text-amber-400 border border-amber-600/30 text-xs font-mono font-bold tabular-nums">
                {{ $activeItems->sum('quantity') }} ítem(s)
            </span>
        </div>
    </div>

    @php
        $totalActiveItemsCount = $activeItems->count();
        $deliveryProgressPercent = $totalActiveItemsCount > 0
            ? (int) round(($deliveredItemsCount / $totalActiveItemsCount) * 100)
            : 0;
    @endphp

    {{-- Progreso de entrega en mesa + atajo masivo --}}
    @if ($canManageDelivery && $totalActiveItemsCount > 0)
        <div class="shrink-0 px-4 py-2.5 bg-stone-50/90 dark:bg-[#141210] border-b border-stone-200/80 dark:border-[#292522] space-y-2">
            <div class="flex items-center justify-between gap-2 text-xs">
                <span class="font-bold text-stone-700 dark:text-stone-200 flex items-center gap-1.5">
                    <span class="w-2 h-2 rounded-full {{ $deliveredItemsCount >= $totalActiveItemsCount ? 'bg-emerald-500' : 'bg-amber-500' }}"></span>
                    <span>Entregados: <span class="font-mono tabular-nums">{{ $deliveredItemsCount }} de {{ $totalActiveItemsCount }}</span></span>
                </span>
                <span class="font-mono text-[11px] font-bold tabular-nums {{ $deliveredItemsCount >= $totalActiveItemsCount ? 'text-emerald-600 dark:text-emerald-400' : 'text-stone-500 dark:text-stone-400' }}">
                    {{ $deliveryProgressPercent }}%
                </span>
            </div>
            <div class="w-full h-1.5 rounded-full bg-stone-200 dark:bg-stone-800 overflow-hidden">
                <div class="h-full rounded-full bg-emerald-500 transition-all duration-300" style="width: {{ $deliveryProgressPercent }}%"></div>
            </div>

            @if ($deliverableItemsCount > 1)
                <button type="button"
                        wire:click="markAllDeliverableAsDelivered"
                        class="w-full min-h-[44px] px-4 py-2.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 font-bold text-xs sm:text-sm active:scale-[0.98] transition cursor-pointer flex items-center justify-center gap-2">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                    </svg>
                    <span>Marcar todos como entregados ({{ $deliverableItemsCount }})</span>
                </button>
            @endif
        </div>
    @endif

    {{-- Lista de ítems con scroll independiente --}}
    <div class="flex-1 min-h-0 overflow-y-auto pos-scroll px-3.5 py-3 space-y-2.5">
        @forelse ($activeItems as $item)
            @php
                $isPending = $item->status === 'pending';
                $isDirectItem = ! (bool) ($item->product?->requires_kitchen ?? true) || $item->kitchen_status === 'none';
                $isDelivered = $item->kitchen_status === 'delivered';
                $canDeliverItem = $canManageDelivery && ! $isDelivered && (
                    ($isDirectItem && $item->kitchen_status === 'none')
                    || (! $isDirectItem && ! $isPending && $item->kitchen_status === 'ready')
                );
                $itemEmoji = \App\Support\MenuIcon::for($item->product?->category?->name, $item->product?->name);
            @endphp
            <div wire:key="ticket-item-{{ $item->id }}"
                 class="rounded-xl border border-l-4 p-3.5 transition {{ $isDelivered ? 'opacity-70 border-l-emerald-500 border-stone-200/70 dark:border-[#292522] bg-emerald-50/30 dark:bg-[#161D1A]' : ($isDirectItem ? 'border-l-sky-500 border-stone-200/80 dark:border-[#292522] bg-sky-50/40 dark:bg-[#1D1A17]' : ($isPending ? 'border-l-amber-500 border-stone-200/80 dark:border-[#292522] bg-amber-50/40 dark:bg-[#1D1A17]' : 'border-l-emerald-500 border-stone-200/70 dark:border-[#292522] bg-stone-50/60 dark:bg-[#1A1715]')) }}">
                <div class="flex items-start justify-between gap-3">
                    <div class="flex items-start gap-2.5 flex-1 min-w-0">
                        <span class="w-8 h-8 rounded-lg bg-[#B45309]/10 dark:bg-[#D97706]/12 border border-amber-600/25 flex items-center justify-center text-base shrink-0 mt-0.5">
                            {{ $itemEmoji }}
                        </span>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-extrabold text-sm text-stone-900 dark:text-stone-100 leading-snug">
                                    <span class="font-mono {{ $isDelivered ? 'text-emerald-600 dark:text-emerald-400' : ($isDirectItem ? 'text-sky-600 dark:text-sky-400' : ($isPending ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400')) }}">{{ $item->quantity }}x</span>
                                    {{ $item->product->name }}
                                </span>
                            </div>

                            <div class="mt-1.5 flex items-center gap-1.5 flex-wrap">
                                @if ($isDelivered)
                                    @if ($canManageDelivery)
                                        <button type="button"
                                                wire:click="toggleItemDelivered({{ $item->id }})"
                                                title="Tocar para desmarcar entrega"
                                                class="inline-flex items-center gap-1.5 min-h-[34px] px-3 py-1 rounded-xl text-xs font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30 hover:bg-emerald-500/25 active:scale-[0.97] transition cursor-pointer">
                                            <span>&#10003; Entregado</span>
                                        </button>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 min-h-[34px] px-3 py-1 rounded-xl text-xs font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30">
                                            &#10003; Entregado
                                        </span>
                                    @endif
                                @elseif ($isDirectItem)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-sky-100 dark:bg-sky-950/70 text-sky-800 dark:text-sky-300 border border-sky-300/70 dark:border-sky-800/70">
                                        🥤 Por entregar
                                    </span>
                                @elseif ($isPending)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300 border border-amber-300/70 dark:border-amber-800/70">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Por enviar
                                    </span>
                                @elseif ($item->kitchen_status === 'ready')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-300/70 dark:border-emerald-800/70">
                                        🍽️ Listo
                                    </span>
                                @elseif ($item->kitchen_status === 'preparing')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 dark:bg-amber-950/70 text-[#92400E] dark:text-amber-300 border border-amber-300/70 dark:border-amber-800/60">
                                        👨‍🍳 Preparando
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300 border border-amber-300/70 dark:border-amber-800/70">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        En cocina
                                    </span>
                                @endif

                                @foreach ($item->modifiers as $mod)
                                    @if ($mod->type === 'remove')
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/70">
                                            SIN {{ $mod->originalIngredient?->name }}
                                        </span>
                                    @elseif ($mod->type === 'swap')
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/70">
                                            CAMBIO {{ $mod->originalIngredient?->name }} &rarr; {{ $mod->replacementIngredient?->name }}
                                        </span>
                                    @elseif ($mod->type === 'extra')
                                        <span class="inline-flex items-center px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/70">
                                            + EXTRA {{ $mod->replacementIngredient?->name }} (<span class="font-mono">{{ $settings->formatMoney($mod->extra_price) }}</span>)
                                        </span>
                                    @endif
                                @endforeach
                            </div>

                            @if ($item->notes)
                                <div class="text-xs italic text-stone-600 dark:text-stone-300 bg-white/80 dark:bg-[#121110] border border-stone-200/70 dark:border-stone-700/70 px-2.5 py-1.5 rounded-lg mt-2">
                                    Nota: {{ $item->notes }}
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="text-right shrink-0 flex flex-col items-end gap-1.5">
                        <div class="font-mono font-bold tabular-nums text-sm text-stone-900 dark:text-stone-100">
                            {{ $settings->formatMoney($item->line_total) }}
                        </div>

                        @if ($order->status === 'open')
                            <div class="flex items-center gap-1">
                                @if ($isPending)
                                    <button type="button"
                                            wire:click="decrementItem({{ $item->id }})"
                                            title="Quitar uno"
                                            class="w-7 h-7 rounded-lg bg-white dark:bg-[#121110] border border-stone-200 dark:border-stone-700 hover:border-amber-600/55 active:scale-95 font-bold text-stone-700 dark:text-stone-200 text-sm transition cursor-pointer flex items-center justify-center">
                                        &minus;
                                    </button>
                                    <button type="button"
                                            wire:click="incrementItem({{ $item->id }})"
                                            title="Agregar uno"
                                            class="w-7 h-7 rounded-lg bg-white dark:bg-[#121110] border border-stone-200 dark:border-stone-700 hover:border-amber-600/55 active:scale-95 font-bold text-stone-700 dark:text-stone-200 text-sm transition cursor-pointer flex items-center justify-center">
                                        +
                                    </button>
                                @endif
                                <button type="button"
                                        wire:click="requestRemoveItem({{ $item->id }})"
                                        title="{{ $isPending ? 'Eliminar ítem pendiente' : 'Anular platillo en cocina' }}"
                                        class="w-7 h-7 rounded-lg bg-rose-50 dark:bg-rose-950/50 hover:bg-rose-600 text-rose-600 dark:text-rose-400 hover:text-white border border-rose-200/70 dark:border-rose-900/60 active:scale-95 font-bold text-sm transition cursor-pointer flex items-center justify-center">
                                    &times;
                                </button>
                            </div>
                        @endif
                    </div>
                </div>

                @if ($canDeliverItem)
                    <div class="mt-3 pt-2.5 border-t border-stone-200/70 dark:border-[#292522] flex sm:justify-end">
                        <button type="button"
                                wire:click="markItemDelivered({{ $item->id }})"
                                class="w-full sm:w-auto min-h-[44px] sm:min-h-[46px] px-4 py-2.5 rounded-xl text-sm font-bold inline-flex items-center justify-center gap-2 shrink-0 active:scale-[0.97] transition-all shadow-sm cursor-pointer {{ $isDirectItem ? 'bg-sky-600 hover:bg-sky-700 dark:bg-sky-500 dark:hover:bg-sky-400 text-white' : 'bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white' }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Entregar</span>
                        </button>
                    </div>
                @endif
            </div>
        @empty
            <div class="h-full min-h-[200px] flex flex-col items-center justify-center text-center px-6 py-10">
                <div class="w-14 h-14 rounded-2xl bg-stone-100 dark:bg-[#1D1A17] border border-stone-200/80 dark:border-[#292522] text-stone-400 dark:text-stone-500 flex items-center justify-center mb-3">
                    <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9h6m-6 4h4" />
                    </svg>
                </div>
                <div class="text-sm font-bold text-stone-700 dark:text-stone-300">Ticket sin platillos</div>
                <div class="text-xs text-stone-400 dark:text-stone-500 mt-1 max-w-[220px]">
                    Toca un producto del menú para comenzar el pedido
                </div>
            </div>
        @endforelse
    </div>

    {{-- Sección discreta de ítems cancelados --}}
    @if ($cancelledItems->isNotEmpty())
        <div class="shrink-0 border-t border-stone-200 dark:border-[#292522] bg-stone-50/80 dark:bg-[#121110] px-4 py-2">
            <button wire:click="$toggle('showCancelledItems')"
                    class="w-full flex items-center justify-between text-xs font-semibold text-stone-500 dark:text-stone-400 hover:text-stone-800 dark:hover:text-stone-200 cursor-pointer">
                <span>Cancelados ({{ $cancelledItems->count() }})</span>
                <span>{{ $showCancelledItems ? 'Ocultar ▲' : 'Ver ▼' }}</span>
            </button>

            @if ($showCancelledItems)
                <div class="mt-2 max-h-28 overflow-y-auto pos-scroll space-y-1.5 border-t border-stone-200 dark:border-[#292522] pt-2">
                    @foreach ($cancelledItems as $cItem)
                        <div class="text-xs text-stone-400 flex items-start justify-between gap-2">
                            <div>
                                <span class="line-through font-semibold">{{ $cItem->quantity }}x {{ $cItem->product->name }}</span>
                                <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold {{ $cItem->status === 'cancelled_wasted' ? 'bg-rose-100 dark:bg-rose-950 text-rose-700 dark:text-rose-300' : 'bg-stone-200 dark:bg-stone-800 text-stone-600 dark:text-stone-300' }}">
                                    {{ $cItem->status === 'cancelled_wasted' ? 'Merma' : 'Devuelto' }}
                                </span>
                                @if ($cItem->cancellation_reason)
                                    <div class="text-[11px] italic text-stone-400">{{ $cItem->cancellation_reason }}</div>
                                @endif
                            </div>
                            <span class="line-through font-mono tabular-nums">{{ $settings->formatMoney($cItem->line_total) }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @endif

    {{-- Dock inferior anclado: Totales y Botones --}}
    <div class="shrink-0 p-4 bg-[#F7F5F2] dark:bg-[#121110] border-t border-stone-200/90 dark:border-[#292522] space-y-2.5">
        <div class="flex items-center justify-between text-xs text-stone-500 dark:text-stone-400">
            <span>Subtotal</span>
            <span class="font-mono tabular-nums font-semibold text-stone-700 dark:text-stone-300">{{ $settings->formatMoney($order->subtotal) }}</span>
        </div>
        <div class="flex items-baseline justify-between">
            <span class="text-sm font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">Total</span>
            <span class="text-2xl font-mono font-bold tabular-nums text-stone-900 dark:text-white tracking-tight">{{ $settings->formatMoney($order->total) }}</span>
        </div>

        @if ($order->status === 'open')
            <div class="space-y-2 pt-1.5">
                @if ($pendingKitchenCount > 0)
                    <button type="button"
                            wire:click="sendToKitchen"
                            class="w-full min-h-[44px] px-4 py-3 rounded-xl bg-gradient-to-r from-[#B45309] to-[#D97706] hover:from-[#92400E] hover:to-[#B45309] active:scale-[0.98] text-white font-semibold tracking-wide text-sm shadow-md shadow-amber-900/15 transition-all duration-150 ease-out cursor-pointer flex items-center justify-center gap-2">
                        <span class="text-base leading-none">🔥</span>
                        <span>Enviar a Cocina ({{ $pendingKitchenCount }})</span>
                    </button>
                @elseif ($pendingDirectCount > 0)
                    {{-- SOLO productos directos: se oculta completamente "Enviar a Cocina" --}}
                    <div class="w-full px-3.5 py-2.5 rounded-xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200/80 dark:border-sky-800/60 text-sky-700 dark:text-sky-300 font-semibold text-xs flex items-center justify-center gap-1.5 text-center">
                        <span>🥤 Entrega directa — No requiere cocina</span>
                    </div>

                    @if (! $canCharge)
                        <button type="button"
                                wire:click="confirmDirectOrder"
                                class="w-full min-h-[44px] px-4 py-3 rounded-xl bg-gradient-to-r from-[#B45309] to-[#D97706] hover:from-[#92400E] hover:to-[#B45309] active:scale-[0.98] text-white font-semibold tracking-wide text-sm shadow-md shadow-amber-900/15 transition-all duration-150 ease-out cursor-pointer flex items-center justify-center gap-2">
                            <span class="text-base leading-none">🔔</span>
                            <span>Confirmar y Avisar a Caja</span>
                        </button>
                    @endif
                @elseif ($sentKitchenCount > 0)
                    <div class="flex items-center gap-2">
                        <button type="button"
                                disabled
                                class="flex-1 px-4 py-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 font-semibold text-sm cursor-not-allowed flex items-center justify-center gap-1.5">
                            <span>&#10003; Todo en cocina</span>
                        </button>
                        <button type="button"
                                wire:click="reprintKitchenTicket"
                                title="Reimprimir comanda de platillos en cocina"
                                class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-3 rounded-xl bg-white dark:bg-[#1D1A17] hover:bg-stone-100 dark:hover:bg-stone-800 active:scale-95 text-stone-700 dark:text-stone-200 border border-stone-200 dark:border-stone-700 font-semibold text-xs transition cursor-pointer">
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 9V4h12v5M6 18H4a2 2 0 01-2-2v-5a2 2 0 012-2h16a2 2 0 012 2v5a2 2 0 01-2 2h-2M6 14h12v6H6v-6z" />
                            </svg>
                            <span>Reimprimir</span>
                        </button>
                    </div>
                @elseif ($sentDirectCount > 0)
                    <div class="w-full px-4 py-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 font-semibold text-xs flex items-center justify-center gap-1.5">
                        <span>&#10003; Pedido directo listo para caja</span>
                    </div>
                @else
                    <button type="button"
                            disabled
                            class="w-full px-4 py-3 rounded-xl bg-stone-200 dark:bg-stone-800/80 text-stone-400 dark:text-stone-500 font-semibold text-sm cursor-not-allowed flex items-center justify-center gap-2">
                        <span>Enviar a Cocina</span>
                    </button>
                @endif

                @if ($canCharge)
                    <button wire:click="openCheckoutModal"
                            @disabled($activeItems->isEmpty())
                            class="w-full min-h-[44px] px-4 py-3 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 active:scale-[0.98] disabled:from-stone-300 disabled:to-stone-300 dark:disabled:from-stone-800 dark:disabled:to-stone-800 disabled:text-stone-500 disabled:shadow-none disabled:cursor-not-allowed text-white font-semibold tracking-wide text-sm shadow-md shadow-emerald-500/25 transition-all duration-150 ease-out cursor-pointer inline-flex items-center justify-center gap-2">
                        <span class="text-base leading-none">💵</span>
                        <span>{{ $isTakeaway ? 'Cobrar Para Llevar' : 'Cobrar ' . $order->table_name }}</span>
                    </button>
                @else
                    <button wire:click="backToTables"
                            class="w-full min-h-[42px] px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-[#1D1A17] hover:bg-stone-200 dark:hover:bg-stone-800 active:scale-[0.98] text-stone-800 dark:text-stone-200 border border-stone-300/80 dark:border-stone-700 font-semibold text-sm transition-all duration-150 ease-out cursor-pointer inline-flex items-center justify-center gap-1.5">
                        <span>&larr;</span>
                        <span>Volver a Mesas</span>
                    </button>
                @endif

                @if ($canTransferTable || $canSplitOrder)
                    <div class="grid {{ ($canTransferTable && $canSplitOrder) ? 'grid-cols-2' : 'grid-cols-1' }} gap-2 pt-0.5">
                        @if ($canTransferTable)
                            <button type="button"
                                    wire:click="openTransferModal"
                                    class="px-3 py-2 rounded-xl bg-white dark:bg-[#1D1A17] hover:bg-stone-100 dark:hover:bg-stone-800 active:scale-95 text-stone-700 dark:text-stone-200 border border-stone-200 dark:border-stone-700 font-semibold text-xs transition cursor-pointer inline-flex items-center justify-center gap-1.5">
                                <span>&#8644;</span>
                                <span>Cambiar Mesa</span>
                            </button>
                        @endif

                        @if ($canSplitOrder)
                            <button type="button"
                                    wire:click="openSplitModal"
                                    class="px-3 py-2 rounded-xl bg-white dark:bg-[#1D1A17] hover:bg-stone-100 dark:hover:bg-stone-800 active:scale-95 text-stone-700 dark:text-stone-200 border border-stone-200 dark:border-stone-700 font-semibold text-xs transition cursor-pointer inline-flex items-center justify-center gap-1.5">
                                <span>✂️</span>
                                <span>Dividir Cuenta</span>
                            </button>
                        @endif
                    </div>
                @endif

                @if ($pendingCount > 0 || $sentCount > 0)
                    <button type="button"
                            wire:click="openCancelOrderModal"
                            class="w-full py-1.5 rounded-lg text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 font-semibold text-xs transition cursor-pointer inline-flex items-center justify-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                        <span>Anular venta</span>
                    </button>
                @endif
            </div>
        @else
            <button wire:click="$set('showReceiptModal', true)"
                    class="w-full px-4 py-3 rounded-xl bg-stone-900 dark:bg-gradient-to-r dark:from-[#B45309] dark:to-[#D97706] hover:bg-stone-800 text-white font-semibold text-sm transition cursor-pointer inline-flex items-center justify-center gap-2">
                <span>🧾</span>
                <span>Ver Recibo de Venta</span>
            </button>
        @endif
    </div>
</div>

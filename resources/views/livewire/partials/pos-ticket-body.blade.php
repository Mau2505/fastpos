<div class="flex flex-col h-full min-h-0">
    {{-- Cabecera fija del ticket --}}
    <div class="shrink-0 px-5 py-3.5 bg-[#121417] text-white border-b border-white/10 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <div class="text-[10px] uppercase tracking-widest text-stone-400 font-bold flex items-center gap-1.5">
                <span class="w-1.5 h-1.5 rounded-full {{ $order->status === 'open' ? 'bg-orange-500' : 'bg-emerald-400' }}"></span>
                <span>Comandero</span>
            </div>
            <div class="font-extrabold text-base sm:text-lg tracking-tight truncate mt-0.5">
                {{ $order->table_name }}
                <span class="text-xs font-mono font-semibold text-stone-400 ml-1">#{{ $order->id }}</span>
            </div>
        </div>

        <div class="shrink-0 flex items-center gap-1.5">
            @if ($pendingKitchenCount > 0)
                <span class="px-2 py-0.5 rounded-full bg-amber-500/20 text-amber-300 border border-amber-500/30 text-[10px] font-mono font-bold tabular-nums" title="Ítems por enviar a cocina">
                    {{ $pendingKitchenCount }} cocina
                </span>
            @elseif ($pendingDirectCount > 0)
                <span class="px-2 py-0.5 rounded-full bg-sky-500/20 text-sky-300 border border-sky-500/30 text-[10px] font-mono font-bold tabular-nums" title="Productos de entrega directa">
                    {{ $pendingDirectCount }} directo
                </span>
            @endif
            <span class="px-2.5 py-1 rounded-full bg-orange-600/20 text-orange-400 border border-orange-500/30 text-xs font-mono font-bold tabular-nums">
                {{ $activeItems->sum('quantity') }} ítem(s)
            </span>
        </div>
    </div>

    {{-- Atajo rápido para entregar todos los ítems listos/directos en 1 clic --}}
    @if ($canManageDelivery && $deliverableItemsCount > 1)
        <div class="shrink-0 px-3.5 pt-2.5">
            <button type="button"
                    wire:click="markAllDeliverableAsDelivered"
                    class="w-full px-3 py-2 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 font-bold text-xs active:scale-[0.98] transition cursor-pointer flex items-center justify-center gap-1.5">
                <span>&#10003; Entregar todos ({{ $deliverableItemsCount }})</span>
            </button>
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
                 class="rounded-xl border border-l-4 p-3 transition {{ $isDelivered ? 'border-l-emerald-500 border-stone-200/70 dark:border-stone-800/80 bg-emerald-50/30 dark:bg-[#161D1A]' : ($isDirectItem ? 'border-l-sky-500 border-stone-200/80 dark:border-stone-800 bg-sky-50/40 dark:bg-[#1B1F27]' : ($isPending ? 'border-l-amber-500 border-stone-200/80 dark:border-stone-800 bg-amber-50/40 dark:bg-[#1B1F27]' : 'border-l-emerald-500 border-stone-200/70 dark:border-stone-800/80 bg-stone-50/60 dark:bg-[#181C23]')) }}">
                <div class="flex items-start justify-between gap-2.5">
                    <div class="flex items-start gap-2.5 flex-1 min-w-0">
                        <span class="w-8 h-8 rounded-lg bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-base shrink-0 mt-0.5">
                            {{ $itemEmoji }}
                        </span>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center gap-1.5 flex-wrap">
                                <span class="font-extrabold text-sm text-stone-900 dark:text-stone-100 leading-snug">
                                    <span class="font-mono {{ $isDelivered ? 'text-emerald-600 dark:text-emerald-400' : ($isDirectItem ? 'text-sky-600 dark:text-sky-400' : ($isPending ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400')) }}">{{ $item->quantity }}x</span>
                                    {{ $item->product->name }}
                                </span>
                            </div>

                            <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                @if ($isDelivered)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 dark:bg-emerald-950/70 text-emerald-800 dark:text-emerald-300 border border-emerald-300/70 dark:border-emerald-800/70">
                                        ✅ Entregado
                                    </span>
                                @elseif ($isDirectItem)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 dark:bg-sky-950/70 text-sky-800 dark:text-sky-300 border border-sky-300/70 dark:border-sky-800/70">
                                        🥤 Por entregar
                                    </span>
                                @elseif ($isPending)
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300 border border-amber-300/70 dark:border-amber-800/70">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        Por enviar
                                    </span>
                                @elseif ($item->kitchen_status === 'ready')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-100 dark:bg-sky-950/70 text-sky-800 dark:text-sky-300 border border-sky-300/70 dark:border-sky-800/70">
                                        🍽️ Listo
                                    </span>
                                @elseif ($item->kitchen_status === 'preparing')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-100 dark:bg-orange-950/70 text-orange-800 dark:text-orange-300 border border-orange-300/70 dark:border-orange-800/70">
                                        👨‍🍳 Preparando
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 dark:bg-amber-950/70 text-amber-800 dark:text-amber-300 border border-amber-300/70 dark:border-amber-800/70">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                        En cocina
                                    </span>
                                @endif

                                @if ($canDeliverItem)
                                    <button type="button"
                                            wire:click="markItemDelivered({{ $item->id }})"
                                            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-600 hover:bg-emerald-500 active:scale-95 text-white shadow-xs transition cursor-pointer">
                                        &#10003; Entregar
                                    </button>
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
                                <div class="text-[11px] italic text-stone-600 dark:text-stone-300 bg-white/80 dark:bg-[#121418] border border-stone-200/70 dark:border-stone-700/70 px-2 py-1 rounded-lg mt-1.5">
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
                                            class="w-7 h-7 rounded-lg bg-white dark:bg-[#121418] border border-stone-200 dark:border-stone-700 hover:border-orange-500/60 active:scale-95 font-bold text-stone-700 dark:text-stone-200 text-sm transition cursor-pointer flex items-center justify-center">
                                        &minus;
                                    </button>
                                    <button type="button"
                                            wire:click="incrementItem({{ $item->id }})"
                                            title="Agregar uno"
                                            class="w-7 h-7 rounded-lg bg-white dark:bg-[#121418] border border-stone-200 dark:border-stone-700 hover:border-orange-500/60 active:scale-95 font-bold text-stone-700 dark:text-stone-200 text-sm transition cursor-pointer flex items-center justify-center">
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
            </div>
        @empty
            <div class="h-full min-h-[200px] flex flex-col items-center justify-center text-center px-6 py-10">
                <div class="w-14 h-14 rounded-2xl bg-stone-100 dark:bg-[#1B1F27] border border-stone-200/80 dark:border-stone-800 text-stone-400 dark:text-stone-500 flex items-center justify-center mb-3">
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
        <div class="shrink-0 border-t border-stone-200 dark:border-stone-800 bg-stone-50/80 dark:bg-[#121418] px-4 py-2">
            <button wire:click="$toggle('showCancelledItems')"
                    class="w-full flex items-center justify-between text-xs font-semibold text-stone-500 dark:text-stone-400 hover:text-stone-800 dark:hover:text-stone-200 cursor-pointer">
                <span>Cancelados ({{ $cancelledItems->count() }})</span>
                <span>{{ $showCancelledItems ? 'Ocultar ▲' : 'Ver ▼' }}</span>
            </button>

            @if ($showCancelledItems)
                <div class="mt-2 max-h-28 overflow-y-auto pos-scroll space-y-1.5 border-t border-stone-200 dark:border-stone-800 pt-2">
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
    <div class="shrink-0 p-4 bg-[#FAF9F6] dark:bg-[#121418] border-t border-stone-200/90 dark:border-stone-800 space-y-2.5">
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
                            class="w-full px-4 py-3 rounded-xl bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-500 hover:to-amber-500 active:scale-[0.98] text-white font-bold text-sm shadow-lg shadow-orange-600/20 transition cursor-pointer flex items-center justify-center gap-2">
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
                                class="w-full px-4 py-3 rounded-xl bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-500 hover:to-amber-500 active:scale-[0.98] text-white font-bold text-sm shadow-lg shadow-orange-600/20 transition cursor-pointer flex items-center justify-center gap-2">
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
                                class="shrink-0 inline-flex items-center gap-1.5 px-3.5 py-3 rounded-xl bg-white dark:bg-[#1B1F27] hover:bg-stone-100 dark:hover:bg-stone-800 active:scale-95 text-stone-700 dark:text-stone-200 border border-stone-200 dark:border-stone-700 font-semibold text-xs transition cursor-pointer">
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
                            class="w-full px-4 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 active:scale-[0.98] disabled:bg-stone-300 dark:disabled:bg-stone-800 disabled:text-stone-500 disabled:cursor-not-allowed text-white font-bold text-sm shadow-sm transition cursor-pointer inline-flex items-center justify-center gap-2">
                        <span class="text-base leading-none">💵</span>
                        <span>{{ $isTakeaway ? 'Cobrar Para Llevar' : 'Cobrar ' . $order->table_name }}</span>
                    </button>
                @else
                    <button wire:click="backToTables"
                            class="w-full px-4 py-2.5 rounded-xl bg-stone-200/80 dark:bg-[#1B1F27] hover:bg-stone-300/70 dark:hover:bg-stone-800 active:scale-[0.98] text-stone-800 dark:text-stone-200 border border-stone-200 dark:border-stone-700 font-semibold text-sm transition cursor-pointer inline-flex items-center justify-center gap-1.5">
                        <span>&larr;</span>
                        <span>Volver a Mesas</span>
                    </button>
                @endif

                @if ($canTransferTable || $canSplitOrder)
                    <div class="grid {{ ($canTransferTable && $canSplitOrder) ? 'grid-cols-2' : 'grid-cols-1' }} gap-2 pt-0.5">
                        @if ($canTransferTable)
                            <button type="button"
                                    wire:click="openTransferModal"
                                    class="px-3 py-2 rounded-xl bg-white dark:bg-[#1B1F27] hover:bg-stone-100 dark:hover:bg-stone-800 active:scale-95 text-stone-700 dark:text-stone-200 border border-stone-200 dark:border-stone-700 font-semibold text-xs transition cursor-pointer inline-flex items-center justify-center gap-1.5">
                                <span>&#8644;</span>
                                <span>Cambiar Mesa</span>
                            </button>
                        @endif

                        @if ($canSplitOrder)
                            <button type="button"
                                    wire:click="openSplitModal"
                                    class="px-3 py-2 rounded-xl bg-white dark:bg-[#1B1F27] hover:bg-stone-100 dark:hover:bg-stone-800 active:scale-95 text-stone-700 dark:text-stone-200 border border-stone-200 dark:border-stone-700 font-semibold text-xs transition cursor-pointer inline-flex items-center justify-center gap-1.5">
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
                    class="w-full px-4 py-3 rounded-xl bg-stone-900 dark:bg-gradient-to-r dark:from-orange-600 dark:to-amber-600 hover:bg-stone-800 text-white font-semibold text-sm transition cursor-pointer inline-flex items-center justify-center gap-2">
                <span>🧾</span>
                <span>Ver Recibo de Venta</span>
            </button>
        @endif
    </div>
</div>

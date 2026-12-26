<div class="px-5 py-4 bg-[#121417] text-white flex items-center justify-between">
    <div>
        <div class="text-[11px] uppercase tracking-wider text-stone-400 font-semibold">Ticket Actual</div>
        <div class="font-bold text-lg">{{ $order->table_name }}</div>
    </div>
    <span class="px-2.5 py-1 rounded-full bg-white/10 text-orange-400 text-xs font-mono font-bold tabular-nums">
        {{ $activeItems->sum('quantity') }} ítem(s)
    </span>
</div>

<div class="divide-y divide-dashed divide-stone-200 dark:divide-stone-800 max-h-[46vh] overflow-y-auto px-4">
    @forelse ($activeItems as $item)
        <div class="py-3.5">
            <div class="flex items-start justify-between gap-2">
                <div class="flex-1 min-w-0">
                    <div class="font-bold text-stone-900 dark:text-stone-100 text-sm leading-snug flex items-center gap-1.5 flex-wrap">
                        <span><span class="font-mono">{{ $item->quantity }}x</span> {{ $item->product->name }}</span>
                        @if ($item->status === 'pending')
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-stone-100 dark:bg-stone-800 text-stone-600 dark:text-stone-300 border border-stone-200 dark:border-stone-700">
                                Por enviar
                            </span>
                        @elseif ($item->status === 'sent')
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                En cocina
                            </span>
                        @endif
                    </div>

                    @if ($item->modifiers->isNotEmpty())
                        <div class="flex flex-wrap gap-1 mt-1.5">
                            @foreach ($item->modifiers as $mod)
                                @if ($mod->type === 'remove')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                        SIN {{ $mod->originalIngredient?->name }}
                                    </span>
                                @elseif ($mod->type === 'swap')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                        CAMBIO {{ $mod->originalIngredient?->name }} &rarr; {{ $mod->replacementIngredient?->name }}
                                    </span>
                                @elseif ($mod->type === 'extra')
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                        + Extra {{ $mod->replacementIngredient?->name }} (<span class="font-mono">{{ $settings->formatMoney($mod->extra_price) }}</span>)
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    @endif

                    @if ($item->notes)
                        <div class="text-xs italic text-stone-600 dark:text-stone-400 bg-stone-100 dark:bg-[#121418] px-2 py-1 rounded-md mt-1.5">
                            Nota: {{ $item->notes }}
                        </div>
                    @endif
                </div>

                <div class="text-right shrink-0">
                    <div class="font-bold font-mono tabular-nums text-sm text-stone-900 dark:text-stone-100">
                        {{ $settings->formatMoney($item->line_total) }}
                    </div>
                    @if ($order->status === 'open')
                        <div class="flex items-center justify-end gap-1 mt-1.5">
                            @if ($item->status === 'pending')
                                <button wire:click="decrementItem({{ $item->id }})"
                                        class="w-8 h-8 rounded-lg bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 active:scale-95 font-bold text-stone-700 dark:text-stone-200 text-sm transition cursor-pointer">
                                    &minus;
                                </button>
                                <button wire:click="incrementItem({{ $item->id }})"
                                        class="w-8 h-8 rounded-lg bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 active:scale-95 font-bold text-stone-700 dark:text-stone-200 text-sm transition cursor-pointer">
                                    +
                                </button>
                            @endif
                            <button wire:click="requestRemoveItem({{ $item->id }})"
                                    title="{{ $item->status === 'sent' ? 'Cancelar platillo en cocina' : 'Eliminar ítem pendiente' }}"
                                    class="w-8 h-8 rounded-lg bg-rose-50 dark:bg-rose-950/50 hover:bg-rose-100 dark:hover:bg-rose-900/60 active:scale-95 text-rose-600 dark:text-rose-400 font-bold text-sm transition cursor-pointer">
                                &times;
                            </button>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @empty
        <div class="py-12 text-center text-stone-400">
            <div class="text-sm font-semibold">Ticket vacío</div>
            <div class="text-xs mt-1">Toca un platillo para agregarlo.</div>
        </div>
    @endforelse
</div>

@if ($cancelledItems->isNotEmpty())
    <div class="border-t border-stone-200 dark:border-stone-800 bg-stone-50/80 dark:bg-[#121418] px-4 py-2.5">
        <button wire:click="$toggle('showCancelledItems')"
                class="w-full flex items-center justify-between text-xs font-semibold text-stone-500 dark:text-stone-400 hover:text-stone-800 dark:hover:text-stone-200 cursor-pointer">
            <span>Cancelados ({{ $cancelledItems->count() }})</span>
            <span>{{ $showCancelledItems ? 'Ocultar ▲' : 'Ver ▼' }}</span>
        </button>

        @if ($showCancelledItems)
            <div class="mt-2 space-y-1.5 border-t border-stone-200 dark:border-stone-800 pt-2">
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

<div class="p-4 bg-[#FAF9F6] dark:bg-[#121418] border-t border-stone-200 dark:border-stone-800 space-y-3">
    <div class="flex items-center justify-between text-sm text-stone-500 dark:text-stone-400">
        <span>Subtotal</span>
        <span class="font-mono tabular-nums font-semibold text-stone-700 dark:text-stone-300">{{ $settings->formatMoney($order->subtotal) }}</span>
    </div>
    <div class="flex items-center justify-between text-xl font-extrabold text-stone-900 dark:text-stone-100">
        <span>Total</span>
        <span class="font-mono tabular-nums">{{ $settings->formatMoney($order->total) }}</span>
    </div>

    @if ($order->status === 'open')
        <div class="space-y-2 pt-2">
            @if ($pendingCount > 0)
                <button type="button"
                        wire:click="sendToKitchen"
                        class="w-full px-4 py-3.5 rounded-xl bg-orange-600 hover:bg-orange-700 active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer flex items-center justify-center gap-2">
                    <span>Enviar a Cocina ({{ $pendingCount }})</span>
                </button>
            @elseif ($sentCount > 0)
                <div class="flex items-center gap-2">
                    <button type="button"
                            disabled
                            class="flex-1 px-4 py-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 font-semibold text-sm cursor-not-allowed flex items-center justify-center gap-1.5">
                        <span>&#10003; Todo en cocina</span>
                    </button>
                    <button type="button"
                            wire:click="reprintKitchenTicket"
                            title="Reimprimir comanda de platillos en cocina"
                            class="shrink-0 px-3.5 py-3.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 active:scale-95 text-stone-700 dark:text-stone-200 border border-stone-200 dark:border-stone-700 font-semibold text-xs transition cursor-pointer">
                        Reimprimir
                    </button>
                </div>
            @else
                <button type="button"
                        disabled
                        class="w-full px-4 py-3.5 rounded-xl bg-stone-200 dark:bg-stone-800 text-stone-400 dark:text-stone-500 font-semibold text-sm cursor-not-allowed flex items-center justify-center gap-2">
                    <span>Enviar a Cocina</span>
                </button>
            @endif

            @if ($canCharge)
                <button wire:click="openCheckoutModal"
                        @disabled($activeItems->isEmpty())
                        class="w-full px-4 py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 disabled:bg-stone-300 dark:disabled:bg-stone-800 disabled:cursor-not-allowed text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                    Cobrar Mesa
                </button>
            @else
                <button wire:click="backToTables"
                        class="w-full px-4 py-3 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 active:scale-95 text-stone-800 dark:text-stone-200 font-semibold text-sm transition cursor-pointer">
                    Volver a Mesas
                </button>
            @endif

            @if ($pendingCount > 0 || $sentCount > 0)
                <button type="button"
                        wire:click="openCancelOrderModal"
                        class="w-full px-3.5 py-2 rounded-xl bg-rose-50 dark:bg-rose-950/40 hover:bg-rose-600 text-rose-700 dark:text-rose-300 hover:text-white border border-rose-200 dark:border-rose-800/70 font-semibold text-xs transition cursor-pointer">
                    Anular venta
                </button>
            @endif
        </div>
    @else
        <button wire:click="$set('showReceiptModal', true)"
                class="w-full px-4 py-3 rounded-xl bg-stone-900 dark:bg-orange-600 hover:bg-stone-800 dark:hover:bg-orange-700 text-white font-semibold text-sm transition cursor-pointer">
            Ver Recibo de Venta
        </button>
    @endif
</div>

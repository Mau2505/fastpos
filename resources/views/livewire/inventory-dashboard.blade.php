<div wire:poll.visible.10s class="space-y-8">
    {{-- Encabezado --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-stone-900 dark:text-stone-100 tracking-tight">Panel Gerencial, Inventario y Kardex</h1>
            <p class="text-sm text-stone-500 dark:text-stone-400 mt-0.5">Rentabilidad del día, semáforo de insumos y trazabilidad de cada movimiento en vivo.</p>
        </div>

        <div class="flex items-center gap-2.5">
            <button wire:click="openPurchaseModal"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[42px] px-4 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 active:scale-[0.98] text-white font-semibold tracking-wide text-sm shadow-md shadow-emerald-500/25 transition-all duration-150 ease-out cursor-pointer">
                <span>+ Entrada</span>
            </button>
            <button wire:click="openWasteModal"
                    class="inline-flex items-center justify-center gap-1.5 min-h-[42px] px-4 py-2.5 rounded-xl bg-gradient-to-r from-rose-500 to-red-600 hover:from-rose-600 hover:to-red-700 active:scale-[0.98] text-white font-semibold tracking-wide text-sm shadow-md shadow-rose-500/25 transition-all duration-150 ease-out cursor-pointer">
                <span>&minus; Merma</span>
            </button>
        </div>
    </div>

    @if ($feedbackMessage)
        <div class="px-4 py-3 rounded-2xl text-sm font-semibold flex items-center justify-between {{ $feedbackTone === 'warning' ? 'bg-amber-50 border border-amber-300 text-amber-950' : 'bg-emerald-50 border border-emerald-300 text-emerald-900' }}">
            <span>&#10003; {{ $feedbackMessage }}</span>
            <button wire:click="$set('feedbackMessage', null)" class="font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    {{-- SECCIÓN 1: Resumen Financiero de Hoy --}}
    <section class="space-y-3">
        <h2 class="text-xs font-bold uppercase tracking-wider text-stone-500">Resumen Financiero de Hoy ({{ now()->format('d/m/Y') }})</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="p-5 rounded-2xl bg-[#181614] text-white shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-400">Ventas de Hoy</div>
                <div class="mt-2 text-2xl sm:text-3xl font-bold font-mono tabular-nums tracking-tight">{{ $settings->formatMoney($financial['sales']) }}</div>
                <div class="mt-1 text-xs text-stone-400">Órdenes pagadas hoy</div>
            </div>

            <div class="p-5 rounded-2xl bg-white dark:bg-[#181614] border border-stone-200/80 dark:border-[#292522] shadow-sm">
                <div class="text-xs font-semibold uppercase tracking-wider text-stone-500 dark:text-stone-400">Costo de Insumos (Hoy)</div>
                <div class="mt-2 text-2xl sm:text-3xl font-bold font-mono tabular-nums text-stone-900 dark:text-stone-100 tracking-tight">{{ $settings->formatMoney($financial['cogs']) }}</div>
                <div class="mt-1 text-xs text-stone-500 dark:text-stone-400">Escandallo + modificadores</div>
            </div>

            <div class="p-5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/70 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-emerald-800 dark:text-emerald-300">Ganancia Bruta Est.</span>
                    <span class="px-2 py-0.5 rounded-full text-xs font-mono font-bold bg-emerald-600 text-white">
                        {{ number_format($financial['margin_percent'], 1) }}%
                    </span>
                </div>
                <div class="mt-2 text-2xl sm:text-3xl font-bold font-mono tabular-nums text-emerald-950 dark:text-emerald-200 tracking-tight">{{ $settings->formatMoney($financial['gross_profit']) }}</div>
                <div class="mt-1 text-xs text-emerald-800 dark:text-emerald-400 font-medium">Margen sobre ventas de hoy</div>
            </div>

            <div class="p-5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/70 shadow-sm">
                <div class="text-xs font-bold uppercase tracking-wider text-rose-800 dark:text-rose-300">Pérdida en Mermas (Hoy)</div>
                <div class="mt-2 text-2xl sm:text-3xl font-bold font-mono tabular-nums text-rose-900 dark:text-rose-200 tracking-tight">{{ $settings->formatMoney($financial['waste_loss']) }}</div>
                <div class="mt-1 text-xs text-rose-700 dark:text-rose-400 font-medium">Mermas manuales y de cocina</div>
            </div>
        </div>
    </section>

    {{-- SECCIÓN 2: Semáforo de Stock y Acciones Rápidas --}}
    <section class="space-y-4">
        <h2 class="text-xs font-bold uppercase tracking-wider text-stone-500">Semáforo de Stock e Insumos</h2>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="p-4 rounded-2xl bg-white dark:bg-[#181614] border border-stone-200/80 dark:border-[#292522] shadow-sm flex items-center justify-between">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">Total Insumos</div>
                    <div class="mt-1 text-2xl font-bold font-mono tabular-nums text-stone-900 dark:text-stone-100">{{ $summary['total'] }}</div>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-bold">{{ $summary['ok'] }} OK</span>
            </div>

            <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-800 shadow-sm flex items-center justify-between">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-amber-800 dark:text-amber-300">En Alerta (Amarillo)</div>
                    <div class="mt-1 text-2xl font-bold font-mono tabular-nums text-amber-950 dark:text-amber-200">{{ $summary['warning'] }}</div>
                </div>
                <span class="w-3.5 h-3.5 rounded-full bg-amber-500"></span>
            </div>

            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-300 dark:border-rose-800 shadow-sm flex items-center justify-between">
                <div>
                    <div class="text-xs font-bold uppercase tracking-wider text-rose-800 dark:text-rose-300">Crítico (Rojo)</div>
                    <div class="mt-1 text-2xl font-bold font-mono tabular-nums text-rose-950 dark:text-rose-200">{{ $summary['critical'] }}</div>
                </div>
                <span class="w-3.5 h-3.5 rounded-full bg-rose-600"></span>
            </div>
        </div>

        <div class="flex flex-col sm:flex-row gap-3">
            <input type="text" wire:model.live.debounce.250ms="search"
                   placeholder="Buscar insumo o grupo de sustitución..."
                   class="flex-1 px-4 py-2.5 rounded-xl bg-white dark:bg-[#121110] border border-stone-300 dark:border-stone-700 text-stone-900 dark:text-stone-100 text-sm focus:outline-none focus:ring-2 focus:ring-amber-600/40">
            <select wire:model.live="statusFilter"
                    class="px-4 py-2.5 rounded-xl bg-white dark:bg-[#121110] border border-stone-300 dark:border-stone-700 text-sm font-semibold text-stone-700 dark:text-stone-200">
                <option value="all">Todos los estados</option>
                <option value="critical">Crítico (Rojo)</option>
                <option value="warning">Bajo (Amarillo)</option>
                <option value="ok">OK (Verde)</option>
            </select>
        </div>

        <div class="bg-white dark:bg-[#181614] rounded-2xl border border-stone-200/80 dark:border-[#292522] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 dark:divide-[#292522] text-sm">
                    <thead class="bg-[#F7F5F2] dark:bg-[#121110] text-xs uppercase tracking-wider text-stone-500 dark:text-stone-400 font-bold">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Insumo</th>
                            <th class="px-5 py-3.5 text-right">Stock Actual</th>
                            <th class="px-5 py-3.5 text-right">Stock Mínimo</th>
                            <th class="px-5 py-3.5 text-right">Costo Unit.</th>
                            <th class="px-5 py-3.5 text-center">Grupo</th>
                            <th class="px-5 py-3.5 text-center">Semáforo</th>
                            <th class="px-5 py-3.5 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100 dark:divide-[#292522]">
                        @forelse ($ingredients as $ingredient)
                            <tr class="hover:bg-[#F7F5F2] dark:hover:bg-white/5 transition">
                                <td class="px-5 py-3.5">
                                    <div class="font-bold text-stone-900 dark:text-stone-100">{{ $ingredient->name }}</div>
                                    @if ($ingredient->allow_as_extra)
                                        <span class="inline-block mt-0.5 text-[11px] font-semibold text-emerald-700 dark:text-emerald-400">
                                            Extra: <span class="font-mono">{{ $settings->formatMoney($ingredient->extra_price) }}</span>
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono font-bold tabular-nums text-stone-900 dark:text-stone-100 whitespace-nowrap">
                                    {{ rtrim(rtrim(number_format((float) $ingredient->current_stock, 2, '.', ','), '0'), '.') }}
                                    <span class="text-xs font-sans font-semibold text-stone-500 dark:text-stone-400">{{ $ingredient->unit }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono tabular-nums text-stone-600 dark:text-stone-400 whitespace-nowrap">
                                    {{ rtrim(rtrim(number_format((float) $ingredient->min_stock, 2, '.', ','), '0'), '.') }}
                                    <span class="text-xs font-sans text-stone-400">{{ $ingredient->unit }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono tabular-nums font-semibold text-stone-700 dark:text-stone-300 whitespace-nowrap">
                                    {{ $settings->formatMoney($ingredient->unit_cost) }}
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @if ($ingredient->substitution_group)
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-[#92400E] border border-amber-200 text-xs font-bold">
                                            {{ $ingredient->substitution_group }}
                                        </span>
                                    @else
                                        <span class="text-stone-400">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @if ($ingredient->stock_status === 'critical')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                            <span class="w-2 h-2 rounded-full bg-rose-600"></span>
                                            Crítico
                                        </span>
                                    @elseif ($ingredient->stock_status === 'warning')
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                            <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                            Bajo
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                            <span class="w-2 h-2 rounded-full bg-emerald-600"></span>
                                            OK
                                        </span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button wire:click="openPurchaseModal({{ $ingredient->id }})"
                                                class="px-2.5 py-1.5 rounded-lg bg-emerald-50 hover:bg-emerald-600 text-emerald-800 hover:text-white border border-emerald-200 text-xs font-semibold active:scale-95 transition cursor-pointer">
                                            + Entrada
                                        </button>
                                        <button wire:click="openWasteModal({{ $ingredient->id }})"
                                                class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white border border-rose-200 text-xs font-semibold active:scale-95 transition cursor-pointer">
                                            &minus; Merma
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-stone-400">
                                    No se encontraron insumos con los filtros aplicados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- SECCIÓN 3: Kardex Filtrable --}}
    <section class="space-y-4">
        <div class="flex flex-col md:flex-row md:items-end justify-between gap-3">
            <div>
                <h2 class="text-lg font-extrabold text-stone-900 dark:text-stone-100">Kardex — Historial de Movimientos</h2>
                <p class="text-xs text-stone-500 dark:text-stone-400">Últimos 30 movimientos filtrables en tiempo real (auto-actualización cada 10s).</p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5">
                <select wire:model.live="movementTypeFilter"
                        class="px-3.5 py-2 rounded-xl bg-white dark:bg-[#121110] border border-stone-300 dark:border-stone-700 text-xs sm:text-sm font-semibold text-stone-700 dark:text-stone-200">
                    <option value="all">Todos los tipos</option>
                    <option value="sale">Ventas (sale)</option>
                    <option value="purchase">Compras (purchase)</option>
                    <option value="adjustment">Devoluciones (adjustment)</option>
                    <option value="waste">Mermas (waste)</option>
                </select>

                <select wire:model.live="movementIngredientFilter"
                        class="px-3.5 py-2 rounded-xl bg-white dark:bg-[#121110] border border-stone-300 dark:border-stone-700 text-xs sm:text-sm font-semibold text-stone-700 dark:text-stone-200">
                    <option value="">Todos los ingredientes</option>
                    @foreach ($allIngredients as $ingOption)
                        <option value="{{ $ingOption->id }}">{{ $ingOption->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="bg-white dark:bg-[#181614] rounded-2xl border border-stone-200/80 dark:border-[#292522] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 dark:divide-[#292522] text-sm">
                    <thead class="bg-[#F7F5F2] dark:bg-[#121110] text-xs uppercase tracking-wider text-stone-500 dark:text-stone-400 font-bold">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Fecha / Hora</th>
                            <th class="px-5 py-3.5 text-left">Insumo</th>
                            <th class="px-5 py-3.5 text-center">Tipo</th>
                            <th class="px-5 py-3.5 text-right">Cantidad</th>
                            <th class="px-5 py-3.5 text-right">Stock Resultante</th>
                            <th class="px-5 py-3.5 text-right">Costo Est.</th>
                            <th class="px-5 py-3.5 text-left">Motivo</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse ($movements as $mov)
                            @php
                                $estimatedCost = abs((float) $mov->quantity) * (float) ($mov->ingredient?->unit_cost ?? 0);
                                $typeLabel = match ($mov->type) {
                                    'sale' => 'Venta',
                                    'purchase' => 'Compra',
                                    'waste' => 'Merma',
                                    default => 'Devolución',
                                };
                                $typeClasses = match ($mov->type) {
                                    'sale' => 'bg-stone-100 text-stone-700 border border-stone-200',
                                    'purchase' => 'bg-emerald-50 text-emerald-700 border border-emerald-200',
                                    'waste' => 'bg-rose-50 text-rose-700 border border-rose-200',
                                    default => 'bg-amber-50 text-amber-800 border border-amber-200',
                                };
                            @endphp
                            <tr class="hover:bg-[#F7F5F2] dark:hover:bg-white/5">
                                <td class="px-5 py-3 text-xs font-mono text-stone-500 dark:text-stone-400 whitespace-nowrap">
                                    {{ $mov->created_at->format('d/m/Y H:i:s') }}
                                </td>
                                <td class="px-5 py-3 font-bold text-stone-900 dark:text-stone-100">
                                    {{ $mov->ingredient?->name }}
                                </td>
                                <td class="px-5 py-3 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $typeClasses }}">
                                        {{ $typeLabel }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-right font-mono font-bold tabular-nums whitespace-nowrap {{ (float) $mov->quantity < 0 ? 'text-rose-600 dark:text-rose-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                    {{ (float) $mov->quantity > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format((float) $mov->quantity, 2, '.', ','), '0'), '.') }} {{ $mov->ingredient?->unit }}
                                </td>
                                <td class="px-5 py-3 text-right font-mono font-bold tabular-nums text-stone-800 dark:text-stone-200 whitespace-nowrap">
                                    {{ rtrim(rtrim(number_format((float) $mov->stock_after, 2, '.', ','), '0'), '.') }} {{ $mov->ingredient?->unit }}
                                </td>
                                <td class="px-5 py-3 text-right font-mono tabular-nums font-semibold text-stone-700 dark:text-stone-300 whitespace-nowrap">
                                    {{ $settings->formatMoney($estimatedCost) }}
                                </td>
                                <td class="px-5 py-3 text-xs text-stone-600 dark:text-stone-400">
                                    {{ $mov->reason ?? ($mov->order ? "Orden #{$mov->order->id}" : '—') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-10 text-center text-stone-400">
                                    No hay movimientos que coincidan con los filtros seleccionados.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    {{-- MODAL 1: + Entrada de Stock (Compra) --}}
    @if ($showPurchaseModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/65 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-stone-900 dark:bg-[#121110] text-white border-b border-stone-200 dark:border-[#292522] flex items-center justify-between">
                    <h2 class="text-lg font-bold">+ Entrada de Stock (Compra)</h2>
                    <button wire:click="closePurchaseModal" class="text-stone-400 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <form wire:submit="savePurchase" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Insumo</label>
                        <select wire:model.live="purchaseIngredientId"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-semibold focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                            @foreach ($allIngredients as $ing)
                                <option value="{{ $ing->id }}" class="bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100">
                                    {{ $ing->name }} ({{ rtrim(rtrim(number_format((float) $ing->current_stock, 2, '.', ''), '0'), '.') }} {{ $ing->unit }})
                                </option>
                            @endforeach
                        </select>
                        @error('purchaseIngredientId') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Cantidad</label>
                            <input type="number" step="0.01" min="0.01" wire:model="purchaseQuantity" placeholder="Ej: 20"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm font-mono font-bold focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                            @error('purchaseQuantity') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Costo Unit. (opc.)</label>
                            <input type="number" step="0.01" min="0.01" wire:model="purchaseUnitCost" placeholder="COP"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm font-mono font-bold focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                            @error('purchaseUnitCost') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Motivo / Factura</label>
                        <input type="text" wire:model="purchaseReason" placeholder="Ej: Compra factura #1024"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button type="button" wire:click="closePurchaseModal"
                                class="px-4 py-2.5 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 dark:bg-stone-800 dark:hover:bg-stone-700 dark:text-stone-200 font-semibold text-sm transition cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                            Registrar Entrada
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL 2: - Merma Manual --}}
    @if ($showWasteModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/65 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-stone-900 dark:bg-[#121110] text-white border-b border-stone-200 dark:border-[#292522] flex items-center justify-between">
                    <h2 class="text-lg font-bold text-rose-400">&minus; Registrar Merma Manual</h2>
                    <button wire:click="closeWasteModal" class="text-stone-400 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <form wire:submit="saveManualWaste" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Insumo</label>
                        <select wire:model="wasteIngredientId"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-semibold focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                            @foreach ($allIngredients as $ing)
                                <option value="{{ $ing->id }}" class="bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100">
                                    {{ $ing->name }} ({{ rtrim(rtrim(number_format((float) $ing->current_stock, 2, '.', ''), '0'), '.') }} {{ $ing->unit }})
                                </option>
                            @endforeach
                        </select>
                        @error('wasteIngredientId') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Cantidad perdida</label>
                        <input type="number" step="0.01" min="0.01" wire:model="wasteQuantity" placeholder="Ej: 100"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm font-mono font-bold focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                        @error('wasteQuantity') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Motivo (obligatorio)</label>
                        <input type="text" wire:model="wasteReason" placeholder="Ej: Producto vencido, caída en cocina..."
                               class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                        @error('wasteReason') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button type="button" wire:click="closeWasteModal"
                                class="px-4 py-2.5 rounded-xl bg-stone-100 hover:bg-stone-200 text-stone-700 dark:bg-stone-800 dark:hover:bg-stone-700 dark:text-stone-200 font-semibold text-sm transition cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                            Registrar Merma
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

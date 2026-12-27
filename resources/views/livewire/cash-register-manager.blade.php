@php
    $logoUrl = $settings->logoUrl();
@endphp
<div class="space-y-8">
    {{-- ENCABEZADO HERO DE CAJA (Identidad unificada con Carta Digital y Salón) --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#121417] via-[#1A1D24] to-[#121417] text-white border border-stone-800/90 shadow-xl p-5 sm:p-7">
        <div class="pointer-events-none absolute -top-24 -right-24 w-64 h-64 rounded-full bg-orange-600/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 w-56 h-56 rounded-full bg-amber-500/10 blur-3xl"></div>

        <div class="relative flex flex-col md:flex-row md:items-center md:justify-between gap-5">
            <div class="flex items-start sm:items-center gap-4">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $settings->business_name }}"
                         class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl object-cover ring-2 ring-white/10 shadow-lg shrink-0 bg-white/5">
                @else
                    <div class="w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-gradient-to-br from-orange-500 to-amber-600 text-white font-extrabold text-xl flex items-center justify-center shadow-lg shadow-orange-600/30 shrink-0">
                        {{ mb_strtoupper(mb_substr($settings->business_name, 0, 2)) }}
                    </div>
                @endif

                <div class="space-y-1.5">
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-500/15 border border-orange-500/30 text-orange-300 text-[11px] font-bold uppercase tracking-wider">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-400"></span>
                        Control de Caja
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
                        Turnos y Arqueo
                    </h1>
                    <p class="text-xs sm:text-sm text-stone-400 max-w-md">
                        Apertura de turno, salidas menores y cierre ciego de efectivo.
                    </p>
                </div>
            </div>

            <div class="flex flex-col items-start md:items-end gap-2 shrink-0">
                @if ($openShift)
                    <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-emerald-500/15 border border-emerald-500/35 text-emerald-300 text-xs sm:text-sm font-bold shadow-sm">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-400 animate-pulse"></span>
                        Turno Abierto
                    </span>
                    <div class="text-xs font-mono text-stone-400 md:text-right">
                        Turno #{{ $openShift->id }} &middot; {{ $openShift->openedBy?->name ?? 'Usuario' }} &middot; {{ $openShift->opened_at->format('h:i A') }}
                    </div>
                @else
                    <span class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-300 text-xs sm:text-sm font-bold shadow-sm">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-400"></span>
                        Caja Cerrada
                    </span>
                    <div class="text-xs font-mono text-stone-400 md:text-right">
                        Abre un turno para habilitar cobros
                    </div>
                @endif
            </div>
        </div>
    </section>

    @if ($feedbackMessage)
        <div class="px-4 py-3 rounded-2xl text-sm font-semibold flex items-center justify-between gap-3 {{ $feedbackTone === 'warning' ? 'bg-amber-50 dark:bg-amber-950/60 border border-amber-300 dark:border-amber-700 text-amber-950 dark:text-amber-200' : 'bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-300 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200' }}">
            <span>&#10003; {{ $feedbackMessage }}</span>
            <button wire:click="$set('feedbackMessage', null)" class="font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    {{-- ESTADO 1: CAJA CERRADA --}}
    @if (! $openShift)
        <div class="max-w-xl mx-auto bg-white dark:bg-[#181B20] rounded-2xl border border-stone-200/80 dark:border-stone-800 shadow-sm overflow-hidden">
            <div class="px-6 py-5 bg-[#121417] text-white flex items-center justify-between">
                <div>
                    <div class="text-[11px] font-bold uppercase tracking-wider text-orange-400">Inicio de Jornada</div>
                    <h2 class="text-lg font-bold mt-0.5">Abrir Turno de Caja</h2>
                </div>
                <span class="w-10 h-10 rounded-xl bg-orange-600/20 border border-orange-500/30 text-orange-400 flex items-center justify-center font-mono font-bold text-lg">
                    $
                </span>
            </div>

            <form wire:submit="openShift" class="p-6 space-y-5">
                <p class="text-xs text-stone-500 dark:text-stone-400">
                    Declara el dinero base en efectivo disponible en gaveta para dar vueltas. Hasta abrir turno, los meseros pueden tomar pedidos pero no se podrán cobrar mesas.
                </p>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">
                        Base inicial en efectivo ({{ $settings->currency_code }})
                    </label>
                    <input type="number" step="500" min="0" wire:model="openingAmount" placeholder="Ej: 100000" autofocus
                           class="w-full px-4 py-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121418] text-stone-900 dark:text-stone-100 text-lg font-mono font-bold tabular-nums focus:outline-none focus:ring-2 focus:ring-orange-500">
                    @error('openingAmount') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">
                        Notas de apertura (opcional)
                    </label>
                    <input type="text" wire:model="openingNotes" placeholder="Ej: Turno tarde - billetes de $2.000 y monedas"
                           class="w-full px-4 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121418] text-stone-900 dark:text-stone-100 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>

                <button type="submit"
                        class="w-full px-5 py-3.5 rounded-xl bg-orange-600 hover:bg-orange-700 active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                    Abrir Turno de Caja
                </button>
            </form>
        </div>
    @else
        {{-- ESTADO 2: TURNO ABIERTO --}}
        <section class="space-y-5">
            {{-- Cabecera del Turno Actual --}}
            <div class="bg-white dark:bg-[#181B20] rounded-2xl border border-stone-200/80 dark:border-stone-800 shadow-sm p-5 sm:p-6 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                <div class="flex flex-wrap items-center gap-6">
                    <div>
                        <div class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Responsable Apertura</div>
                        <div class="text-base font-bold text-stone-900 dark:text-stone-100 mt-0.5">{{ $openShift->openedBy?->name ?? 'Usuario' }}</div>
                        <div class="text-xs font-mono text-stone-500 dark:text-stone-400">{{ $openShift->opened_at->format('d/m/Y h:i A') }}</div>
                    </div>

                    <div class="sm:pl-6 sm:border-l sm:border-stone-200 dark:sm:border-stone-800">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Base Inicial en Efectivo</div>
                        <div class="text-2xl font-bold font-mono tabular-nums text-stone-900 dark:text-stone-100 mt-0.5">
                            {{ $settings->formatMoney($openShift->opening_amount) }}
                        </div>
                        @if ($openShift->opening_notes)
                            <div class="text-xs italic text-stone-500 dark:text-stone-400 mt-0.5">{{ $openShift->opening_notes }}</div>
                        @endif
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    <button type="button" wire:click="openMovementModal('outflow')"
                            class="px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 active:scale-95 text-white font-semibold text-xs sm:text-sm shadow-sm transition cursor-pointer">
                        &minus; Registrar Salida / Gasto
                    </button>
                    <button type="button" wire:click="openMovementModal('inflow')"
                            class="px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-semibold text-xs sm:text-sm shadow-sm transition cursor-pointer">
                        + Registrar Entrada
                    </button>
                    <button type="button" wire:click="openCloseModal"
                            class="px-4 py-2.5 rounded-xl bg-stone-900 dark:bg-orange-600 hover:bg-stone-800 dark:hover:bg-orange-700 active:scale-95 text-white font-semibold text-xs sm:text-sm shadow-sm transition cursor-pointer">
                        Cerrar Turno (Arqueo Ciego)
                    </button>
                </div>
            </div>

            {{-- Visibilidad Diferenciada: Admin ve resumen en vivo; Cajero opera en modo arqueo ciego --}}
            @if ($isAdmin && $liveTotals)
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-3.5">
                    <div class="p-4 rounded-2xl bg-[#121417] text-white shadow-sm col-span-2 sm:col-span-1">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-orange-400">Efectivo Esperado</div>
                        <div class="mt-1.5 text-2xl font-bold font-mono tabular-nums">{{ $settings->formatMoney($liveTotals['expected_cash']) }}</div>
                        <div class="text-[11px] text-stone-400 mt-0.5">Base + Efec. + Entr. &minus; Sal.</div>
                    </div>

                    <div class="p-4 rounded-2xl bg-white dark:bg-[#181B20] border border-stone-200/80 dark:border-stone-800 shadow-sm">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">Ventas Efectivo</div>
                        <div class="mt-1.5 text-xl font-bold font-mono tabular-nums text-emerald-700 dark:text-emerald-400">{{ $settings->formatMoney($liveTotals['sales_cash']) }}</div>
                        <div class="text-[11px] text-stone-400 mt-0.5 font-mono">{{ $liveTotals['orders_count'] }} orden(es)</div>
                    </div>

                    <div class="p-4 rounded-2xl bg-white dark:bg-[#181B20] border border-stone-200/80 dark:border-stone-800 shadow-sm">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">Ventas Nequi</div>
                        <div class="mt-1.5 text-xl font-bold font-mono tabular-nums text-stone-900 dark:text-stone-100">{{ $settings->formatMoney($liveTotals['sales_nequi']) }}</div>
                        <div class="text-[11px] text-stone-400 mt-0.5">Transferencias</div>
                    </div>

                    <div class="p-4 rounded-2xl bg-white dark:bg-[#181B20] border border-stone-200/80 dark:border-stone-800 shadow-sm">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">Ventas Daviplata</div>
                        <div class="mt-1.5 text-xl font-bold font-mono tabular-nums text-stone-900 dark:text-stone-100">{{ $settings->formatMoney($liveTotals['sales_daviplata']) }}</div>
                        <div class="text-[11px] text-stone-400 mt-0.5">Transferencias</div>
                    </div>

                    <div class="p-4 rounded-2xl bg-white dark:bg-[#181B20] border border-stone-200/80 dark:border-stone-800 shadow-sm">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">Ventas Datáfono</div>
                        <div class="mt-1.5 text-xl font-bold font-mono tabular-nums text-stone-900 dark:text-stone-100">{{ $settings->formatMoney($liveTotals['sales_card']) }}</div>
                        <div class="text-[11px] text-stone-400 mt-0.5">Tarjetas</div>
                    </div>
                </div>
            @else
                <div class="px-5 py-4 rounded-2xl bg-white dark:bg-[#181B20] border border-stone-200/80 dark:border-stone-800 text-xs sm:text-sm text-stone-600 dark:text-stone-400 flex items-center gap-3">
                    <span class="w-2.5 h-2.5 rounded-full bg-orange-500 shrink-0"></span>
                    <span>
                        <strong class="text-stone-900 dark:text-stone-100">Modo Arqueo Ciego activo:</strong>
                        registra todas las salidas y entradas de efectivo menor durante tu turno. Al cerrar, cuenta el dinero físico en gaveta e ingresa el valor contado.
                    </span>
                </div>
            @endif

            {{-- MONITOREO EN 2 PESTAÑAS: INGRESOS (VENTAS) VS. EGRESOS (COMPRAS Y SALIDAS) --}}
            <div class="bg-white dark:bg-[#181B20] rounded-2xl border border-stone-200/80 dark:border-stone-800 shadow-sm overflow-hidden">
                {{-- Barra de Pestañas --}}
                <div class="px-4 sm:px-5 pt-4 pb-3 border-b border-stone-200 dark:border-stone-800 bg-[#FAF9F6] dark:bg-[#121418] flex flex-wrap items-center justify-between gap-3">
                    <div class="inline-flex items-center gap-1.5 p-1 rounded-xl bg-white dark:bg-[#181B20] border border-stone-200 dark:border-stone-800 shadow-xs">
                        <button type="button"
                                wire:click="setActiveTab('sales')"
                                class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-bold transition cursor-pointer {{ $activeTab === 'sales' ? 'bg-gradient-to-r from-orange-600 to-amber-600 text-white shadow-sm' : 'text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/5' }}">
                            <span>💰 Ventas del Turno</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold tabular-nums {{ $activeTab === 'sales' ? 'bg-white/20 text-white' : 'bg-stone-100 dark:bg-[#121418] text-stone-500 dark:text-stone-400' }}">
                                {{ $shiftSalesCount }}
                            </span>
                        </button>

                        <button type="button"
                                wire:click="setActiveTab('movements')"
                                class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-2 rounded-lg text-xs sm:text-sm font-bold transition cursor-pointer {{ $activeTab === 'movements' ? 'bg-gradient-to-r from-orange-600 to-amber-600 text-white shadow-sm' : 'text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/5' }}">
                            <span>🛒 Compras y Salidas</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold tabular-nums {{ $activeTab === 'movements' ? 'bg-white/20 text-white' : 'bg-stone-100 dark:bg-[#121418] text-stone-500 dark:text-stone-400' }}">
                                {{ $shiftMovements->count() }}
                            </span>
                        </button>
                    </div>

                    @if ($activeTab === 'movements')
                        <div class="flex items-center gap-2">
                            <button type="button" wire:click="openMovementModal('outflow')"
                                    class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 active:scale-95 text-white font-semibold text-xs transition cursor-pointer">
                                &minus; Salida / Compra
                            </button>
                            <button type="button" wire:click="openMovementModal('inflow')"
                                    class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-semibold text-xs transition cursor-pointer">
                                + Entrada
                            </button>
                        </div>
                    @endif
                </div>

                @if ($activeTab === 'sales')
                    {{-- PESTAÑA 1: VENTAS DEL TURNO --}}
                    <div class="p-4 sm:p-5 space-y-4 border-b border-stone-200 dark:border-stone-800">
                        {{-- Buscador por referencia / #orden + pills por método de pago --}}
                        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                            <div class="relative flex-1 max-w-md">
                                <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z" />
                                </svg>
                                <input type="text"
                                       wire:model.live.debounce.200ms="salesSearch"
                                       placeholder="Buscar por Ref. 6 dígitos o #orden..."
                                       class="w-full pl-10 pr-9 py-2 rounded-xl bg-stone-50 dark:bg-[#121418] border border-stone-200 dark:border-stone-700 text-stone-900 dark:text-stone-100 placeholder:text-stone-400 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                                @if (trim($salesSearch) !== '')
                                    <button type="button"
                                            wire:click="$set('salesSearch', '')"
                                            title="Limpiar búsqueda"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-lg bg-stone-200 dark:bg-stone-700 text-stone-600 dark:text-stone-200 flex items-center justify-center text-xs font-bold cursor-pointer">
                                        &#10005;
                                    </button>
                                @endif
                            </div>

                            <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar whitespace-nowrap">
                                @php
                                    $methodFilters = [
                                        'all' => ['label' => 'Todos', 'icon' => '✨'],
                                        'Efectivo' => ['label' => 'Efectivo', 'icon' => '💵'],
                                        'Nequi' => ['label' => 'Nequi', 'icon' => '📱'],
                                        'Daviplata' => ['label' => 'Daviplata', 'icon' => '📲'],
                                        'Datáfono' => ['label' => 'Datáfono', 'icon' => '💳'],
                                        'Pago Mixto' => ['label' => 'Mixto', 'icon' => '🔀'],
                                    ];
                                @endphp
                                @foreach ($methodFilters as $key => $meta)
                                    <button type="button"
                                            wire:click="setSalesMethodFilter('{{ $key }}')"
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full text-xs font-bold whitespace-nowrap transition cursor-pointer {{ $salesMethodFilter === $key ? 'bg-orange-600 text-white shadow-xs' : 'bg-stone-100 dark:bg-[#121418] text-stone-600 dark:text-stone-300 border border-stone-200/80 dark:border-stone-800 hover:border-orange-500/50' }}">
                                        <span class="text-xs leading-none">{{ $meta['icon'] }}</span>
                                        <span>{{ $meta['label'] }}</span>
                                    </button>
                                @endforeach
                            </div>
                        </div>

                        {{-- Desglose rápido por método (SOLO ADMIN para respetar Arqueo Ciego) --}}
                        @if ($isAdmin && $liveTotals)
                            <div class="flex flex-wrap items-center gap-2 pt-1">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/70 text-emerald-800 dark:text-emerald-300 text-xs font-mono font-bold tabular-nums">
                                    <span>💵</span>
                                    <span>{{ $settings->formatMoney($liveTotals['sales_cash']) }}</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/70 text-sky-800 dark:text-sky-300 text-xs font-mono font-bold tabular-nums">
                                    <span>📱 Nequi:</span>
                                    <span>{{ $settings->formatMoney($liveTotals['sales_nequi']) }}</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800/70 text-rose-800 dark:text-rose-300 text-xs font-mono font-bold tabular-nums">
                                    <span>📲 Daviplata:</span>
                                    <span>{{ $settings->formatMoney($liveTotals['sales_daviplata']) }}</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/70 text-amber-800 dark:text-amber-300 text-xs font-mono font-bold tabular-nums">
                                    <span>💳 Datáfono:</span>
                                    <span>{{ $settings->formatMoney($liveTotals['sales_card']) }}</span>
                                </span>
                            </div>
                        @endif
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-stone-200 dark:divide-stone-800 text-sm">
                            <thead class="bg-[#FAF9F6] dark:bg-[#121418] text-xs uppercase tracking-wider text-stone-500 dark:text-stone-400 font-bold">
                                <tr>
                                    <th class="px-5 py-3 text-left">Hora</th>
                                    <th class="px-5 py-3 text-left">Orden / Mesa</th>
                                    <th class="px-5 py-3 text-left">Método</th>
                                    <th class="px-5 py-3 text-left">Referencia</th>
                                    <th class="px-5 py-3 text-left">Cobrado por</th>
                                    <th class="px-5 py-3 text-right">Monto</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100 dark:divide-stone-800/80">
                                @forelse ($shiftSales as $sale)
                                    @php
                                        $methodLabel = $sale->payment_method === 'mixto' ? 'Pago Mixto' : (string) $sale->payment_method;
                                        $methodIcon = \App\Support\MenuIcon::forPaymentMethod($methodLabel);
                                    @endphp
                                    <tr wire:key="shift-sale-{{ $sale->id }}" class="hover:bg-[#FAF9F6] dark:hover:bg-white/5">
                                        <td class="px-5 py-3 text-xs font-mono text-stone-500 dark:text-stone-400 whitespace-nowrap">
                                            {{ ($sale->paid_at ?? $sale->updated_at)?->format('H:i') }}
                                        </td>
                                        <td class="px-5 py-3 whitespace-nowrap">
                                            <span class="font-bold text-stone-900 dark:text-stone-100">{{ $sale->table_name }}</span>
                                            <span class="text-xs font-mono text-stone-400 ml-1">#{{ $sale->id }}</span>
                                        </td>
                                        <td class="px-5 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-stone-100 dark:bg-[#121418] text-stone-700 dark:text-stone-200 border border-stone-200/80 dark:border-stone-700">
                                                <span class="text-xs leading-none">{{ $methodIcon }}</span>
                                                <span>{{ $methodLabel }}</span>
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 whitespace-nowrap">
                                            @if (in_array($sale->payment_method, ['Pago Mixto', 'mixto'], true) && ! empty($sale->payment_details['splits']))
                                                <div class="flex flex-wrap gap-1.5">
                                                    @php $hasAnySplitRef = false; @endphp
                                                    @foreach ($sale->payment_details['splits'] as $split)
                                                        @if (! empty($split['reference']))
                                                            @php $hasAnySplitRef = true; @endphp
                                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md bg-sky-50 dark:bg-sky-950/60 border border-sky-200 dark:border-sky-800 text-sky-800 dark:text-sky-300 font-mono font-bold tracking-wider text-xs">
                                                                {{ $split['method'] }} · Ref: #{{ $split['reference'] }}
                                                            </span>
                                                        @endif
                                                    @endforeach
                                                    @if (! $hasAnySplitRef)
                                                        <span class="text-xs text-stone-400">—</span>
                                                    @endif
                                                </div>
                                            @elseif ($sale->reference)
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-md bg-sky-50 dark:bg-sky-950/60 border border-sky-200 dark:border-sky-800 text-sky-800 dark:text-sky-300 font-mono font-bold tracking-wider text-xs">
                                                    Ref: #{{ $sale->reference }}
                                                </span>
                                            @else
                                                <span class="text-xs text-stone-400">—</span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 text-xs text-stone-500 dark:text-stone-400 whitespace-nowrap">
                                            {{ $sale->user?->name ?? '—' }}
                                        </td>
                                        <td class="px-5 py-3 text-right font-mono font-bold tabular-nums text-stone-900 dark:text-stone-100 whitespace-nowrap">
                                            {{ $settings->formatMoney($sale->total) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-5 py-10 text-center space-y-2">
                                            <p class="text-stone-500 dark:text-stone-400 text-xs sm:text-sm font-medium">
                                                @if (trim($salesSearch) !== '' || $salesMethodFilter !== 'all')
                                                    No se encontraron ventas con ese filtro o referencia.
                                                @else
                                                    Aún no hay ventas cobradas en este turno.
                                                @endif
                                            </p>
                                            @if (trim($salesSearch) !== '' || $salesMethodFilter !== 'all')
                                                <button type="button" wire:click="clearSalesFilters"
                                                        class="px-3.5 py-1.5 rounded-lg bg-orange-600 hover:bg-orange-700 text-white text-xs font-bold cursor-pointer">
                                                    Limpiar filtros
                                                </button>
                                            @endif
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @else
                    {{-- PESTAÑA 2: COMPRAS Y SALIDAS MENORES DE CAJA --}}
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-stone-200 dark:divide-stone-800 text-sm">
                            <thead class="bg-[#FAF9F6] dark:bg-[#121418] text-xs uppercase tracking-wider text-stone-500 dark:text-stone-400 font-bold">
                                <tr>
                                    <th class="px-5 py-3 text-left">Hora</th>
                                    <th class="px-5 py-3 text-center">Tipo</th>
                                    <th class="px-5 py-3 text-left">Motivo / Descripción</th>
                                    <th class="px-5 py-3 text-left">Registrado por</th>
                                    <th class="px-5 py-3 text-right">Monto</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-stone-100 dark:divide-stone-800/80">
                                @forelse ($shiftMovements as $mov)
                                    <tr wire:key="shift-mov-{{ $mov->id }}" class="hover:bg-[#FAF9F6] dark:hover:bg-white/5">
                                        <td class="px-5 py-3 text-xs font-mono text-stone-500 dark:text-stone-400 whitespace-nowrap">
                                            {{ $mov->created_at->format('H:i') }}
                                        </td>
                                        <td class="px-5 py-3 text-center">
                                            @if ($mov->type === 'inflow')
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                                    Entrada
                                                </span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                                    Salida / Compra
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-5 py-3 font-medium text-stone-900 dark:text-stone-100">{{ $mov->reason }}</td>
                                        <td class="px-5 py-3 text-xs text-stone-500 dark:text-stone-400">{{ $mov->user?->name ?? '—' }}</td>
                                        <td class="px-5 py-3 text-right font-mono font-bold tabular-nums whitespace-nowrap {{ $mov->type === 'inflow' ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                            {{ $mov->type === 'inflow' ? '+' : '-' }}{{ $settings->formatMoney($mov->amount) }}
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-5 py-10 text-center text-stone-400 text-xs sm:text-sm">
                                            Sin compras ni salidas menores registradas en este turno.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    @endif

    {{-- SECCIÓN INFERIOR: HISTORIAL DE TURNOS Y AUDITORÍA (SOLO ADMIN) --}}
    @if ($isAdmin)
        <section class="space-y-3 pt-2">
            <div>
                <h2 class="text-lg font-extrabold text-stone-900 dark:text-stone-100">Historial de Turnos y Auditoría de Arqueos</h2>
                <p class="text-xs text-stone-500 dark:text-stone-400">Visible únicamente para administración. Revisa sobrantes, faltantes e imprime cierres 80mm.</p>
            </div>

            <div class="bg-white dark:bg-[#181B20] rounded-2xl border border-stone-200/80 dark:border-stone-800 shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 dark:divide-stone-800 text-sm">
                        <thead class="bg-[#FAF9F6] dark:bg-[#121418] text-xs uppercase tracking-wider text-stone-500 dark:text-stone-400 font-bold">
                            <tr>
                                <th class="px-5 py-3.5 text-left">Turno / Horario</th>
                                <th class="px-5 py-3.5 text-left">Responsable</th>
                                <th class="px-5 py-3.5 text-right">Total Ventas</th>
                                <th class="px-5 py-3.5 text-right">Efectivo Esperado</th>
                                <th class="px-5 py-3.5 text-right">Efectivo Declarado</th>
                                <th class="px-5 py-3.5 text-center">Diferencia</th>
                                <th class="px-5 py-3.5 text-right">Cierre</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 dark:divide-stone-800/80">
                            @forelse ($closedShifts as $shift)
                                @php
                                    $diff = (float) $shift->difference;
                                    $diffClass = $diff == 0.0
                                        ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800'
                                        : ($diff > 0
                                            ? 'bg-amber-50 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800'
                                            : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800');
                                @endphp
                                <tr class="hover:bg-[#FAF9F6] dark:hover:bg-white/5">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <div class="font-mono font-bold text-stone-900 dark:text-stone-100 text-xs">Turno #{{ $shift->id }}</div>
                                        <div class="text-[11px] font-mono text-stone-500 dark:text-stone-400">
                                            {{ $shift->opened_at->format('d/m H:i') }} &rarr; {{ $shift->closed_at?->format('d/m H:i') }}
                                        </div>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <div class="font-semibold text-stone-900 dark:text-stone-100 text-xs">{{ $shift->openedBy?->name }}</div>
                                        @if ($shift->closed_by_user_id && $shift->closed_by_user_id !== $shift->opened_by_user_id)
                                            <div class="text-[11px] text-stone-400">Cerró: {{ $shift->closedBy?->name }}</div>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono font-bold tabular-nums text-stone-900 dark:text-stone-100 whitespace-nowrap">
                                        {{ $settings->formatMoney($shift->totalSales()) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono tabular-nums text-stone-700 dark:text-stone-300 whitespace-nowrap">
                                        {{ $settings->formatMoney($shift->expected_cash) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono font-bold tabular-nums text-stone-900 dark:text-stone-100 whitespace-nowrap">
                                        {{ $settings->formatMoney($shift->declared_cash) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-center whitespace-nowrap">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-mono font-bold tabular-nums border {{ $diffClass }}">
                                            @if ($diff == 0.0)
                                                Cuadró ({{ $settings->formatMoney(0) }})
                                            @elseif ($diff > 0)
                                                +{{ $settings->formatMoney($diff) }}
                                            @else
                                                &minus;{{ $settings->formatMoney(abs($diff)) }}
                                            @endif
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <button type="button" wire:click="viewShiftReceipt({{ $shift->id }})"
                                                class="px-3 py-1.5 rounded-lg bg-stone-100 dark:bg-stone-800 hover:bg-stone-900 dark:hover:bg-orange-600 text-stone-700 dark:text-stone-200 hover:text-white text-xs font-semibold transition cursor-pointer">
                                            Ver / Imprimir 80mm
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-10 text-center text-stone-400">
                                        Aún no hay turnos cerrados en el historial.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    @endif

    {{-- MODAL 1: Registrar Entrada / Salida de Caja Menor --}}
    @if ($showMovementModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/65 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181B20] rounded-2xl shadow-2xl border border-stone-200 dark:border-stone-800 w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 text-white flex items-center justify-between {{ $movementType === 'inflow' ? 'bg-emerald-700' : 'bg-rose-700' }}">
                    <h2 class="text-lg font-bold">
                        {{ $movementType === 'inflow' ? '+ Registrar Entrada de Efectivo' : '− Registrar Salida / Gasto Menor' }}
                    </h2>
                    <button wire:click="closeMovementModal" class="text-white/70 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <form wire:submit="saveMovement" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">
                            Monto ({{ $settings->currency_code }})
                        </label>
                        <input type="number" step="100" min="100" wire:model="movementAmount" placeholder="Ej: 5000" autofocus
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121418] text-stone-900 dark:text-stone-100 text-lg font-mono font-bold tabular-nums focus:outline-none focus:ring-2 focus:ring-orange-500">
                        @error('movementAmount') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">
                            Motivo (obligatorio)
                        </label>
                        <input type="text" wire:model="movementReason"
                               placeholder="{{ $movementType === 'inflow' ? 'Ej: Sencillo para vueltas' : 'Ej: Compra bolsa de hielo, domicilio...' }}"
                               class="w-full px-4 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121418] text-stone-900 dark:text-stone-100 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                        @error('movementReason') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button type="button" wire:click="closeMovementModal"
                                class="px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-800 dark:text-stone-200 font-semibold text-sm cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl text-white font-semibold text-sm shadow-sm active:scale-95 transition cursor-pointer {{ $movementType === 'inflow' ? 'bg-emerald-600 hover:bg-emerald-700' : 'bg-rose-600 hover:bg-rose-700' }}">
                            Guardar Movimiento
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL 2: Cerrar Turno (Arqueo Ciego) --}}
    @if ($showCloseModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/65 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181B20] rounded-2xl shadow-2xl border border-stone-200 dark:border-stone-800 w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-[#121417] text-white flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold">Cerrar Turno (Arqueo Ciego)</h2>
                        <p class="text-xs text-stone-400">Cuenta físicamente el dinero en gaveta antes de confirmar.</p>
                    </div>
                    <button wire:click="closeCloseModal" class="text-stone-400 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <form wire:submit="confirmCloseShift" class="p-6 space-y-4">
                    @if ($openTablesWarningCount > 0)
                        <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/60 border border-amber-300 dark:border-amber-700 text-amber-950 dark:text-amber-200 text-xs font-bold">
                            &#9888;&#65039; Atención: Hay {{ $openTablesWarningCount }} mesa(s) abierta(s) sin cobrar. Si cierras ahora, esos cobros quedarán en el próximo turno.
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">
                            Efectivo físico contado en gaveta ({{ $settings->currency_code }})
                        </label>
                        <input type="number" step="100" min="0" wire:model="declaredCash" placeholder="Ej: 245000" autofocus
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121418] text-stone-900 dark:text-stone-100 text-xl font-mono font-bold tabular-nums focus:outline-none focus:ring-2 focus:ring-orange-500">
                        @error('declaredCash') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">
                            Observaciones de cierre (opcional)
                        </label>
                        <textarea rows="3" wire:model="closingNotes" placeholder="Novedades del turno, billetes dañados, comentarios..."
                                  class="w-full px-4 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121418] text-stone-900 dark:text-stone-100 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500"></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button type="button" wire:click="closeCloseModal"
                                class="px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-800 dark:text-stone-200 font-semibold text-sm cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                            Confirmar Cierre de Turno
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL 3: Ticket de Cierre 80mm (SOLO ADMIN) --}}
    @if ($showReceiptModal && $isAdmin && $receiptShift)
        @php
            $rDiff = (float) $receiptShift->difference;
            $rDiffLabel = $rDiff == 0.0
                ? 'CUADRÓ EXACTO'
                : ($rDiff > 0 ? 'SOBRANTE' : 'FALTANTE');
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/75 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181B20] rounded-2xl shadow-2xl border border-stone-200 dark:border-stone-800 w-full max-w-sm overflow-hidden">
                <div class="px-5 py-3 bg-[#121417] text-white flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-orange-400">Ticket de Cierre 80mm</span>
                    <button wire:click="closeReceiptModal" class="text-stone-400 hover:text-white text-xl leading-none cursor-pointer">&times;</button>
                </div>

                <div class="p-5 bg-[#F6F4EF] dark:bg-[#0F1115] max-h-[70vh] overflow-y-auto">
                    <div id="printable-shift-close" class="printable-ticket mx-auto bg-white border border-dashed border-stone-400 p-4 font-mono text-xs text-stone-950 space-y-3 shadow-xs">
                        <div class="text-center border-b-2 border-dashed border-stone-900 pb-2.5">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="{{ $settings->business_name }}" class="w-12 h-12 object-contain mx-auto mb-1.5 rounded-lg">
                            @endif
                            <div class="font-bold text-sm uppercase">{{ $settings->business_name }}</div>
                            <div class="font-bold text-sm mt-0.5">*** CIERRE DE CAJA ***</div>
                            <div class="text-[11px] mt-1">Turno #{{ $receiptShift->id }}</div>
                            <div class="text-[11px]">Abrió: {{ $receiptShift->openedBy?->name }} ({{ $receiptShift->opened_at->format('d/m H:i') }})</div>
                            <div class="text-[11px]">Cerró: {{ $receiptShift->closedBy?->name }} ({{ $receiptShift->closed_at?->format('d/m H:i') }})</div>
                        </div>

                        <div class="space-y-1 border-b border-dashed border-stone-400 pb-2.5">
                            <div class="font-bold uppercase text-[11px] mb-1">Desglose de Ventas</div>
                            <div class="flex justify-between"><span>Efectivo:</span><span class="tabular-nums font-bold">{{ $settings->formatMoney($receiptShift->sales_cash) }}</span></div>
                            <div class="flex justify-between"><span>Nequi:</span><span class="tabular-nums">{{ $settings->formatMoney($receiptShift->sales_nequi) }}</span></div>
                            <div class="flex justify-between"><span>Daviplata:</span><span class="tabular-nums">{{ $settings->formatMoney($receiptShift->sales_daviplata) }}</span></div>
                            <div class="flex justify-between"><span>Datáfono:</span><span class="tabular-nums">{{ $settings->formatMoney($receiptShift->sales_card) }}</span></div>
                            <div class="flex justify-between pt-1 border-t border-dotted border-stone-300 font-bold">
                                <span>TOTAL VENTAS:</span>
                                <span class="tabular-nums">{{ $settings->formatMoney($receiptShift->totalSales()) }}</span>
                            </div>
                        </div>

                        <div class="space-y-1 border-b border-dashed border-stone-400 pb-2.5">
                            <div class="font-bold uppercase text-[11px] mb-1">Arqueo de Efectivo</div>
                            <div class="flex justify-between"><span>(+) Base Inicial:</span><span class="tabular-nums">{{ $settings->formatMoney($receiptShift->opening_amount) }}</span></div>
                            <div class="flex justify-between"><span>(+) Ventas Efectivo:</span><span class="tabular-nums">{{ $settings->formatMoney($receiptShift->sales_cash) }}</span></div>
                            <div class="flex justify-between"><span>(+) Entradas Caja:</span><span class="tabular-nums">{{ $settings->formatMoney($receiptShift->total_inflows) }}</span></div>
                            <div class="flex justify-between"><span>(&minus;) Salidas / Gastos:</span><span class="tabular-nums">{{ $settings->formatMoney($receiptShift->total_outflows) }}</span></div>
                            <div class="flex justify-between pt-1 border-t border-dotted border-stone-400 font-bold">
                                <span>ESPERADO GAVETA:</span>
                                <span class="tabular-nums">{{ $settings->formatMoney($receiptShift->expected_cash) }}</span>
                            </div>
                            <div class="flex justify-between font-bold">
                                <span>DECLARADO FÍSICO:</span>
                                <span class="tabular-nums">{{ $settings->formatMoney($receiptShift->declared_cash) }}</span>
                            </div>
                        </div>

                        <div class="text-center py-1.5 rounded font-bold {{ $rDiff == 0.0 ? 'bg-emerald-100 text-emerald-900' : ($rDiff > 0 ? 'bg-amber-100 text-amber-900' : 'bg-rose-100 text-rose-900') }}">
                            <div>{{ $rDiffLabel }}</div>
                            <div class="text-sm tabular-nums">
                                @if ($rDiff == 0.0)
                                    {{ $settings->formatMoney(0) }}
                                @elseif ($rDiff > 0)
                                    +{{ $settings->formatMoney($rDiff) }}
                                @else
                                    -{{ $settings->formatMoney(abs($rDiff)) }}
                                @endif
                            </div>
                        </div>

                        @if ($receiptShift->orders && $receiptShift->orders->isNotEmpty())
                            <div class="space-y-1 border-t border-dashed border-stone-400 pt-2">
                                <div class="font-bold uppercase text-[11px]">Referencias Digitales</div>
                                @foreach ($receiptShift->orders as $rOrder)
                                    <div class="flex justify-between gap-2 text-[11px]">
                                        <span class="truncate">#{{ $rOrder->id }} {{ $rOrder->payment_method }}</span>
                                        <span class="font-bold whitespace-nowrap">Ref: #{{ $rOrder->reference }}</span>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if ($receiptShift->closing_notes)
                            <div class="text-[11px] border-t border-dashed border-stone-400 pt-2">
                                <span class="font-bold">Obs:</span> {{ $receiptShift->closing_notes }}
                            </div>
                        @endif

                        <div class="border-t-2 border-dashed border-stone-900 pt-2 text-center text-[11px] font-bold">
                            --- FIN DE CIERRE ---
                        </div>
                    </div>
                </div>

                <div class="px-5 py-4 bg-[#FAF9F6] dark:bg-[#121418] border-t border-stone-200 dark:border-stone-800 flex items-center gap-2.5">
                    <button type="button" onclick="window.print()"
                            class="flex-1 px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-900 dark:text-stone-100 font-semibold text-sm cursor-pointer">
                        Imprimir 80mm
                    </button>
                    <button type="button" wire:click="closeReceiptModal"
                            class="flex-1 px-4 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 text-white font-semibold text-sm cursor-pointer">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

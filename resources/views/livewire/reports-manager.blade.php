@php
    $logoUrl = $settings->logoUrl();
    $presets = [
        'today' => 'Hoy',
        'yesterday' => 'Ayer',
        'week' => 'Últimos 7 días',
        'month' => 'Este mes',
        'custom' => 'Personalizado',
    ];
@endphp
<div class="space-y-6">
    {{-- ENCABEZADO HERO UNIFICADO ("BRASA & CARBÓN") + ACCIONES DE EXPORTACIÓN Y BACKUP --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#121417] via-[#1A1D24] to-[#121417] text-white border border-stone-800/90 shadow-xl p-5 sm:p-7">
        <div class="pointer-events-none absolute -top-24 -right-24 w-64 h-64 rounded-full bg-orange-600/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 w-56 h-56 rounded-full bg-amber-500/10 blur-3xl"></div>

        <div class="relative flex flex-col lg:flex-row lg:items-center lg:justify-between gap-5">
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
                        Gerencia &middot; Solo Admin
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
                        Reportes y Respaldos
                    </h1>
                    <p class="text-xs sm:text-sm text-stone-400 max-w-lg">
                        Ingresos, egresos de caja, métodos de pago, ranking de platos y respaldo completo en un clic.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button type="button"
                        wire:click="exportSalesCsv"
                        class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/15 border border-white/15 active:scale-95 text-white font-semibold text-xs sm:text-sm transition cursor-pointer">
                    <span>📥</span>
                    <span>Exportar CSV</span>
                </button>

                <a href="{{ route('reports.backup') }}"
                   class="inline-flex items-center justify-center gap-2 px-4 sm:px-5 py-2.5 rounded-xl bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-500 hover:to-amber-500 active:scale-95 text-white font-bold text-xs sm:text-sm shadow-lg shadow-orange-600/25 transition">
                    <span>💾</span>
                    <span>Descargar Backup DB</span>
                </a>
            </div>
        </div>
    </section>

    {{-- BARRA DE FILTROS DE FECHA (PRESETS 1 CLIC + RANGO PERSONALIZADO) --}}
    <section class="bg-white dark:bg-[#181B20] rounded-2xl border border-stone-200/80 dark:border-stone-800 shadow-sm p-4 sm:p-5 flex flex-col xl:flex-row xl:items-center xl:justify-between gap-4">
        <div class="flex items-center gap-1.5 overflow-x-auto no-scrollbar whitespace-nowrap">
            @foreach ($presets as $key => $label)
                <button type="button"
                        wire:click="setPreset('{{ $key }}')"
                        class="px-3.5 py-2 rounded-xl text-xs sm:text-sm font-bold transition cursor-pointer {{ $preset === $key ? 'bg-orange-600 text-white shadow-sm shadow-orange-600/25' : 'bg-stone-100 dark:bg-[#121418] text-stone-700 dark:text-stone-300 border border-stone-200/80 dark:border-stone-800 hover:border-orange-500/50' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
            <div class="flex items-center gap-2">
                <label for="report-start-date" class="text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">Desde</label>
                <input id="report-start-date"
                       type="date"
                       wire:model.live="startDate"
                       class="px-3 py-2 rounded-xl border border-stone-200 dark:border-stone-700 bg-[#FAF9F6] dark:bg-[#121418] text-stone-900 dark:text-stone-100 font-mono text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
            </div>

            <div class="flex items-center gap-2">
                <label for="report-end-date" class="text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">Hasta</label>
                <input id="report-end-date"
                       type="date"
                       wire:model.live="endDate"
                       class="px-3 py-2 rounded-xl border border-stone-200 dark:border-stone-700 bg-[#FAF9F6] dark:bg-[#121418] text-stone-900 dark:text-stone-100 font-mono text-xs sm:text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
            </div>

            <span class="hidden sm:inline-flex items-center px-3 py-1.5 rounded-full bg-stone-100 dark:bg-[#121418] text-stone-500 dark:text-stone-400 text-[11px] font-mono">
                {{ $rangeFrom->format('d/m/Y') }} &rarr; {{ $rangeTo->format('d/m/Y') }}
            </span>
        </div>
    </section>

    {{-- A. TARJETAS KPI PRINCIPALES (4 TARJETAS RESPONSIVE) --}}
    <section class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">
        {{-- KPI 1: Ventas Brutas --}}
        <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-[#181B20] border border-stone-200/80 dark:border-stone-800 shadow-sm space-y-1.5">
            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">
                Ventas Brutas (Ingresos)
            </div>
            <div class="text-xl sm:text-2xl font-mono font-bold tabular-nums text-stone-900 dark:text-white leading-tight">
                {{ $settings->formatMoney($grossSales) }}
            </div>
            <div class="text-[11px] text-emerald-600 dark:text-emerald-400 font-semibold">
                Órdenes cobradas en el periodo
            </div>
        </div>

        {{-- KPI 2: Compras y Salidas --}}
        <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-[#181B20] border border-stone-200/80 dark:border-stone-800 shadow-sm space-y-1.5">
            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">
                Compras y Salidas (Egresos)
            </div>
            <div class="text-xl sm:text-2xl font-mono font-bold tabular-nums text-rose-600 dark:text-rose-400 leading-tight">
                {{ $settings->formatMoney($totalExpenses) }}
            </div>
            <div class="text-[11px] text-stone-500 dark:text-stone-400">
                Salidas menores registradas en caja
            </div>
        </div>

        {{-- KPI 3: Flujo Neto --}}
        <div class="p-4 sm:p-5 rounded-2xl border shadow-sm space-y-1.5 {{ $netFlow >= 0 ? 'bg-emerald-50/60 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800/70' : 'bg-rose-50/60 dark:bg-rose-950/30 border-rose-200 dark:border-rose-800/70' }}">
            <div class="text-[11px] font-bold uppercase tracking-wider {{ $netFlow >= 0 ? 'text-emerald-800 dark:text-emerald-300' : 'text-rose-800 dark:text-rose-300' }}">
                Flujo Neto (Ingresos &minus; Egresos)
            </div>
            <div class="text-xl sm:text-2xl font-mono font-bold tabular-nums leading-tight {{ $netFlow >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                {{ $netFlow < 0 ? '-' . $settings->formatMoney(abs($netFlow)) : $settings->formatMoney($netFlow) }}
            </div>
            <div class="text-[11px] {{ $netFlow >= 0 ? 'text-emerald-700/80 dark:text-emerald-300/80' : 'text-rose-700/80 dark:text-rose-300/80' }} font-semibold">
                {{ $netFlow >= 0 ? 'Balance operativo positivo' : 'Egresos superan ventas del rango' }}
            </div>
        </div>

        {{-- KPI 4: Órdenes y Ticket Promedio --}}
        <div class="p-4 sm:p-5 rounded-2xl bg-white dark:bg-[#181B20] border border-stone-200/80 dark:border-stone-800 shadow-sm space-y-1.5">
            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">
                Órdenes y Ticket Promedio
            </div>
            <div class="text-xl sm:text-2xl font-mono font-bold tabular-nums text-orange-600 dark:text-orange-400 leading-tight">
                {{ $ordersCount }} <span class="text-xs font-sans font-semibold text-stone-400">órdenes</span>
            </div>
            <div class="text-xs font-mono text-stone-600 dark:text-stone-300 tabular-nums">
                Promedio: <span class="font-bold">{{ $settings->formatMoney($averageTicket) }}</span>
            </div>
        </div>
    </section>

    {{-- SECCIONES INFERIORES EN 2 COLUMNAS: MÉTODOS DE PAGO + TOP 10 PLATOS --}}
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        {{-- B. DESGLOSE POR MÉTODO DE PAGO (5 cols) --}}
        <section class="lg:col-span-5 bg-white dark:bg-[#181B20] rounded-2xl border border-stone-200/80 dark:border-stone-800 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-200 dark:border-stone-800 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-stone-900 dark:text-white">Desglose por Método de Pago</h2>
                    <p class="text-xs text-stone-500 dark:text-stone-400">Participación sobre ventas brutas (incluye pagos mixtos).</p>
                </div>
            </div>

            <div class="p-5 space-y-4">
                @foreach ($paymentBreakdown as $row)
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between gap-3 text-sm">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-8 h-8 rounded-lg bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-base shrink-0">
                                    {{ $row['icon'] }}
                                </span>
                                <div class="min-w-0">
                                    <div class="font-bold text-stone-900 dark:text-stone-100 truncate">{{ $row['method'] }}</div>
                                    <div class="text-[11px] font-mono text-stone-500 dark:text-stone-400">
                                        {{ $row['count'] }} {{ $row['count'] === 1 ? 'pago' : 'pagos' }} &middot; {{ number_format($row['percentage'], 1) }}%
                                    </div>
                                </div>
                            </div>
                            <div class="font-mono font-bold tabular-nums text-stone-900 dark:text-white whitespace-nowrap">
                                {{ $settings->formatMoney($row['amount']) }}
                            </div>
                        </div>

                        <div class="w-full h-2 rounded-full bg-stone-100 dark:bg-[#121418] overflow-hidden">
                            <div class="h-full rounded-full bg-gradient-to-r from-orange-600 to-amber-500 transition-all duration-300"
                                 style="width: {{ $row['percentage'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- C. TOP 10 PLATOS MÁS VENDIDOS (7 cols) --}}
        <section class="lg:col-span-7 bg-white dark:bg-[#181B20] rounded-2xl border border-stone-200/80 dark:border-stone-800 shadow-sm overflow-hidden">
            <div class="px-5 py-4 border-b border-stone-200 dark:border-stone-800 flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-stone-900 dark:text-white">Top 10 Platos Más Vendidos</h2>
                    <p class="text-xs text-stone-500 dark:text-stone-400">Ranking de productos en órdenes pagadas del rango seleccionado.</p>
                </div>
                <span class="px-2.5 py-1 rounded-full bg-orange-500/10 border border-orange-500/20 text-orange-600 dark:text-orange-400 text-xs font-mono font-bold">
                    Top {{ $topProducts->count() }}
                </span>
            </div>

            @if ($topProducts->isEmpty())
                <div class="p-10 text-center text-stone-400 text-sm">
                    No hay platos vendidos en órdenes pagadas para este rango de fechas.
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 dark:divide-stone-800 text-sm">
                        <thead class="bg-[#FAF9F6] dark:bg-[#121418] text-xs uppercase tracking-wider text-stone-500 dark:text-stone-400 font-bold">
                            <tr>
                                <th class="px-5 py-3 text-left">#</th>
                                <th class="px-5 py-3 text-left">Producto</th>
                                <th class="px-5 py-3 text-right">Unidades</th>
                                <th class="px-5 py-3 text-right">Recaudado</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100 dark:divide-stone-800/80">
                            @foreach ($topProducts as $index => $item)
                                <tr wire:key="top-prod-{{ $item['product_id'] }}" class="hover:bg-[#FAF9F6] dark:hover:bg-white/5">
                                    <td class="px-5 py-3 font-mono font-bold text-xs text-stone-400 whitespace-nowrap">
                                        {{ $index + 1 }}
                                    </td>
                                    <td class="px-5 py-3">
                                        <div class="flex items-center gap-3">
                                            <span class="w-9 h-9 rounded-xl bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-lg shrink-0">
                                                {{ $item['icon'] }}
                                            </span>
                                            <div class="min-w-0">
                                                <div class="font-bold text-stone-900 dark:text-stone-100 leading-snug">{{ $item['name'] }}</div>
                                                <div class="text-[11px] font-semibold text-stone-500 dark:text-stone-400">{{ $item['category_name'] }}</div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-5 py-3 text-right font-mono font-bold tabular-nums text-orange-600 dark:text-orange-400 whitespace-nowrap">
                                        {{ $item['units_sold'] }}
                                    </td>
                                    <td class="px-5 py-3 text-right font-mono font-bold tabular-nums text-stone-900 dark:text-stone-100 whitespace-nowrap">
                                        {{ $settings->formatMoney($item['revenue']) }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    </div>
</div>

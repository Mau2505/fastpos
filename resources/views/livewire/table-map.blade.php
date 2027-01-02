@php
    $logoUrl = $settings->logoUrl();
@endphp
<div wire:poll.visible.5s x-data="{ filter: 'all' }" class="space-y-6">
    @if ($alertMessage)
        <div class="px-4 py-3 rounded-2xl bg-amber-50 dark:bg-amber-950/50 border border-amber-300/80 dark:border-amber-700/60 text-amber-950 dark:text-amber-200 text-sm font-semibold flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2.5">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0 animate-pulse"></span>
                <span>{{ $alertMessage }}</span>
            </div>
            <button wire:click="$set('alertMessage', null)" class="text-amber-700 dark:text-amber-300 hover:text-amber-950 font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    {{-- ENCABEZADO HERO DEL SALÓN (Compacto en móvil) --}}
    <section class="relative overflow-hidden rounded-2xl sm:rounded-3xl bg-gradient-to-br from-[#181614] via-[#211D19] to-[#121110] text-white border border-stone-800/90 shadow-xl p-4 sm:p-6">
        <div class="pointer-events-none absolute -top-24 -right-24 w-64 h-64 rounded-full bg-[#B45309]/20 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -left-16 w-56 h-56 rounded-full bg-amber-500/10 blur-3xl"></div>

        <div class="relative flex flex-col md:flex-row md:items-center md:justify-between gap-3.5 sm:gap-5">
            <div class="flex items-center gap-3 sm:gap-4">
                <div class="w-12 h-12 sm:w-16 sm:h-16 rounded-full overflow-hidden ring-2 ring-amber-600/35 shadow-lg shrink-0 bg-[#181614]">
                    <img src="{{ $logoUrl }}" alt="{{ $settings->business_name }}"
                         class="w-full h-full object-cover scale-[1.06] block">
                </div>

                <div class="space-y-0.5 sm:space-y-1.5 min-w-0">
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-[#B45309]/12 dark:bg-[#D97706]/15 border border-amber-600/30 text-amber-300 text-[10px] sm:text-[11px] font-bold uppercase tracking-wider">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                        Salón Principal
                    </span>
                    <h1 class="text-xl sm:text-3xl font-extrabold tracking-tight leading-tight truncate">
                        {{ $settings->business_name }}
                    </h1>
                    <p class="hidden sm:block text-xs sm:text-sm text-stone-400 max-w-md">
                        Control de mesas, pedidos en vivo y servicio al instante.
                    </p>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row md:flex-col items-stretch sm:items-center md:items-end gap-2 shrink-0">
                <span class="hidden sm:inline-flex items-center justify-center gap-1.5 px-3 py-1 rounded-full bg-white/5 border border-white/10 text-stone-300 text-[11px] font-mono">
                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span>En vivo &middot; {{ now()->locale('es')->translatedFormat('d M Y · h:i A') }}</span>
                </span>

                <button type="button"
                        wire:click="openTakeawayModal"
                        class="inline-flex items-center justify-center gap-2 min-h-[42px] px-4 sm:px-5 py-2.5 sm:py-3 rounded-xl bg-gradient-to-r from-[#B45309] to-[#D97706] hover:from-[#92400E] hover:to-[#B45309] active:scale-[0.98] text-white font-semibold tracking-wide text-xs sm:text-sm shadow-md shadow-amber-900/15 transition-all duration-150 ease-out cursor-pointer">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" />
                    </svg>
                    <span>Pedido Para Llevar</span>
                </button>
            </div>
        </div>
    </section>

    {{-- MINI-KPIs EN VIVO (3 cuadritos en 1 sola fila horizontal en móvil) --}}
    <div class="grid grid-cols-3 gap-2 sm:gap-4">
        {{-- KPI 1: Libres --}}
        <div class="p-2.5 sm:p-4 rounded-xl sm:rounded-2xl bg-white dark:bg-[#181614] border border-stone-200/80 dark:border-[#292522] shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between text-center sm:text-left gap-1 sm:gap-3">
            <div class="min-w-0">
                <div class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 truncate">
                    <span class="sm:hidden">Libres</span>
                    <span class="hidden sm:inline">Mesas Libres</span>
                </div>
                <div class="mt-0.5 sm:mt-1 text-xl sm:text-3xl font-mono font-bold tabular-nums text-emerald-600 dark:text-emerald-400 leading-none">
                    {{ $freeCount }}
                </div>
                <div class="hidden sm:block text-[11px] text-stone-400 dark:text-stone-500 mt-1">de {{ $settings->total_tables }} disponibles</div>
            </div>
            <div class="hidden sm:flex w-11 h-11 rounded-2xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
        </div>

        {{-- KPI 2: Ocupadas --}}
        <div class="p-2.5 sm:p-4 rounded-xl sm:rounded-2xl bg-white dark:bg-[#181614] border border-stone-200/80 dark:border-[#292522] shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between text-center sm:text-left gap-1 sm:gap-3">
            <div class="min-w-0">
                <div class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 truncate">
                    <span class="sm:hidden">Ocupadas</span>
                    <span class="hidden sm:inline">Mesas Ocupadas</span>
                </div>
                <div class="mt-0.5 sm:mt-1 text-xl sm:text-3xl font-mono font-bold tabular-nums text-[#B45309] dark:text-amber-400 leading-none">
                    {{ $occupiedCount }}
                </div>
                <div class="hidden sm:block text-[11px] text-stone-400 dark:text-stone-500 mt-1">en servicio ahora</div>
            </div>
            <div class="hidden sm:flex w-11 h-11 rounded-2xl bg-[#B45309]/10 dark:bg-[#D97706]/12 border border-amber-600/25 text-[#B45309] dark:text-amber-400 items-center justify-center shrink-0">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        {{-- KPI 3: Consumo Activo (Admin/Cajero) o Activos (Mesero) --}}
        <div class="p-2.5 sm:p-4 rounded-xl sm:rounded-2xl bg-white dark:bg-[#181614] border border-stone-200/80 dark:border-[#292522] shadow-sm flex flex-col sm:flex-row sm:items-center sm:justify-between text-center sm:text-left gap-1 sm:gap-3">
            @if ($canCharge)
                <div class="min-w-0">
                    <div class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 truncate">
                        <span class="sm:hidden">Consumo</span>
                        <span class="hidden sm:inline">Consumo Activo</span>
                    </div>
                    <div class="mt-0.5 sm:mt-1 text-base sm:text-3xl font-mono font-bold tabular-nums text-stone-900 dark:text-white leading-none truncate">
                        {{ $settings->formatMoney($activeSalonTotal) }}
                    </div>
                    <div class="hidden sm:block text-[11px] text-stone-400 dark:text-stone-500 mt-1 font-mono">{{ $activeOrdersCount }} orden(es) abierta(s)</div>
                </div>
                <div class="hidden sm:flex w-11 h-11 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-amber-600 dark:text-amber-400 items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
            @else
                <div class="min-w-0">
                    <div class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 truncate">
                        <span class="sm:hidden">Activos</span>
                        <span class="hidden sm:inline">Pedidos Activos</span>
                    </div>
                    <div class="mt-0.5 sm:mt-1 text-xl sm:text-3xl font-mono font-bold tabular-nums text-stone-900 dark:text-white leading-none">
                        {{ $activeOrdersCount }}
                    </div>
                    <div class="hidden sm:block text-[11px] text-stone-400 dark:text-stone-500 mt-1">mesas y mostrador</div>
                </div>
                <div class="hidden sm:flex w-11 h-11 rounded-2xl bg-amber-500/10 border border-amber-500/20 text-amber-600 dark:text-amber-400 items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                </div>
            @endif
        </div>
    </div>

    {{-- FILTROS RÁPIDOS TIPO PILLS (Instantáneos con Alpine.js) --}}
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="inline-flex items-center gap-1.5 p-1 rounded-full bg-white dark:bg-[#181614] border border-stone-200/80 dark:border-[#292522] shadow-xs">
            <button type="button"
                    @click="filter = 'all'"
                    :class="filter === 'all' ? 'bg-gradient-to-r from-[#B45309] to-[#D97706] text-white shadow-sm' : 'text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/5'"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer">
                <span>Todas</span>
                <span class="font-mono text-[10px] opacity-80">{{ $settings->total_tables }}</span>
            </button>

            <button type="button"
                    @click="filter = 'occupied'"
                    :class="filter === 'occupied' ? 'bg-gradient-to-r from-[#B45309] to-[#D97706] text-white shadow-sm' : 'text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/5'"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer">
                <span>Ocupadas</span>
                <span class="font-mono text-[10px] opacity-80">{{ $occupiedCount }}</span>
            </button>

            <button type="button"
                    @click="filter = 'free'"
                    :class="filter === 'free' ? 'bg-emerald-600 text-white shadow-sm' : 'text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/5'"
                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold transition cursor-pointer">
                <span>Libres</span>
                <span class="font-mono text-[10px] opacity-80">{{ $freeCount }}</span>
            </button>
        </div>

        <p class="hidden sm:block text-xs text-stone-400 dark:text-stone-500">
            1 toque confirma apertura &middot; doble clic abre directo en escritorio
        </p>
    </div>

    {{-- CUADRÍCULA RESPONSIVE DE MESAS --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 gap-4">
        @foreach ($tables as $table)
            @if ($table['state'] === 'open' && $table['is_locked'])
                {{-- Mesa Ocupada & Bloqueada por otro usuario --}}
                <div wire:key="table-card-{{ $table['number'] }}"
                     x-show="filter === 'all' || filter === 'occupied'"
                     class="rounded-2xl border-2 border-rose-500/60 bg-gradient-to-b from-rose-500/10 to-white dark:from-rose-500/15 dark:to-[#181614] shadow-lg shadow-rose-500/10 p-4 flex flex-col justify-between min-h-[170px] transition-all duration-150">
                    <div class="flex items-start justify-between gap-2">
                        <div class="text-lg font-extrabold text-stone-900 dark:text-white tracking-tight leading-none">
                            {{ $table['name'] }}
                        </div>
                        <span wire:key="timer-{{ $table['order']->id }}"
                              data-server-elapsed="{{ (int) $table['elapsed_seconds'] }}"
                              x-data="{ startedAt: Date.now() - ({{ (int) $table['elapsed_seconds'] }} * 1000) }"
                              class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-rose-500/15 border border-rose-500/30 text-rose-700 dark:text-rose-300 text-[10px] font-mono font-bold tabular-nums">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span x-text="window.formatElapsedFrom(startedAt, $store.clock.now)">{{ sprintf('%d:%02d', $table['minutes_open'], ((int) $table['elapsed_seconds']) % 60) }}</span>
                        </span>
                    </div>

                    <div class="my-2.5 space-y-1.5">
                        <div class="text-xl font-mono font-bold tabular-nums text-stone-900 dark:text-white">
                            {{ $settings->formatMoney($table['order']->total) }}
                        </div>
                        <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-rose-500/15 text-rose-700 dark:text-rose-300 text-[11px] font-bold">
                            <span>&#128274;</span>
                            <span class="truncate">Editando: {{ $table['locked_by_name'] }}</span>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-rose-500/15 flex items-center justify-between gap-1.5">
                        <span class="text-[11px] font-medium text-stone-500 dark:text-stone-400">
                            {{ (int) ($table['order']->active_items_qty ?? 0) }} ítems
                        </span>
                        @if ($isAdmin)
                            <button type="button"
                                    wire:click="forceUnlock({{ $table['order']->id }})"
                                    class="px-2 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 active:scale-95 text-white font-semibold text-[10px] transition cursor-pointer">
                                Forzar desbloqueo
                            </button>
                        @endif
                    </div>
                </div>
            @elseif ($table['state'] === 'open')
                {{-- Mesa Ocupada Disponible (Brillo cálido Brasa & Carbón) --}}
                <button type="button"
                        wire:key="table-card-{{ $table['number'] }}"
                        x-show="filter === 'all' || filter === 'occupied'"
                        wire:click="openTable({{ $table['number'] }})"
                        class="group text-left rounded-2xl border-2 border-amber-600/55 bg-gradient-to-b from-[#B45309]/8 to-white dark:from-[#D97706]/12 dark:to-[#181614] shadow-lg shadow-amber-900/10 hover:-translate-y-1 active:scale-[0.98] transition-all duration-150 p-4 flex flex-col justify-between min-h-[170px] cursor-pointer">
                    <div class="flex items-start justify-between gap-2 w-full">
                        <div class="text-lg font-extrabold text-stone-900 dark:text-white tracking-tight leading-none group-hover:text-[#B45309] dark:group-hover:text-amber-400 transition">
                            {{ $table['name'] }}
                        </div>
                        <span wire:key="timer-{{ $table['order']->id }}"
                              data-server-elapsed="{{ (int) $table['elapsed_seconds'] }}"
                              x-data="{ startedAt: Date.now() - ({{ (int) $table['elapsed_seconds'] }} * 1000) }"
                              class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#B45309]/12 dark:bg-[#D97706]/15 border border-amber-600/30 text-[#92400E] dark:text-amber-300 text-[10px] font-mono font-bold tabular-nums">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span x-text="window.formatElapsedFrom(startedAt, $store.clock.now)">{{ sprintf('%d:%02d', $table['minutes_open'], ((int) $table['elapsed_seconds']) % 60) }}</span>
                        </span>
                    </div>

                    <div class="my-3">
                        <div class="text-xl font-mono font-bold tabular-nums text-stone-900 dark:text-white tracking-tight">
                            {{ $settings->formatMoney($table['order']->total) }}
                        </div>
                    </div>

                    <div class="pt-2 border-t border-amber-600/15 flex items-center justify-between gap-1.5 w-full">
                        <span class="text-[11px] font-semibold text-stone-600 dark:text-stone-400">
                            {{ (int) ($table['order']->active_items_qty ?? 0) }} {{ (int) ($table['order']->active_items_qty ?? 0) === 1 ? 'ítem' : 'ítems' }}
                        </span>

                        @if ($table['deliverable_count'] > 0)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-700 dark:text-sky-300 text-[10px] font-bold">
                                🥤 {{ $table['deliverable_count'] }} por entregar
                            </span>
                        @elseif ($table['item_status'] === 'pending')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[10px] font-bold">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                Por enviar
                            </span>
                        @elseif ($table['item_status'] === 'kitchen')
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[10px] font-bold">
                                @if ($table['kitchen_ready_progress'] > 0 && $table['kitchen_total'] > 0)
                                    👨‍🍳 {{ $table['kitchen_ready_progress'] }} de {{ $table['kitchen_total'] }} listos
                                @elseif ($table['kitchen_is_preparing'])
                                    👨‍🍳 En preparación
                                @else
                                    🔥 En cocina
                                @endif
                            </span>
                        @elseif ($table['all_delivered'])
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">
                                ✅ Todo entregado
                            </span>
                        @else
                            <span class="text-[10px] font-semibold text-stone-400">Abierta</span>
                        @endif
                    </div>
                </button>
            @elseif ($table['state'] === 'paid')
                {{-- Mesa Pagada (Cliente esperando / comiendo hasta liberación manual) --}}
                <button type="button"
                        wire:key="table-card-{{ $table['number'] }}"
                        x-show="filter === 'all' || filter === 'occupied'"
                        wire:click="openPaidTableModal({{ $table['order']->id }})"
                        class="group text-left rounded-2xl border-2 border-sky-500/60 bg-gradient-to-b from-sky-500/10 to-white dark:from-sky-500/15 dark:to-[#181614] shadow-lg shadow-sky-500/10 hover:-translate-y-1 active:scale-[0.98] transition-all duration-150 p-4 flex flex-col justify-between min-h-[170px] cursor-pointer">
                    <div class="flex items-start justify-between gap-2 w-full">
                        <div class="text-lg font-extrabold text-stone-900 dark:text-white tracking-tight leading-none group-hover:text-sky-600 dark:group-hover:text-sky-400 transition">
                            {{ $table['name'] }}
                        </div>
                        <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-500/15 border border-sky-500/30 text-sky-700 dark:text-sky-300 text-[10px] font-bold">
                            &#10003; Pagada
                        </span>
                    </div>

                    <div class="my-3 space-y-1">
                        <div class="text-xl font-mono font-bold tabular-nums text-stone-900 dark:text-white tracking-tight">
                            {{ $settings->formatMoney($table['order']->total) }}
                        </div>
                        <div wire:key="timer-{{ $table['order']->id }}"
                             data-server-elapsed="{{ (int) $table['elapsed_seconds'] }}"
                             x-data="{ startedAt: Date.now() - ({{ (int) $table['elapsed_seconds'] }} * 1000) }"
                             class="text-[11px] font-mono text-sky-700/80 dark:text-sky-300/80 tabular-nums">
                            Espera: <span x-text="window.formatElapsedFrom(startedAt, $store.clock.now)">{{ sprintf('%d:%02d', $table['minutes_open'], ((int) $table['elapsed_seconds']) % 60) }}</span>
                        </div>
                    </div>

                    <div class="pt-2 border-t border-sky-500/15 flex items-center justify-between gap-1.5 w-full">
                        <span class="text-[11px] font-semibold text-stone-600 dark:text-stone-400">
                            {{ (int) ($table['order']->active_items_qty ?? 0) }} {{ (int) ($table['order']->active_items_qty ?? 0) === 1 ? 'ítem' : 'ítems' }}
                        </span>

                        @if ($table['deliverable_count'] > 0)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-700 dark:text-sky-300 text-[10px] font-bold">
                                🥤 {{ $table['deliverable_count'] }} por entregar
                            </span>
                        @elseif ($table['kitchen_pending_count'] > 0)
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[10px] font-bold">
                                🔥 En cocina
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">
                                ✅ Todo entregado
                            </span>
                        @endif
                    </div>
                </button>
            @else
                {{-- Mesa Libre (1 toque pide confirmación; doble clic abre directo en desktop) --}}
                <button type="button"
                        wire:key="table-card-{{ $table['number'] }}"
                        x-show="filter === 'all' || filter === 'free'"
                        wire:click="promptOpenTable({{ $table['number'] }})"
                        wire:dblclick="openTable({{ $table['number'] }})"
                        class="group text-left rounded-2xl border border-stone-200 dark:border-[#292522] bg-white dark:bg-[#181614] hover:border-emerald-500/50 hover:-translate-y-1 hover:shadow-lg hover:shadow-emerald-500/5 active:scale-[0.98] transition-all duration-150 p-4 flex flex-col justify-between min-h-[170px] cursor-pointer">
                    <div class="flex items-start justify-between gap-2 w-full">
                        <div class="w-9 h-9 rounded-xl bg-stone-100 dark:bg-[#121110] group-hover:bg-emerald-500/10 text-stone-400 group-hover:text-emerald-500 flex items-center justify-center transition">
                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M5 10v8m14-8v8M7 6h10a2 2 0 012 2v2H5V8a2 2 0 012-2z" />
                            </svg>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full bg-emerald-500/10 border border-emerald-500/20 text-emerald-600 dark:text-emerald-400 text-[10px] font-bold">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            Libre
                        </span>
                    </div>

                    <div class="my-2">
                        <div class="text-2xl font-extrabold font-mono tabular-nums text-stone-900 dark:text-white group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition leading-none">
                            {{ str_pad((string) $table['number'], 2, '0', STR_PAD_LEFT) }}
                        </div>
                        <div class="text-xs font-semibold text-stone-500 dark:text-stone-400 mt-1">{{ $table['name'] }}</div>
                    </div>

                    <div class="pt-2 border-t border-stone-100 dark:border-[#292522] flex items-center justify-between text-[11px] font-semibold text-stone-400 group-hover:text-emerald-600 dark:group-hover:text-emerald-400 w-full transition">
                        <span>Toca para abrir</span>
                        <span class="group-hover:translate-x-0.5 transition">+</span>
                    </div>
                </button>
            @endif
        @endforeach
    </div>

    {{-- CUENTAS DIVIDIDAS ACTIVAS --}}
    @if ($splitOrders->isNotEmpty())
        <div class="pt-5 border-t border-stone-200/80 dark:border-[#292522] space-y-3">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-stone-500 dark:text-stone-400 flex items-center gap-2">
                <span>✂️ Cuentas Divididas Activas</span>
                <span class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-600 dark:text-amber-400 font-mono text-[10px] font-bold">
                    {{ $splitOrders->count() }}
                </span>
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach ($splitOrders as $sp)
                    @php $splitOrder = $sp['order']; @endphp
                    @if ($sp['is_locked'])
                        <div class="p-4 rounded-2xl border-2 border-rose-500/60 bg-gradient-to-b from-rose-500/10 to-white dark:from-rose-500/15 dark:to-[#181614] shadow-lg shadow-rose-500/10 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-stone-900 dark:text-white truncate">{{ $splitOrder->table_name }}</span>
                                <span wire:key="timer-{{ $splitOrder->id }}"
                                      data-server-elapsed="{{ (int) $sp['elapsed_seconds'] }}"
                                      x-data="{ startedAt: Date.now() - ({{ (int) $sp['elapsed_seconds'] }} * 1000) }"
                                      class="shrink-0 px-2 py-0.5 rounded-full bg-rose-500/15 text-rose-700 dark:text-rose-300 text-[10px] font-mono font-bold tabular-nums">
                                    <span x-text="window.formatElapsedFrom(startedAt, $store.clock.now)">{{ sprintf('%d:%02d', $sp['minutes_open'], ((int) $sp['elapsed_seconds']) % 60) }}</span>
                                </span>
                            </div>
                            <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-rose-500/15 text-rose-700 dark:text-rose-300 text-[11px] font-bold">
                                &#128274; Editando: {{ $sp['locked_by_name'] }}
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-rose-500/15">
                                <span class="font-bold font-mono tabular-nums text-stone-900 dark:text-white">{{ $settings->formatMoney($splitOrder->total) }}</span>
                                @if ($isAdmin)
                                    <button type="button" wire:click="forceUnlock({{ $splitOrder->id }})"
                                            class="px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-[11px] cursor-pointer">
                                        Forzar desbloqueo
                                    </button>
                                @endif
                            </div>
                        </div>
                    @else
                        <button type="button"
                                wire:click="openExistingOrder({{ $splitOrder->id }})"
                                class="group text-left p-4 rounded-2xl border-2 border-amber-500/60 bg-gradient-to-b from-amber-500/10 to-white dark:from-amber-500/15 dark:to-[#181614] shadow-lg shadow-amber-500/10 hover:-translate-y-1 active:scale-[0.98] transition-all duration-150 cursor-pointer flex flex-col justify-between gap-2.5">
                            <div class="flex items-center justify-between gap-2 w-full">
                                <span class="font-bold text-stone-900 dark:text-white truncate group-hover:text-[#B45309] dark:group-hover:text-amber-400 transition">
                                    {{ $splitOrder->table_name }}
                                </span>
                                <span wire:key="timer-{{ $splitOrder->id }}"
                                      data-server-elapsed="{{ (int) $sp['elapsed_seconds'] }}"
                                      x-data="{ startedAt: Date.now() - ({{ (int) $sp['elapsed_seconds'] }} * 1000) }"
                                      class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-700 dark:text-amber-300 text-[10px] font-mono font-bold tabular-nums">
                                    <span x-text="window.formatElapsedFrom(startedAt, $store.clock.now)">{{ sprintf('%d:%02d', $sp['minutes_open'], ((int) $sp['elapsed_seconds']) % 60) }}</span>
                                </span>
                            </div>

                            <div class="text-xl font-mono font-bold tabular-nums text-stone-900 dark:text-white">
                                {{ $settings->formatMoney($splitOrder->total) }}
                            </div>

                            <div class="pt-2 border-t border-amber-500/15 flex items-center justify-between text-[11px] w-full">
                                <span class="font-semibold text-stone-500 dark:text-stone-400">
                                    {{ (int) ($splitOrder->active_items_qty ?? 0) }} ítems
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[10px] font-bold">
                                    Subcuenta
                                </span>
                            </div>
                        </button>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    {{-- PEDIDOS PARA LLEVAR / MOSTRADOR EN ESPERA --}}
    @if ($takeawayOrders->isNotEmpty())
        <div class="pt-5 border-t border-stone-200/80 dark:border-[#292522] space-y-3">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-stone-500 dark:text-stone-400 flex items-center gap-2">
                <span>Para Llevar / Mostrador en Espera</span>
                <span class="px-2 py-0.5 rounded-full bg-[#B45309]/12 dark:bg-[#D97706]/15 text-[#B45309] dark:text-amber-400 font-mono text-[10px] font-bold">
                    {{ $takeawayOrders->count() }}
                </span>
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach ($takeawayOrders as $tw)
                    @php $takeaway = $tw['order']; @endphp
                    @if ($tw['is_locked'])
                        <div class="p-4 rounded-2xl border-2 border-rose-500/60 bg-gradient-to-b from-rose-500/10 to-white dark:from-rose-500/15 dark:to-[#181614] shadow-lg shadow-rose-500/10 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-stone-900 dark:text-white truncate">{{ $takeaway->table_name }}</span>
                                <span wire:key="timer-{{ $takeaway->id }}"
                                      data-server-elapsed="{{ (int) $tw['elapsed_seconds'] }}"
                                      x-data="{ startedAt: Date.now() - ({{ (int) $tw['elapsed_seconds'] }} * 1000) }"
                                      class="shrink-0 px-2 py-0.5 rounded-full bg-rose-500/15 text-rose-700 dark:text-rose-300 text-[10px] font-mono font-bold tabular-nums">
                                    <span x-text="window.formatElapsedFrom(startedAt, $store.clock.now)">{{ sprintf('%d:%02d', $tw['minutes_open'], ((int) $tw['elapsed_seconds']) % 60) }}</span>
                                </span>
                            </div>
                            <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-lg bg-rose-500/15 text-rose-700 dark:text-rose-300 text-[11px] font-bold">
                                &#128274; Editando: {{ $tw['locked_by_name'] }}
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-rose-500/15">
                                <span class="font-bold font-mono tabular-nums text-stone-900 dark:text-white">{{ $settings->formatMoney($takeaway->total) }}</span>
                                @if ($isAdmin)
                                    <button type="button" wire:click="forceUnlock({{ $takeaway->id }})"
                                            class="px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-[11px] cursor-pointer">
                                        Forzar desbloqueo
                                    </button>
                                @endif
                            </div>
                        </div>
                    @else
                        <button type="button"
                                wire:click="openExistingOrder({{ $takeaway->id }})"
                                class="group text-left p-4 rounded-2xl border-2 border-amber-600/55 bg-gradient-to-b from-[#B45309]/8 to-white dark:from-[#D97706]/12 dark:to-[#181614] shadow-lg shadow-amber-900/10 hover:-translate-y-1 active:scale-[0.98] transition-all duration-150 cursor-pointer flex flex-col justify-between gap-2.5">
                            <div class="flex items-center justify-between gap-2 w-full">
                                <span class="font-bold text-stone-900 dark:text-white truncate group-hover:text-[#B45309] dark:group-hover:text-amber-400 transition">
                                    {{ $takeaway->table_name }}
                                </span>
                                <span wire:key="timer-{{ $takeaway->id }}"
                                      data-server-elapsed="{{ (int) $tw['elapsed_seconds'] }}"
                                      x-data="{ startedAt: Date.now() - ({{ (int) $tw['elapsed_seconds'] }} * 1000) }"
                                      class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#B45309]/12 dark:bg-[#D97706]/15 border border-amber-600/30 text-[#92400E] dark:text-amber-300 text-[10px] font-mono font-bold tabular-nums">
                                    <span x-text="window.formatElapsedFrom(startedAt, $store.clock.now)">{{ sprintf('%d:%02d', $tw['minutes_open'], ((int) $tw['elapsed_seconds']) % 60) }}</span>
                                </span>
                            </div>

                            <div class="text-xl font-mono font-bold tabular-nums text-stone-900 dark:text-white">
                                {{ $settings->formatMoney($takeaway->total) }}
                            </div>

                            <div class="pt-2 border-t border-amber-600/15 flex items-center justify-between text-[11px] w-full">
                                <span class="font-semibold text-stone-500 dark:text-stone-400">
                                    {{ (int) ($takeaway->active_items_qty ?? 0) }} ítems
                                </span>
                                @if ($tw['deliverable_count'] > 0)
                                    <span class="px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-700 dark:text-sky-300 text-[10px] font-bold">🥤 {{ $tw['deliverable_count'] }} por entregar</span>
                                @elseif ($tw['item_status'] === 'pending')
                                    <span class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[10px] font-bold">Por enviar</span>
                                @elseif ($tw['item_status'] === 'kitchen')
                                    <span class="px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[10px] font-bold">🔥 En cocina</span>
                                @elseif ($tw['all_delivered'])
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 text-[10px] font-bold">✅ Todo entregado</span>
                                @endif
                            </div>
                        </button>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    {{-- MODAL: Mesa Pagada (En espera / Comiendo) --}}
    @if ($inspectingPaidOrder)
        @php
            $paidItems = $inspectingPaidOrder->items;
            $totalPaidItems = $paidItems->count();
            $deliveredInModal = $paidItems->where('kitchen_status', 'delivered')->count();
            $deliveryProgressPercent = $totalPaidItems > 0
                ? (int) round(($deliveredInModal / $totalPaidItems) * 100)
                : 0;
            $kitchenStillPending = $paidItems
                ->filter(fn ($i) => $i->status === 'sent' && (bool) ($i->product?->requires_kitchen ?? true) && in_array($i->kitchen_status, ['queued', 'preparing', 'plated'], true))
                ->count();
            $deliverableInModal = $paidItems
                ->filter(function ($i): bool {
                    $isDirect = ! (bool) ($i->product?->requires_kitchen ?? true);

                    return ($isDirect && $i->kitchen_status === 'none')
                        || (! $isDirect && $i->status === 'sent' && $i->kitchen_status === 'ready');
                })
                ->count();
        @endphp
        <div wire:key="table-modal-paid" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/65 backdrop-blur-sm p-3 sm:p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-lg max-h-[92vh] flex flex-col overflow-hidden">
                <div class="shrink-0 px-5 sm:px-6 py-4 bg-gradient-to-r from-sky-700 to-cyan-700 text-white flex items-center justify-between gap-3">
                    <div class="min-w-0">
                        <div class="text-[10px] font-bold uppercase tracking-widest text-sky-200">
                            &#10003; Cuenta Pagada &middot; Orden #{{ $inspectingPaidOrder->id }}
                        </div>
                        <h2 class="text-lg font-extrabold truncate">
                            {{ $inspectingPaidOrder->table_name }} — Cuenta Pagada
                        </h2>
                    </div>
                    <button type="button" wire:click="closePaidTableModal" class="w-9 h-9 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xl leading-none flex items-center justify-center cursor-pointer shrink-0">&times;</button>
                </div>

                <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4">
                    <div class="p-3.5 sm:p-4 rounded-xl bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/70 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <div>
                                <div class="text-[11px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-300">
                                    Total pagado ({{ $inspectingPaidOrder->payment_method }})
                                </div>
                                <div class="text-xl font-mono font-bold tabular-nums text-stone-900 dark:text-white mt-0.5">
                                    {{ $settings->formatMoney($inspectingPaidOrder->total) }}
                                </div>
                            </div>
                            <div class="flex flex-col items-end gap-1">
                                @if ($kitchenStillPending > 0)
                                    <span class="px-2.5 py-1 rounded-full bg-amber-500/15 border border-amber-500/30 text-amber-700 dark:text-amber-300 text-xs font-bold">
                                        🔥 {{ $kitchenStillPending }} en cocina
                                    </span>
                                @endif
                                @if ($deliverableInModal > 0)
                                    <span class="px-2.5 py-1 rounded-full bg-sky-500/15 border border-sky-500/30 text-sky-700 dark:text-sky-300 text-xs font-bold">
                                        🥤 {{ $deliverableInModal }} por entregar
                                    </span>
                                @elseif ($kitchenStillPending === 0)
                                    <span class="px-2.5 py-1 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-xs font-bold">
                                        ✅ Todo entregado
                                    </span>
                                @endif
                            </div>
                        </div>

                        {{-- Progreso de entrega en la mesa --}}
                        @if ($totalPaidItems > 0)
                            <div class="pt-2.5 border-t border-sky-200/70 dark:border-sky-800/50 space-y-1.5">
                                <div class="flex items-center justify-between text-xs">
                                    <span class="font-bold text-stone-700 dark:text-stone-200">
                                        Entregados: <span class="font-mono tabular-nums">{{ $deliveredInModal }} de {{ $totalPaidItems }}</span>
                                    </span>
                                    <span class="font-mono font-bold tabular-nums {{ $deliveredInModal >= $totalPaidItems ? 'text-emerald-600 dark:text-emerald-400' : 'text-sky-700 dark:text-sky-300' }}">
                                        {{ $deliveryProgressPercent }}%
                                    </span>
                                </div>
                                <div class="w-full h-1.5 rounded-full bg-sky-200/70 dark:bg-stone-800 overflow-hidden">
                                    <div class="h-full rounded-full bg-emerald-500 transition-all duration-300" style="width: {{ $deliveryProgressPercent }}%"></div>
                                </div>
                            </div>
                        @endif
                    </div>

                    @if ($deliverableInModal > 1)
                        <button type="button"
                                wire:click="markAllDeliverableAsDelivered({{ $inspectingPaidOrder->id }})"
                                class="w-full min-h-[44px] px-4 py-2.5 rounded-xl bg-emerald-500/15 hover:bg-emerald-500/25 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 font-bold text-sm active:scale-[0.98] transition cursor-pointer flex items-center justify-center gap-2">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                            </svg>
                            <span>Marcar todos como entregados ({{ $deliverableInModal }})</span>
                        </button>
                    @endif

                    <div class="divide-y divide-stone-200/80 dark:divide-[#292522] rounded-xl border border-stone-200 dark:border-[#292522] bg-[#F7F5F2] dark:bg-[#121110]">
                        @foreach ($paidItems as $pItem)
                            @php
                                $isDirectPaid = ! (bool) ($pItem->product?->requires_kitchen ?? true) || $pItem->kitchen_status === 'none';
                                $isDeliveredPaid = $pItem->kitchen_status === 'delivered';
                                $canDeliverPaid = ! $isDeliveredPaid && (
                                    ($isDirectPaid && $pItem->kitchen_status === 'none')
                                    || (! $isDirectPaid && $pItem->kitchen_status === 'ready')
                                );
                            @endphp
                            <div wire:key="paid-item-{{ $pItem->id }}"
                                 class="p-3.5 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition {{ $isDeliveredPaid ? 'opacity-70 bg-emerald-50/30 dark:bg-[#161D1A]/60' : '' }}">
                                <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                    <span class="w-9 h-9 rounded-xl bg-[#B45309]/10 dark:bg-[#D97706]/12 border border-amber-600/20 flex items-center justify-center text-lg leading-none shrink-0 mt-0.5">
                                        {{ \App\Support\MenuIcon::for($pItem->product?->category?->name, $pItem->product?->name) }}
                                    </span>
                                    <div class="min-w-0 flex-1 space-y-1">
                                        <div class="font-extrabold text-sm text-stone-900 dark:text-stone-100 leading-snug">
                                            <span class="font-mono text-sky-600 dark:text-sky-400">{{ $pItem->quantity }}x</span>
                                            {{ $pItem->product?->name }}
                                        </div>

                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            @if ($isDeliveredPaid)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30 text-[11px] font-bold">
                                                    &#10003; Entregado
                                                </span>
                                            @elseif ($isDirectPaid)
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25 text-[11px] font-bold">
                                                    🥤 Por entregar
                                                </span>
                                            @elseif ($pItem->kitchen_status === 'ready')
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/25 text-[11px] font-bold">
                                                    🍽️ Listo
                                                </span>
                                            @elseif (in_array($pItem->kitchen_status, ['preparing', 'plated'], true))
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-[#B45309]/12 dark:bg-[#D97706]/15 text-[#92400E] dark:text-amber-300 text-[11px] font-bold">
                                                    👨‍🍳 Preparando
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-500/15 text-amber-700 dark:text-amber-300 text-[11px] font-bold">
                                                    🔥 En cocina
                                                </span>
                                            @endif
                                        </div>

                                        @if ($pItem->notes)
                                            <div class="text-xs italic text-stone-600 dark:text-stone-300 bg-white/80 dark:bg-[#181614] border border-stone-200/70 dark:border-[#292522] px-2.5 py-1 rounded-lg">
                                                Nota: {{ $pItem->notes }}
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <div class="shrink-0 w-full sm:w-auto flex items-center sm:justify-end">
                                    @if ($canDeliverPaid)
                                        <button type="button"
                                                wire:click="markItemDelivered({{ $pItem->id }})"
                                                class="w-full sm:w-auto min-h-[44px] sm:min-h-[46px] px-4 py-2.5 rounded-xl text-sm font-bold inline-flex items-center justify-center gap-2 shrink-0 active:scale-[0.97] transition-all shadow-sm cursor-pointer {{ $isDirectPaid ? 'bg-sky-600 hover:bg-sky-700 dark:bg-sky-500 dark:hover:bg-sky-400 text-white' : 'bg-emerald-600 hover:bg-emerald-700 dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white' }}">
                                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                            </svg>
                                            <span>Entregar</span>
                                        </button>
                                    @elseif ($isDeliveredPaid)
                                        <button type="button"
                                                wire:click="toggleItemDelivered({{ $pItem->id }})"
                                                title="Tocar para desmarcar entrega"
                                                class="w-full sm:w-auto min-h-[40px] px-3.5 py-2 rounded-xl text-xs font-bold inline-flex items-center justify-center gap-1.5 bg-emerald-500/15 text-emerald-700 dark:text-emerald-400 border border-emerald-500/30 hover:bg-emerald-500/25 active:scale-[0.97] transition cursor-pointer">
                                            <span>&#10003; Entregado</span>
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <div class="space-y-2.5 pt-1">
                        <button type="button"
                                wire:click="releasePaidTable({{ $inspectingPaidOrder->id }})"
                                class="w-full min-h-[46px] px-4 py-3 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 active:scale-[0.98] text-white font-semibold tracking-wide text-sm shadow-md shadow-emerald-500/25 transition-all duration-150 ease-out cursor-pointer">
                            Liberar Mesa &#10003;
                        </button>

                        <div class="flex items-center gap-2">
                            <button type="button"
                                    wire:click="openNewOrderFromPaidTable({{ $inspectingPaidOrder->id }})"
                                    class="flex-1 min-h-[42px] px-3.5 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 active:scale-95 text-stone-800 dark:text-stone-200 font-semibold text-xs transition cursor-pointer">
                                + Abrir nuevo pedido
                            </button>
                            <button type="button"
                                    wire:click="closePaidTableModal"
                                    class="min-h-[42px] px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-600 dark:text-stone-300 font-semibold text-xs transition cursor-pointer">
                                Cerrar
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: Confirmación "¿Abrir Mesa X?" (Anti-Mesas Fantasma) --}}
    @if ($confirmingTableNumber !== null)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/65 backdrop-blur-sm p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-sm overflow-hidden">
                <div class="p-6 text-center space-y-3">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-gradient-to-br from-emerald-500/15 to-emerald-600/10 border border-emerald-500/30 text-emerald-600 dark:text-emerald-400 font-mono font-extrabold text-2xl flex items-center justify-center shadow-inner">
                        {{ str_pad((string) $confirmingTableNumber, 2, '0', STR_PAD_LEFT) }}
                    </div>
                    <h2 class="text-xl font-extrabold text-stone-900 dark:text-white tracking-tight">
                        ¿Abrir Mesa {{ $confirmingTableNumber }}?
                    </h2>
                    <p class="text-xs text-stone-500 dark:text-stone-400 leading-relaxed">
                        Se abrirá una comanda nueva. Si regresas sin agregar platillos, la mesa se liberará automáticamente.
                    </p>
                </div>

                <div class="px-6 py-4 bg-[#F7F5F2] dark:bg-[#121110] border-t border-stone-200 dark:border-[#292522] flex items-center gap-2.5">
                    <button type="button" wire:click="cancelOpenTable"
                            class="flex-1 min-h-[42px] px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 border border-stone-200/80 dark:border-stone-700 text-stone-700 dark:text-stone-200 font-semibold text-sm transition-all duration-150 ease-out active:scale-[0.98] cursor-pointer">
                        Cancelar
                    </button>
                    <button type="button" wire:click="confirmOpenTable"
                            class="flex-1 min-h-[42px] px-4 py-2.5 rounded-xl bg-gradient-to-r from-[#B45309] to-[#D97706] hover:from-[#92400E] hover:to-[#B45309] active:scale-[0.98] text-white font-semibold tracking-wide text-sm shadow-md shadow-amber-900/15 transition-all duration-150 ease-out cursor-pointer">
                        Sí, abrir mesa
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL: Nuevo Pedido Para Llevar / Mostrador --}}
    @if ($showTakeawayModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/65 backdrop-blur-sm p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-[#181614] text-white flex items-center justify-between border-b border-white/10">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-widest text-amber-400">Mostrador</div>
                        <h2 class="text-lg font-bold">Nuevo Pedido Para Llevar</h2>
                    </div>
                    <button wire:click="closeTakeawayModal" class="text-stone-400 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <form wire:submit="createTakeawayOrder" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-2">
                            Nombre del cliente (opcional)
                        </label>
                        <input type="text" wire:model="takeawayCustomerName" autofocus
                               placeholder="Ej: Carlos, Laura... (o déjalo vacío para Para Llevar #N)"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm focus:outline-none focus:ring-2 focus:ring-amber-600/40">
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button type="button" wire:click="closeTakeawayModal"
                                class="px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-800 dark:text-stone-200 font-semibold text-sm cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#B45309] to-[#D97706] hover:from-[#92400E] hover:to-[#B45309] active:scale-95 text-white font-bold text-sm shadow-lg shadow-amber-900/15 transition cursor-pointer">
                            Abrir Pedido &rarr;
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

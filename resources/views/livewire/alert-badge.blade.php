@php
    $formatStock = static function (float|string $value): string {
        $formatted = number_format((float) $value, 2, '.', '');
        return rtrim(rtrim($formatted, '0'), '.');
    };
@endphp
<div wire:poll.visible.30s="refreshCounts"
     x-data="{ open: false, tab: 'all' }"
     @keydown.escape.window="open = false"
     @click.outside="open = false"
     class="relative shrink-0">

    {{-- Indicador compacto en barra superior --}}
    @if ($criticalCount > 0 || $warningCount > 0)
        <div class="inline-flex items-center gap-1 p-1 rounded-full bg-stone-100/90 dark:bg-[#181614] border border-stone-200 dark:border-[#292522] shadow-xs">
            @if ($criticalCount > 0)
                <button type="button"
                        @click="if (open && tab === 'critical') { open = false } else { tab = 'critical'; open = true }"
                        title="{{ $criticalCount }} insumo(s) en alerta roja (crítico)"
                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-red-500/15 hover:bg-red-500/25 text-red-600 dark:text-red-400 border border-red-500/30 font-mono text-xs font-bold tabular-nums transition cursor-pointer">
                    <span class="text-[10px] leading-none">🔴</span>
                    <span>{{ $criticalCount }}</span>
                </button>
            @endif

            @if ($warningCount > 0)
                <button type="button"
                        @click="if (open && tab === 'warning') { open = false } else { tab = 'warning'; open = true }"
                        title="{{ $warningCount }} insumo(s) en alerta amarilla (stock bajo)"
                        class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-amber-500/15 hover:bg-amber-500/25 text-amber-600 dark:text-amber-400 border border-amber-500/30 font-mono text-xs font-bold tabular-nums transition cursor-pointer">
                    <span class="text-[10px] leading-none">🟡</span>
                    <span>{{ $warningCount }}</span>
                </button>
            @endif
        </div>
    @else
        <button type="button"
                @click="tab = 'all'; open = !open"
                title="Stock saludable: sin alertas activas"
                class="w-9 h-9 rounded-full bg-stone-100/90 dark:bg-[#181614] hover:bg-emerald-500/10 border border-stone-200 dark:border-[#292522] hover:border-emerald-500/40 text-emerald-600 dark:text-emerald-400 flex items-center justify-center transition cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
        </button>
    @endif

    {{-- Backdrop solo en móvil (< sm) para modal centrado --}}
    <div x-show="open"
         x-cloak
         x-transition.opacity.duration.150ms
         @click="open = false"
         class="sm:hidden fixed inset-0 z-40 bg-stone-950/65 backdrop-blur-xs"></div>

    {{-- Panel flotante en desktop (sm+) / Modal centrado en móvil (< sm) --}}
    <div x-show="open"
         x-cloak
         x-transition:enter="transition ease-out duration-150"
         x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
         x-transition:enter-end="opacity-100 scale-100 translate-y-0"
         x-transition:leave="transition ease-in duration-100"
         x-transition:leave-start="opacity-100 scale-100 translate-y-0"
         x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
         class="fixed inset-x-4 top-20 z-50 sm:inset-auto sm:right-0 sm:top-full sm:mt-2 sm:w-96 rounded-2xl bg-white dark:bg-[#181614] border border-stone-200 dark:border-[#292522] shadow-2xl overflow-hidden">

        {{-- Cabecera del panel --}}
        <div class="px-4 py-3 bg-[#181614] text-white flex items-center justify-between gap-2 border-b border-white/10">
            <div class="min-w-0">
                <div class="text-[10px] font-bold uppercase tracking-widest text-amber-400">Monitoreo en Vivo</div>
                <h3 class="text-sm font-extrabold truncate">Alertas de Stock</h3>
            </div>
            <button type="button"
                    @click="open = false"
                    aria-label="Cerrar alertas"
                    class="w-7 h-7 rounded-lg bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-base leading-none cursor-pointer">
                &times;
            </button>
        </div>

        {{-- Filtros rápidos --}}
        <div class="px-3.5 py-2.5 bg-[#F7F5F2] dark:bg-[#121110] border-b border-stone-200 dark:border-[#292522] flex items-center gap-1.5">
            <button type="button"
                    @click="tab = 'all'"
                    :class="tab === 'all' ? 'bg-[#B45309] dark:bg-[#D97706] text-white shadow-xs' : 'bg-white dark:bg-[#181614] text-stone-600 dark:text-stone-300 border border-stone-200 dark:border-stone-700'"
                    class="flex-1 px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer">
                Todas ({{ $alertCount }})
            </button>
            <button type="button"
                    @click="tab = 'critical'"
                    :class="tab === 'critical' ? 'bg-red-600 text-white shadow-xs' : 'bg-white dark:bg-[#181614] text-red-600 dark:text-red-400 border border-red-200 dark:border-red-900/60'"
                    class="flex-1 px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer">
                🔴 Rojas ({{ $criticalCount }})
            </button>
            <button type="button"
                    @click="tab = 'warning'"
                    :class="tab === 'warning' ? 'bg-amber-500 text-stone-950 shadow-xs' : 'bg-white dark:bg-[#181614] text-amber-700 dark:text-amber-400 border border-amber-200 dark:border-amber-900/60'"
                    class="flex-1 px-2.5 py-1.5 rounded-lg text-[11px] font-bold transition cursor-pointer">
                🟡 Amarillas ({{ $warningCount }})
            </button>
        </div>

        {{-- Listado scrolleable de insumos en alerta --}}
        <div class="max-h-80 overflow-y-auto divide-y divide-stone-100 dark:divide-[#292522]">
            @if ($alertItems->isEmpty())
                <div class="px-5 py-8 text-center space-y-1.5">
                    <div class="text-2xl leading-none">✅</div>
                    <p class="text-sm font-bold text-stone-800 dark:text-stone-100">Todo el stock está saludable</p>
                    <p class="text-xs text-stone-500 dark:text-stone-400">No hay insumos en nivel crítico ni bajo.</p>
                </div>
            @else
                @foreach ($alertItems as $item)
                    @php
                        $isCritical = $item->stock_status === 'critical';
                    @endphp
                    <div wire:key="alert-item-{{ $item->id }}"
                         x-show="tab === 'all' || tab === '{{ $item->stock_status }}'"
                         class="px-4 py-3 flex items-center justify-between gap-3 hover:bg-stone-50/80 dark:hover:bg-white/[0.03] transition">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-2.5 h-2.5 rounded-full shrink-0 {{ $isCritical ? 'bg-red-500 ring-4 ring-red-500/15' : 'bg-amber-500 ring-4 ring-amber-500/15' }}"></span>
                            <div class="min-w-0">
                                <div class="font-semibold text-sm text-stone-900 dark:text-stone-100 truncate">
                                    {{ $item->name }}
                                </div>
                                <div class="text-[11px] font-semibold {{ $isCritical ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400' }}">
                                    {{ $isCritical ? 'Crítico / Agotado' : 'Stock bajo' }}
                                </div>
                            </div>
                        </div>

                        <div class="text-right shrink-0">
                            <div class="font-mono font-bold tabular-nums text-sm {{ $isCritical ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400' }}">
                                {{ $formatStock($item->current_stock) }} {{ $item->unit }}
                            </div>
                            <div class="text-[11px] font-mono tabular-nums text-stone-400 dark:text-stone-500">
                                Mín: {{ $formatStock($item->min_stock) }} {{ $item->unit }}
                            </div>
                        </div>
                    </div>
                @endforeach

                <div x-show="tab === 'critical' && {{ $criticalCount }} === 0" class="px-5 py-7 text-center text-xs text-stone-400">
                    Sin insumos en alerta roja.
                </div>
                <div x-show="tab === 'warning' && {{ $warningCount }} === 0" class="px-5 py-7 text-center text-xs text-stone-400">
                    Sin insumos en alerta amarilla.
                </div>
            @endif
        </div>

        {{-- Pie del panel según rol --}}
        <div class="px-4 py-3 bg-[#F7F5F2] dark:bg-[#121110] border-t border-stone-200 dark:border-[#292522] flex items-center justify-end gap-2">
            @if ($isAdmin)
                <button type="button"
                        @click="open = false"
                        class="px-3.5 py-2 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-700 dark:text-stone-200 text-xs font-semibold transition cursor-pointer">
                    Cerrar
                </button>
                <a href="{{ route('inventory.dashboard') }}"
                   wire:navigate
                   @click="open = false"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] active:scale-95 text-white text-xs font-bold shadow-sm transition">
                    <span>Ir a Inventario</span>
                    <span>&rarr;</span>
                </a>
            @else
                <button type="button"
                        @click="open = false"
                        class="w-full px-4 py-2 rounded-xl bg-stone-200 dark:bg-stone-800 hover:bg-stone-300 dark:hover:bg-stone-700 text-stone-800 dark:text-stone-100 text-xs font-bold transition cursor-pointer">
                    Cerrar
                </button>
            @endif
        </div>
    </div>
</div>

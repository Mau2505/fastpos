<div wire:poll.5s class="space-y-6">
    @if ($alertMessage)
        <div class="px-4 py-3 rounded-2xl bg-amber-50 dark:bg-amber-950/50 border border-amber-300 dark:border-amber-700/60 text-amber-950 dark:text-amber-200 text-sm font-semibold flex items-center justify-between gap-3 shadow-xs">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-amber-500 shrink-0"></span>
                <span>{{ $alertMessage }}</span>
            </div>
            <button wire:click="$set('alertMessage', null)" class="text-amber-700 dark:text-amber-300 hover:text-amber-950 font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    {{-- Barra superior de estado del salón --}}
    <div class="bg-white dark:bg-[#181B20] rounded-2xl border border-stone-200/80 dark:border-stone-800 shadow-sm p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex flex-wrap items-center gap-4">
            <div>
                <h1 class="text-xl sm:text-2xl font-extrabold text-stone-900 dark:text-stone-100 tracking-tight">Mapa de Mesas</h1>
                <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">Toca una mesa libre para confirmar apertura (o doble clic directo en PC).</p>
            </div>

            <div class="flex items-center gap-2 sm:pl-4 sm:border-l sm:border-stone-200 dark:sm:border-stone-800">
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-200 dark:border-emerald-800/60 text-emerald-700 dark:text-emerald-300 text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                    <span class="font-mono tabular-nums">{{ $settings->total_tables - $occupiedCount }}</span> libres
                </span>
                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-50 dark:bg-amber-950/50 border border-amber-200 dark:border-amber-800/60 text-amber-800 dark:text-amber-300 text-xs font-bold">
                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                    <span class="font-mono tabular-nums">{{ $occupiedCount }}</span> ocupadas
                </span>
            </div>
        </div>

        <button wire:click="openTakeawayModal"
                class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-orange-600 hover:bg-orange-700 active:scale-95 text-white font-semibold text-sm shadow-sm transition-all cursor-pointer">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
            </svg>
            <span>Nuevo Pedido Para Llevar</span>
        </button>
    </div>

    {{-- Cuadrícula visual de mesas --}}
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
        @foreach ($tables as $table)
            @if ($table['occupied'] && $table['is_locked'])
                {{-- Mesa Bloqueada --}}
                <div class="p-5 rounded-2xl bg-white dark:bg-[#181B20] border-2 border-rose-200 dark:border-rose-900/70 shadow-sm flex flex-col justify-between min-h-[168px]">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Mesa</div>
                            <div class="text-3xl font-extrabold font-mono tabular-nums text-stone-700 dark:text-stone-300 leading-none mt-0.5">
                                {{ str_pad((string) $table['number'], 2, '0', STR_PAD_LEFT) }}
                            </div>
                            <span class="sr-only">{{ $table['name'] }}</span>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                            <span class="w-2 h-2 rounded-full bg-rose-600"></span>
                            Bloqueada
                        </span>
                    </div>

                    <div class="my-3 space-y-1.5">
                        <div class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 text-xs font-bold">
                            <span>&#128274;</span>
                            <span>Editando: {{ $table['locked_by_name'] }}</span>
                        </div>
                        <div class="text-xl font-bold font-mono tabular-nums text-stone-800 dark:text-stone-200">
                            {{ $settings->formatMoney($table['order']->total) }}
                        </div>
                    </div>

                    <div class="pt-2.5 border-t border-stone-100 dark:border-stone-800 flex items-center justify-between gap-2 text-xs">
                        <span class="text-stone-400">{{ $table['time_ago'] }}</span>
                        @if ($isAdmin)
                            <button wire:click="forceUnlock({{ $table['order']->id }})"
                                    class="px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 active:scale-95 text-white font-semibold text-[11px] transition cursor-pointer">
                                Forzar desbloqueo
                            </button>
                        @endif
                    </div>
                </div>
            @elseif ($table['occupied'])
                {{-- Mesa Ocupada Disponible --}}
                <button wire:click="openTable({{ $table['number'] }})"
                        class="group text-left p-5 rounded-2xl bg-white dark:bg-[#181B20] border-2 border-amber-400/90 dark:border-amber-500/70 hover:border-orange-500 shadow-sm hover:shadow-md active:scale-95 transition-all duration-200 cursor-pointer flex flex-col justify-between min-h-[168px]">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-amber-700/80 dark:text-amber-400">Mesa</div>
                            <div class="text-3xl font-extrabold font-mono tabular-nums text-stone-900 dark:text-stone-100 leading-none mt-0.5">
                                {{ str_pad((string) $table['number'], 2, '0', STR_PAD_LEFT) }}
                            </div>
                            <span class="sr-only">{{ $table['name'] }}</span>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                            <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                            En espera
                        </span>
                    </div>

                    <div class="my-3">
                        <div class="text-2xl font-bold font-mono tabular-nums text-stone-900 dark:text-stone-100 tracking-tight">
                            {{ $settings->formatMoney($table['order']->total) }}
                        </div>
                        <div class="text-xs font-medium text-stone-500 dark:text-stone-400 mt-0.5">
                            {{ (int) ($table['order']->active_items_qty ?? 0) }} platillo(s) en cuenta
                        </div>
                    </div>

                    <div class="flex items-center justify-between text-xs font-semibold pt-2.5 border-t border-stone-100 dark:border-stone-800">
                        <span class="text-stone-500 dark:text-stone-400 font-medium">{{ $table['time_ago'] }}</span>
                        <span class="group-hover:translate-x-0.5 transition text-orange-600 dark:text-orange-400">Abrir &rarr;</span>
                    </div>
                </button>
            @else
                {{-- Mesa Libre (1 toque pide confirmación, doble clic abre directo en desktop) --}}
                <button wire:click="promptOpenTable({{ $table['number'] }})"
                        wire:dblclick="openTable({{ $table['number'] }})"
                        class="group text-left p-5 rounded-2xl bg-white dark:bg-[#181B20] border border-stone-200/80 dark:border-stone-800 hover:border-emerald-400 dark:hover:border-emerald-500/70 shadow-sm hover:shadow-md active:scale-95 transition-all duration-200 cursor-pointer flex flex-col justify-between min-h-[168px]">
                    <div class="flex items-start justify-between gap-2">
                        <div>
                            <div class="text-[11px] font-bold uppercase tracking-wider text-stone-400">Mesa</div>
                            <div class="text-3xl font-extrabold font-mono tabular-nums text-stone-900 dark:text-stone-100 group-hover:text-emerald-700 dark:group-hover:text-emerald-400 transition leading-none mt-0.5">
                                {{ str_pad((string) $table['number'], 2, '0', STR_PAD_LEFT) }}
                            </div>
                            <span class="sr-only">{{ $table['name'] }}</span>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            Libre
                        </span>
                    </div>

                    <div class="my-3 text-xs font-medium text-stone-400 dark:text-stone-500">
                        Disponible para nuevo pedido
                    </div>

                    <div class="flex items-center justify-between text-xs font-semibold text-emerald-700 dark:text-emerald-400 pt-2.5 border-t border-stone-100 dark:border-stone-800">
                        <span>Toca para abrir</span>
                        <span class="group-hover:translate-x-0.5 transition">+ Pedir</span>
                    </div>
                </button>
            @endif
        @endforeach
    </div>

    {{-- Pedidos Para Llevar en Espera --}}
    @if ($takeawayOrders->isNotEmpty())
        <div class="pt-4 border-t border-stone-200/80 dark:border-stone-800">
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-3">
                Pedidos Para Llevar en Espera ({{ $takeawayOrders->count() }})
            </h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-4">
                @foreach ($takeawayOrders as $tw)
                    @php $takeaway = $tw['order']; @endphp
                    @if ($tw['is_locked'])
                        <div class="p-4 rounded-2xl bg-white dark:bg-[#181B20] border-2 border-rose-200 dark:border-rose-900/70 shadow-sm space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-stone-800 dark:text-stone-200 truncate">{{ $takeaway->table_name }}</span>
                                <span class="shrink-0 px-2 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">Bloqueada</span>
                            </div>
                            <div class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 text-xs font-bold">
                                &#128274; Editando: {{ $tw['locked_by_name'] }}
                            </div>
                            <div class="flex items-center justify-between pt-2 border-t border-stone-100 dark:border-stone-800">
                                <span class="font-bold font-mono tabular-nums text-stone-800 dark:text-stone-200">{{ $settings->formatMoney($takeaway->total) }}</span>
                                @if ($isAdmin)
                                    <button wire:click="forceUnlock({{ $takeaway->id }})"
                                            class="px-2.5 py-1 rounded-lg bg-rose-600 hover:bg-rose-700 text-white font-semibold text-[11px] cursor-pointer">
                                        Forzar desbloqueo
                                    </button>
                                @endif
                            </div>
                        </div>
                    @else
                        <button wire:click="openExistingOrder({{ $takeaway->id }})"
                                class="group text-left p-4 rounded-2xl bg-white dark:bg-[#181B20] border-2 border-amber-400/90 dark:border-amber-500/70 hover:border-orange-500 shadow-sm hover:shadow-md active:scale-95 transition-all cursor-pointer">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-stone-900 dark:text-stone-100 truncate">{{ $takeaway->table_name }}</span>
                                <span class="shrink-0 inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    En espera
                                </span>
                            </div>
                            <div class="mt-2 text-xl font-bold font-mono tabular-nums text-stone-900 dark:text-stone-100">
                                {{ $settings->formatMoney($takeaway->total) }}
                            </div>
                            <div class="mt-2 pt-2 border-t border-stone-100 dark:border-stone-800 text-xs font-medium text-stone-500 dark:text-stone-400 flex items-center justify-between">
                                <span>{{ (int) ($takeaway->active_items_qty ?? 0) }} platillo(s)</span>
                                <span>{{ $takeaway->created_at->locale('es')->diffForHumans() }}</span>
                            </div>
                        </button>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    {{-- Mini-Modal: Confirmación Intencional para Abrir Mesa Libre --}}
    @if ($confirmingTableNumber !== null)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/65 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181B20] rounded-2xl shadow-2xl border border-stone-200 dark:border-stone-800 w-full max-w-sm overflow-hidden">
                <div class="p-6 text-center space-y-3">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 text-emerald-600 dark:text-emerald-400 font-mono font-extrabold text-xl flex items-center justify-center">
                        {{ str_pad((string) $confirmingTableNumber, 2, '0', STR_PAD_LEFT) }}
                    </div>
                    <h2 class="text-lg font-extrabold text-stone-900 dark:text-stone-100">
                        ¿Abrir Mesa {{ $confirmingTableNumber }}?
                    </h2>
                    <p class="text-xs text-stone-500 dark:text-stone-400">
                        Se creará una cuenta nueva para esta mesa. Si sales sin agregar productos, se liberará automáticamente.
                    </p>
                </div>

                <div class="px-6 py-4 bg-[#FAF9F6] dark:bg-[#121418] border-t border-stone-200 dark:border-stone-800 flex items-center gap-2.5">
                    <button type="button" wire:click="cancelOpenTable"
                            class="flex-1 px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-800 dark:text-stone-200 font-semibold text-sm cursor-pointer">
                        Cancelar
                    </button>
                    <button type="button" wire:click="confirmOpenTable"
                            class="flex-1 px-4 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                        Sí, abrir mesa
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- Modal: Nuevo Pedido Para Llevar --}}
    @if ($showTakeawayModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/65 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181B20] rounded-2xl shadow-2xl border border-stone-200 dark:border-stone-800 w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-[#121417] text-white flex items-center justify-between">
                    <h2 class="text-lg font-bold">Nuevo Pedido Para Llevar</h2>
                    <button wire:click="closeTakeawayModal" class="text-stone-400 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <form wire:submit="createTakeawayOrder" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-2">
                            Nombre del cliente (opcional)
                        </label>
                        <input type="text" wire:model="takeawayCustomerName" autofocus
                               placeholder="Ej: Carlos, Laura... (o déjalo vacío para Para Llevar #N)"
                               class="w-full px-4 py-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121418] text-stone-900 dark:text-stone-100 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button type="button" wire:click="closeTakeawayModal"
                                class="px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-800 dark:text-stone-200 font-semibold text-sm cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                            Abrir Pedido &rarr;
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

@php
    $logoUrl = $settings->logoUrl();
    $resolveCategoryStrip = function (?string $categoryName): string {
        $name = mb_strtolower((string) $categoryName);

        return match (true) {
            str_contains($name, 'hamburg') => 'from-[#B45309] to-[#D97706]',
            str_contains($name, 'perro') => 'from-amber-500 to-yellow-500',
            str_contains($name, 'salchipapa') || str_contains($name, 'papa') || str_contains($name, 'acompa') => 'from-yellow-500 to-[#D97706]',
            str_contains($name, 'bebida') || str_contains($name, 'jugo') => 'from-sky-500 to-cyan-500',
            str_contains($name, 'postre') => 'from-rose-500 to-pink-500',
            default => 'from-[#B45309] to-[#92400E]',
        };
    };
    $mobileCategoriesMeta = $categories->mapWithKeys(fn ($c) => [
        $c->id => [
            'name' => $c->name,
            'icon' => \App\Support\MenuIcon::for($c->name),
            'count' => (int) $c->active_products_count,
        ],
    ])->all();
@endphp
<div x-data="{
         showTicket: {{ $initialMobileTicketOpen ? 'true' : 'false' }},
         mobileCategoryId: null,
         categoriesMeta: @js($mobileCategoriesMeta)
     }"
     class="pb-24 lg:pb-3 lg:-mt-4 lg:-mb-10 lg:h-[calc(100vh-4.5rem)] lg:overflow-hidden flex flex-col">
    {{-- Actualización en vivo cada 5s dentro de un contenedor permanente con wire:key para nunca desplazar nodos en morphdom --}}
    <div wire:key="pos-poller" class="hidden" aria-hidden="true">
        @if (! $hasOpenModal && $order->status === 'open')
            <div wire:key="pos-poller-active" wire:poll.5s.visible></div>
        @endif
    </div>

    {{-- Workspace Split-Screen: Izquierda (Catálogo ~65%) / Derecha (Ticket ~35%, mín. 380px) --}}
    <div wire:key="pos-workspace" class="flex-1 min-h-0 flex flex-col lg:flex-row gap-4 lg:gap-5">
        {{-- COLUMNA IZQUIERDA: Cabecera + Buscador + Categorías + Cuadrícula con scroll independiente --}}
        <section class="flex-1 min-w-0 flex flex-col lg:min-h-0">
            {{-- Cabecera fija del catálogo --}}
            <div class="shrink-0 space-y-3 pb-3">
                {{-- Fila 1: Info compacta de mesa + Buscador spotlight --}}
                <div class="flex flex-col sm:flex-row sm:items-center gap-2.5 sm:gap-3">
                    <div class="flex items-center justify-between sm:justify-start gap-2.5 shrink-0">
                        <div class="flex items-center gap-2.5">
                            <button type="button"
                                    wire:click="backToTables"
                                    class="inline-flex items-center gap-2 min-h-[40px] px-3.5 py-2 rounded-xl bg-stone-100 dark:bg-stone-800 border border-stone-300 dark:border-stone-700 text-stone-800 dark:text-stone-100 font-semibold text-sm shadow-sm hover:border-amber-600/55 hover:text-[#B45309] dark:hover:text-amber-400 active:scale-95 transition-all cursor-pointer">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                                </svg>
                                <span>Mesas</span>
                            </button>

                            <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-xl bg-[#181614] text-white border border-white/10 shadow-sm">
                                <span class="w-2 h-2 rounded-full {{ $order->status === 'open' ? 'bg-amber-400 animate-pulse' : ($order->status === 'paid' ? 'bg-emerald-400' : 'bg-rose-500') }}"></span>
                                <h1 class="text-sm sm:text-base font-extrabold tracking-tight leading-none">
                                    {{ $order->table_name }}
                                </h1>
                                <span class="text-[11px] font-mono font-bold text-stone-400">#{{ $order->id }}</span>
                            </div>

                            <span class="hidden xl:inline-flex items-center px-2.5 py-1 rounded-full text-[11px] font-bold border {{ $order->status === 'open' ? 'bg-amber-50 dark:bg-amber-950/50 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-800/60' : ($order->status === 'paid' ? 'bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800/60' : 'bg-rose-50 dark:bg-rose-950/50 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800/60') }}">
                                {{ $order->status === 'open' ? 'En curso' : ($order->status === 'paid' ? 'Pagada' : 'Cancelada') }}
                            </span>
                        </div>
                    </div>

                    {{-- Buscador grande tipo spotlight --}}
                    <div class="relative flex-1 min-w-0">
                        <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z" />
                        </svg>
                        <input type="text"
                               wire:model.live.debounce.200ms="productSearch"
                               placeholder="Buscar platillo, bebida o postre..."
                               class="w-full pl-10 pr-10 py-2.5 rounded-xl bg-white dark:bg-[#181614] border border-stone-200/80 dark:border-[#292522] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 text-sm shadow-xs focus:outline-none focus:ring-2 focus:ring-amber-600/35 focus:border-amber-600 transition">
                        @if (trim($productSearch) !== '')
                            <button type="button"
                                    wire:click="$set('productSearch', '')"
                                    title="Limpiar búsqueda"
                                    class="absolute right-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-lg bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-500 dark:text-stone-300 flex items-center justify-center text-xs font-bold transition cursor-pointer">
                                &#10005;
                            </button>
                        @endif
                    </div>
                </div>

                {{-- Alertas contextuales compactas --}}
                @if ($showNoShiftAlert)
                    <div class="px-4 py-2.5 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-300 dark:border-rose-800 text-rose-900 dark:text-rose-200 text-xs sm:text-sm font-semibold flex flex-wrap items-center justify-between gap-3 shadow-xs">
                        <span>No hay un turno de caja abierto. Abre turno en Caja antes de cobrar.</span>
                        <div class="flex items-center gap-2">
                            <a href="{{ route('cash.register') }}" wire:navigate
                               class="px-3 py-1 rounded-lg bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] text-white text-xs font-bold transition">
                                Ir a Caja &rarr;
                            </a>
                            <button wire:click="$set('showNoShiftAlert', false)" class="text-rose-700 dark:text-rose-300 font-bold cursor-pointer">&times;</button>
                        </div>
                    </div>
                @elseif ($statusNotice)
                    <div class="px-4 py-2 rounded-xl bg-amber-50 dark:bg-amber-950/60 border border-amber-300 dark:border-amber-700 text-amber-950 dark:text-amber-200 text-xs sm:text-sm font-semibold flex items-center justify-between gap-3 shadow-xs">
                        <span>{{ $statusNotice }}</span>
                        <button wire:click="$set('statusNotice', null)" class="text-amber-700 dark:text-amber-300 font-bold cursor-pointer">&times;</button>
                    </div>
                @endif

                @php
                    $hasPosSearch = trim($productSearch) !== '';
                @endphp

                {{-- Pestañas de Categorías tipo Pills (Desktop >= lg, intacto) --}}
                <div class="hidden lg:flex items-center gap-2 overflow-x-auto no-scrollbar whitespace-nowrap py-0.5">
                    <button type="button"
                            wire:click="selectCategory(null)"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap active:scale-95 transition-all cursor-pointer {{ $selectedCategoryId === null ? 'bg-gradient-to-r from-[#B45309] to-[#D97706] text-white shadow-lg shadow-amber-900/15' : 'bg-white dark:bg-[#181614] text-stone-700 dark:text-stone-300 border border-stone-200/80 dark:border-[#292522] hover:border-amber-600/50 hover:text-[#B45309] dark:hover:text-amber-400' }}">
                        <span class="text-sm leading-none">🔥</span>
                        <span>Todos</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold tabular-nums {{ $selectedCategoryId === null ? 'bg-white/20 text-white' : 'bg-stone-100 dark:bg-[#121110] text-stone-500 dark:text-stone-400' }}">
                            {{ $totalProductsCount }}
                        </span>
                    </button>
                    @foreach ($categories as $category)
                        @php
                            $isActiveCat = $selectedCategoryId === $category->id;
                            $catEmoji = \App\Support\MenuIcon::for($category->name);
                        @endphp
                        <button type="button"
                                wire:click="selectCategory({{ $category->id }})"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap active:scale-95 transition-all cursor-pointer {{ $isActiveCat ? 'bg-gradient-to-r from-[#B45309] to-[#D97706] text-white shadow-lg shadow-amber-900/15' : 'bg-white dark:bg-[#181614] text-stone-700 dark:text-stone-300 border border-stone-200/80 dark:border-[#292522] hover:border-amber-600/50 hover:text-[#B45309] dark:hover:text-amber-400' }}">
                            <span class="text-sm leading-none">{{ $catEmoji }}</span>
                            <span>{{ $category->name }}</span>
                            <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold tabular-nums {{ $isActiveCat ? 'bg-white/20 text-white' : 'bg-stone-100 dark:bg-[#121110] text-stone-500 dark:text-stone-400' }}">
                                {{ $category->active_products_count }}
                            </span>
                        </button>
                    @endforeach
                </div>

                {{-- Barra compacta móvil (< lg) al entrar a una categoría (0ms cambio en cliente) --}}
                <div class="lg:hidden" x-cloak x-show="mobileCategoryId !== null && !@js($hasPosSearch)">
                    <div class="flex items-center justify-between gap-3 pt-0.5">
                        <button type="button"
                                @click="mobileCategoryId = null"
                                class="inline-flex items-center gap-2 min-h-[40px] px-3.5 py-2 rounded-xl bg-[#B45309]/12 dark:bg-[#D97706]/15 dark:bg-[#D97706]/20 border border-amber-600/40 text-[#B45309] dark:text-amber-400 hover:bg-[#D97706]/25 font-bold text-sm shadow-sm active:scale-95 transition-all cursor-pointer shrink-0">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                            </svg>
                            <span>Categorías</span>
                        </button>
                        <div class="flex items-center gap-2 min-w-0">
                            <span class="text-lg leading-none shrink-0" x-text="categoriesMeta[mobileCategoryId]?.icon ?? '🍽️'"></span>
                            <span class="font-extrabold text-sm text-stone-900 dark:text-white truncate" x-text="categoriesMeta[mobileCategoryId]?.name ?? ''"></span>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Mosaico de categorías móvil (< lg): 0ms cambio en cliente sin esperar round-trip de Livewire --}}
            <div wire:key="pos-mobile-mosaic" class="lg:hidden" x-show="mobileCategoryId === null && !@js($hasPosSearch)">
                <div class="grid grid-cols-2 gap-3 pb-4">
                    @foreach ($categories as $category)
                        @php $catEmoji = \App\Support\MenuIcon::for($category->name); @endphp
                        <button type="button"
                                wire:key="pos-mobile-tile-{{ $category->id }}"
                                @click="mobileCategoryId = {{ $category->id }}"
                                class="rounded-2xl border border-stone-200 dark:border-[#292522] bg-white dark:bg-[#181614] hover:border-amber-600/55 active:scale-[0.97] transition-all p-5 flex flex-col items-center justify-center text-center gap-2 shadow-xs cursor-pointer">
                            <div class="w-14 h-14 rounded-2xl bg-[#B45309]/10 dark:bg-[#D97706]/12 border border-amber-600/25 flex items-center justify-center text-4xl">
                                {{ $catEmoji }}
                            </div>
                            <div class="font-bold text-stone-900 dark:text-white text-sm leading-snug">
                                {{ $category->name }}
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-stone-100 dark:bg-[#121110] border border-stone-200/80 dark:border-[#292522] text-stone-500 dark:text-stone-400 text-[11px] font-mono font-semibold tabular-nums">
                                {{ $category->active_products_count }} {{ $category->active_products_count === 1 ? 'producto' : 'productos' }}
                            </span>
                        </button>
                    @endforeach
                </div>
            </div>

            @php
                $desktopVisibleCount = $selectedCategoryId === null
                    ? $products->count()
                    : $products->where('category_id', $selectedCategoryId)->count();
            @endphp

            {{-- Cuadrícula de Productos con filtrado instantáneo por categoría en móvil (cero parpadeo) --}}
            <div wire:key="pos-products-grid"
                 :class="(mobileCategoryId === null && !@js($hasPosSearch)) ? 'max-lg:hidden' : ''"
                 class="flex-1 min-h-0 lg:overflow-y-auto pos-scroll lg:pr-1.5 pb-2">
                <div class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
                    @foreach ($products as $product)
                        @php
                            $isModifiable = $product->hasModifiableRecipe();
                            $showCustomizeGear = $product->canShowCustomizeGear();
                            $qtyInOrder = $productQuantitiesInOrder[$product->id] ?? 0;
                            $strip = $resolveCategoryStrip($product->category?->name);
                            $itemEmoji = \App\Support\MenuIcon::for($product->category?->name, $product->name);
                            $showOnDesktop = $selectedCategoryId === null || $selectedCategoryId === $product->category_id;
                        @endphp
                        <div wire:key="pos-product-{{ $product->id }}"
                             :class="(!@js($hasPosSearch) && mobileCategoryId !== {{ (int) $product->category_id }}) ? 'max-lg:hidden' : ''"
                             class="{{ $showOnDesktop ? '' : 'lg:hidden' }} group relative rounded-2xl border bg-white dark:bg-[#181614] {{ $qtyInOrder > 0 ? 'border-amber-600/55 dark:border-amber-600/50 shadow-md shadow-amber-900/10' : 'border-stone-200/80 dark:border-[#292522] shadow-xs' }} hover:border-amber-600/55 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-amber-900/10 active:scale-[0.98] transition-all duration-150 flex flex-col overflow-hidden">

                            {{-- Franja superior sutil por categoría --}}
                            <div class="h-1 w-full bg-gradient-to-r {{ $strip }} opacity-80 group-hover:opacity-100 transition"></div>

                            {{-- Badge contador en vivo en la esquina superior derecha --}}
                            @if ($qtyInOrder > 0)
                                <span class="pointer-events-none absolute top-3 right-3 z-10 min-w-[1.6rem] h-6 px-1.5 rounded-full bg-gradient-to-br from-[#B45309] to-[#D97706] text-white text-xs font-mono font-bold tabular-nums flex items-center justify-center shadow-md shadow-amber-900/25 ring-2 ring-white dark:ring-[#181614]"
                                      title="{{ $qtyInOrder }} unidad(es) en el ticket">
                                    {{ $qtyInOrder }}
                                </span>
                            @endif

                            {{-- Botón discreto ⚙️ solo si tiene extras en su categoría o requiere notas de cocina (oculto en bebidas/directos sin extras) --}}
                            @if ($showCustomizeGear && $order->status === 'open')
                                <button type="button"
                                        wire:click.stop="customizeProduct({{ $product->id }})"
                                        title="{{ $product->hasModifiers() ? 'Agregar nota o extras' : 'Agregar nota para cocina' }}"
                                        class="absolute top-3 {{ $qtyInOrder > 0 ? 'right-11' : 'right-2.5' }} z-10 w-7 h-7 rounded-lg bg-stone-100/90 dark:bg-[#121110]/90 hover:bg-amber-100 dark:hover:bg-amber-950/70 text-stone-500 hover:text-[#B45309] dark:text-stone-400 dark:hover:text-amber-400 border border-stone-200/70 dark:border-stone-700/80 flex items-center justify-center text-xs transition cursor-pointer">
                                    &#9881;&#65039;
                                </button>
                            @endif

                            <button type="button"
                                    wire:click="selectProduct({{ $product->id }})"
                                    @disabled($order->status !== 'open')
                                    class="flex-1 text-left p-3.5 sm:p-4 cursor-pointer flex flex-col justify-between min-h-[150px] disabled:opacity-60 disabled:cursor-not-allowed">
                                <div class="space-y-2">
                                    {{-- Ícono visual centralizado de categoría/producto --}}
                                    <div class="w-9 h-9 rounded-xl bg-[#B45309]/10 dark:bg-[#D97706]/12 border border-amber-600/25 flex items-center justify-center text-lg shrink-0">
                                        {{ $itemEmoji }}
                                    </div>

                                    <div>
                                        <h3 class="font-bold text-stone-900 dark:text-stone-100 text-sm sm:text-[15px] leading-snug line-clamp-2 group-hover:text-[#B45309] dark:group-hover:text-amber-400 transition">
                                            {{ $product->name }}
                                        </h3>
                                        @if ($product->description)
                                            <p class="text-[11px] text-stone-500 dark:text-stone-400 mt-1 line-clamp-2 leading-relaxed">
                                                {{ $product->description }}
                                            </p>
                                        @endif
                                    </div>
                                </div>

                                <div class="mt-3 pt-2.5 border-t border-stone-100 dark:border-[#292522] flex items-end justify-between gap-2">
                                    <div>
                                        <div class="text-[10px] font-semibold uppercase tracking-wide {{ $isModifiable ? 'text-amber-600 dark:text-amber-400' : 'text-emerald-600 dark:text-emerald-400' }}">
                                            {{ $isModifiable ? 'Personalizable' : '1 toque' }}
                                        </div>
                                        <div class="text-base sm:text-lg font-mono font-bold tabular-nums text-[#B45309] dark:text-amber-400 leading-tight mt-0.5">
                                            {{ $settings->formatMoney($product->price) }}
                                        </div>
                                    </div>
                                    <span class="shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-xl {{ $qtyInOrder > 0 ? 'bg-[#B45309] dark:bg-[#D97706] text-white shadow-sm shadow-amber-900/20' : 'bg-stone-100 dark:bg-[#121110] text-stone-700 dark:text-stone-300 group-hover:bg-[#B45309] dark:group-hover:bg-[#D97706] group-hover:text-white' }} font-bold text-lg transition">
                                        +
                                    </span>
                                </div>
                            </button>
                        </div>
                    @endforeach

                    {{-- Estado vacío en Desktop (>= lg) --}}
                    @if ($desktopVisibleCount === 0)
                        <div class="hidden lg:block col-span-full bg-white dark:bg-[#181614] rounded-2xl border border-stone-200/80 dark:border-[#292522] p-12 text-center space-y-2">
                            <div class="w-12 h-12 mx-auto rounded-2xl bg-stone-100 dark:bg-[#121110] text-stone-400 flex items-center justify-center">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z" />
                                </svg>
                            </div>
                            <p class="text-sm font-semibold text-stone-700 dark:text-stone-300">No se encontraron platillos</p>
                            <p class="text-xs text-stone-400">Prueba con otro término o limpia el filtro de búsqueda.</p>
                        </div>
                    @endif

                    {{-- Estado vacío en Móvil (< lg) --}}
                    @if ($products->isEmpty())
                        <div class="lg:hidden col-span-full bg-white dark:bg-[#181614] rounded-2xl border border-stone-200/80 dark:border-[#292522] p-10 text-center space-y-2">
                            <p class="text-sm font-semibold text-stone-700 dark:text-stone-300">No se encontraron platillos</p>
                            <p class="text-xs text-stone-400">Prueba con otro término o limpia el buscador.</p>
                        </div>
                    @else
                        <div x-cloak
                             x-show="!@js($hasPosSearch) && mobileCategoryId !== null && (categoriesMeta[mobileCategoryId]?.count ?? 0) === 0"
                             class="lg:hidden col-span-full bg-white dark:bg-[#181614] rounded-2xl border border-stone-200/80 dark:border-[#292522] p-10 text-center space-y-2">
                            <p class="text-sm font-semibold text-stone-700 dark:text-stone-300">Esta categoría aún no tiene productos activos</p>
                        </div>
                    @endif
                </div>
            </div>
        </section>

        {{-- COLUMNA DERECHA (Desktop >= lg, ~35%, mín. 380px): Centro de Mando del Ticket --}}
        <aside class="hidden lg:flex lg:flex-col lg:w-[35%] lg:min-w-[380px] lg:max-w-[440px] lg:min-h-0 bg-white dark:bg-[#181614] rounded-2xl border border-stone-200/80 dark:border-[#292522] shadow-xl shadow-stone-900/5 dark:shadow-black/30 overflow-hidden">
            @include('livewire.partials.pos-ticket-body')
        </aside>
    </div>

    {{-- BARRA INFERIOR FIJA EN MÓVIL (< lg) con efecto vidrio --}}
    @if ($order->status === 'open')
        <div wire:key="pos-mobile-bar" class="lg:hidden fixed bottom-0 inset-x-0 z-30 backdrop-blur-md bg-white/90 dark:bg-[#181614]/95 border-t border-stone-200/80 dark:border-[#292522] shadow-2xl px-4 py-3 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <span class="shrink-0 min-w-[2.25rem] h-9 px-2 rounded-xl bg-gradient-to-br from-[#B45309] to-[#D97706] text-white font-mono font-bold text-sm tabular-nums flex items-center justify-center shadow-md shadow-amber-900/15">
                    {{ $activeItems->sum('quantity') }}
                </span>
                <div class="min-w-0">
                    <div class="text-[11px] text-stone-500 dark:text-stone-400 font-semibold truncate">
                        {{ $order->table_name }} &middot; Total
                    </div>
                    <div class="text-lg font-mono font-bold tabular-nums text-stone-900 dark:text-stone-100 leading-tight">
                        {{ $settings->formatMoney($order->total) }}
                    </div>
                </div>
            </div>
            <button type="button"
                    @click="showTicket = true"
                    class="shrink-0 px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#B45309] to-[#D97706] hover:from-[#92400E] hover:to-[#B45309] active:scale-95 text-white font-bold text-sm shadow-lg shadow-amber-900/15 transition cursor-pointer">
                Ver Pedido
            </button>
        </div>
    @endif

    {{-- BOTTOM SHEET MÓVIL (< lg): Se abre por defecto si la mesa ya tiene ítems activos --}}
    <div wire:key="pos-mobile-sheet"
         x-show="showTicket && !@js($hasOpenModal)"
         x-cloak
         @click.self="showTicket = false"
         x-transition.opacity.duration.150ms
         class="lg:hidden fixed inset-0 z-40 flex flex-col justify-end bg-stone-950/70 backdrop-blur-xs">
        <div x-show="showTicket && !@js($hasOpenModal)"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="translate-y-full"
             x-transition:enter-end="translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="translate-y-0"
             x-transition:leave-end="translate-y-full"
             class="bg-white dark:bg-[#181614] rounded-t-3xl shadow-2xl border-t border-stone-200 dark:border-[#292522] max-h-[90vh] flex flex-col overflow-hidden">
            <div class="shrink-0 px-4 py-2.5 bg-[#181614] text-white flex items-center justify-between gap-2 border-b border-white/10">
                <button type="button"
                        @click="showTicket = false"
                        class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] active:scale-95 text-white text-xs font-bold shadow-sm transition cursor-pointer">
                    <span>+ Agregar productos</span>
                </button>
                <button type="button"
                        @click="showTicket = false"
                        class="px-3 py-1.5 rounded-lg bg-white/10 hover:bg-white/20 text-white text-xs font-bold cursor-pointer">
                    Cerrar &times;
                </button>
            </div>
            <div class="flex-1 min-h-0 flex flex-col overflow-hidden">
                @include('livewire.partials.pos-ticket-body')
            </div>
        </div>
    </div>

    {{-- MODAL 1: Modificadores de Receta y Extras --}}
    @if ($showModifierModal && $modalProduct)
        <div wire:key="pos-modal-modifiers" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/65 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-2xl max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-4 bg-[#181614] text-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-xl bg-[#B45309]/12 dark:bg-[#D97706]/15 border border-amber-600/30 flex items-center justify-center text-xl shrink-0">
                            {{ \App\Support\MenuIcon::for($modalProduct->category?->name, $modalProduct->name) }}
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-lg font-bold truncate">{{ $modalProduct->name }}</h2>
                            <p class="text-xs text-stone-400 font-mono">Precio base: {{ $settings->formatMoney($modalProduct->price) }}</p>
                        </div>
                    </div>
                    <button wire:click="closeModifierModal" class="text-stone-400 hover:text-white text-2xl leading-none cursor-pointer shrink-0">&times;</button>
                </div>

                <div class="p-6 overflow-y-auto space-y-6">
                    <div class="flex items-center justify-between bg-[#F7F5F2] dark:bg-[#121110] px-4 py-3 rounded-xl border border-stone-200 dark:border-[#292522]">
                        <span class="font-bold text-sm text-stone-800 dark:text-stone-200">Cantidad de unidades</span>
                        <div class="flex items-center gap-3">
                            <button wire:click="$set('modalQuantity', {{ max(1, $modalQuantity - 1) }})"
                                    class="w-9 h-9 rounded-lg bg-white dark:bg-[#181614] border border-stone-300 dark:border-stone-700 font-bold text-lg hover:bg-stone-100 dark:hover:bg-stone-800 active:scale-95 transition cursor-pointer">&minus;</button>
                            <span class="w-8 text-center font-mono font-bold text-lg">{{ $modalQuantity }}</span>
                            <button wire:click="$set('modalQuantity', {{ $modalQuantity + 1 }})"
                                    class="w-9 h-9 rounded-lg bg-white dark:bg-[#181614] border border-stone-300 dark:border-stone-700 font-bold text-lg hover:bg-stone-100 dark:hover:bg-stone-800 active:scale-95 transition cursor-pointer">+</button>
                        </div>
                    </div>

                    @if ($modalProduct->recipes->isNotEmpty())
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-3">Ingredientes de la Receta</h3>
                            <div class="space-y-2.5">
                                @foreach ($modalProduct->recipes as $recipe)
                                    @php
                                        $ing = $recipe->ingredient;
                                        $isRemoved = ! empty($removedIngredientIds[$ing->id]);
                                        $groupPeers = $ing->substitution_group
                                            ? ($substitutionGroups->get($ing->substitution_group) ?? collect())->where('id', '!=', $ing->id)
                                            : collect();
                                    @endphp
                                    <div class="p-3.5 rounded-xl border {{ $isRemoved ? 'bg-rose-50/70 dark:bg-rose-950/40 border-rose-200 dark:border-rose-800' : 'bg-white dark:bg-[#121110] border-stone-200 dark:border-[#292522]' }} flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                                        <div>
                                            <div class="font-bold text-sm {{ $isRemoved ? 'line-through text-rose-700 dark:text-rose-400' : 'text-stone-900 dark:text-stone-100' }}">
                                                {{ $ing->name }}
                                            </div>
                                            <div class="text-xs text-stone-500 dark:text-stone-400">
                                                Receta: <span class="font-mono">{{ rtrim(rtrim(number_format((float) $recipe->quantity, 2, '.', ''), '0'), '.') }} {{ $ing->unit }}</span>
                                                @if ($ing->substitution_group)
                                                    · Grupo: <span class="font-semibold text-[#B45309] dark:text-amber-400">{{ $ing->substitution_group }}</span>
                                                @endif
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-2 flex-wrap">
                                            @if ($groupPeers->isNotEmpty() && ! $isRemoved)
                                                <select wire:model.live="swappedIngredients.{{ $ing->id }}"
                                                        class="text-xs font-semibold rounded-lg border border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/60 text-amber-900 dark:text-amber-200 px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-amber-600/40">
                                                    <option value="">Cambiar por...</option>
                                                    @foreach ($groupPeers as $peer)
                                                        <option value="{{ $peer->id }}">{{ $peer->name }}</option>
                                                    @endforeach
                                                </select>
                                            @endif

                                            @if ($recipe->is_removable)
                                                <button wire:click="toggleRemoveIngredient({{ $ing->id }})"
                                                        class="px-3 py-2 rounded-lg text-xs font-bold active:scale-95 transition cursor-pointer {{ $isRemoved ? 'bg-rose-600 text-white hover:bg-rose-700' : 'bg-stone-100 dark:bg-stone-800 text-stone-700 dark:text-stone-200 hover:bg-rose-100 hover:text-rose-700' }}">
                                                    {{ $isRemoved ? 'Quitado (Restaurar)' : 'Quitar' }}
                                                </button>
                                            @else
                                                <span class="px-2.5 py-1.5 rounded-lg text-xs font-semibold bg-stone-100 dark:bg-stone-800 text-stone-500 dark:text-stone-400">
                                                    Base fija
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    @if ($extras->isNotEmpty())
                        <div>
                            <h3 class="text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-3">Extras (+)</h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach ($extras as $extra)
                                    @php $qty = $extraQuantities[$extra->id] ?? 0; @endphp
                                    <div class="p-3 rounded-xl border {{ $qty > 0 ? 'bg-emerald-50 dark:bg-emerald-950/40 border-emerald-400 dark:border-emerald-700' : 'bg-white dark:bg-[#121110] border-stone-200 dark:border-[#292522]' }} flex items-center justify-between gap-2">
                                        <div>
                                            <div class="font-bold text-sm text-stone-900 dark:text-stone-100">{{ $extra->name }}</div>
                                            <div class="text-xs text-emerald-700 dark:text-emerald-400 font-mono font-semibold">
                                                +{{ $settings->formatMoney($extra->extra_price) }}
                                                <span class="text-stone-400 font-normal">({{ rtrim(rtrim(number_format((float) $extra->extra_quantity, 2, '.', ''), '0'), '.') }} {{ $extra->unit }})</span>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            @if ($qty > 0)
                                                <button wire:click="decrementExtra({{ $extra->id }})"
                                                        class="w-8 h-8 rounded-lg bg-white dark:bg-[#181614] border border-emerald-300 dark:border-emerald-700 font-bold text-emerald-800 dark:text-emerald-300 active:scale-95 transition cursor-pointer">&minus;</button>
                                                <span class="w-5 text-center font-mono font-bold text-sm text-emerald-900 dark:text-emerald-200">{{ $qty }}</span>
                                            @endif
                                            <button wire:click="incrementExtra({{ $extra->id }})"
                                                    class="w-8 h-8 rounded-lg bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-bold transition cursor-pointer">+</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-2">
                            Notas para cocina
                        </label>
                        <input type="text" wire:model="modalNotes"
                               placeholder="Ej: Término medio, salsa aparte, partir a la mitad..."
                               class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm focus:outline-none focus:ring-2 focus:ring-amber-600/40">
                    </div>
                </div>

                <div class="px-6 py-4 bg-[#F7F5F2] dark:bg-[#121110] border-t border-stone-200 dark:border-[#292522] flex items-center justify-between gap-4">
                    <div>
                        <div class="text-xs text-stone-500 dark:text-stone-400">Total ítem</div>
                        <div class="text-xl font-bold font-mono tabular-nums text-stone-900 dark:text-stone-100">{{ $settings->formatMoney($modalEstimatedTotal) }}</div>
                    </div>
                    <div class="flex items-center gap-2.5">
                        <button wire:click="closeModifierModal"
                                class="min-h-[42px] px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 border border-stone-200/80 dark:border-stone-700 text-stone-700 dark:text-stone-200 font-semibold text-sm transition-all duration-150 ease-out active:scale-[0.98] cursor-pointer">
                            Cancelar
                        </button>
                        <button wire:click="confirmAddProduct"
                                class="min-h-[42px] px-6 py-2.5 rounded-xl bg-gradient-to-r from-[#B45309] to-[#D97706] hover:from-[#92400E] hover:to-[#B45309] active:scale-[0.98] text-white font-semibold tracking-wide text-sm shadow-md shadow-amber-900/15 transition-all duration-150 ease-out cursor-pointer">
                            Agregar al Pedido
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL 2: Cancelación de Ítem Enviado a Cocina --}}
    @if ($showCancelModal && $cancelItem)
        <div wire:key="pos-modal-cancel-item" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/65 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-[#181614] text-white flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold">Cancelar Platillo en Cocina</h2>
                        <p class="text-xs text-amber-400">{{ $cancelItem->quantity }}x {{ $cancelItem->product->name }}</p>
                    </div>
                    <button wire:click="closeCancelModal" class="text-stone-400 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <div class="p-6 space-y-4">
                    <p class="text-xs text-stone-600 dark:text-stone-400">
                        Este platillo ya fue enviado a cocina y descontó inventario. Selecciona cómo registrar la cancelación:
                    </p>

                    @if ($cancelError)
                        <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-bold">
                            {{ $cancelError }}
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">
                            Motivo de cancelación
                        </label>
                        <input type="text" wire:model="cancellationReason"
                               placeholder="Ej: Cliente cambió de opinión, se cayó el plato..."
                               class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm focus:outline-none focus:ring-2 focus:ring-amber-600/40">
                    </div>

                    @if (! $isAdmin)
                        <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/70 space-y-1.5">
                            <label class="block text-xs font-bold uppercase tracking-wider text-amber-900 dark:text-amber-300">
                                PIN de Autorización (Admin)
                            </label>
                            <input type="password" inputmode="numeric" maxlength="4" wire:model="adminAuthPin"
                                   placeholder="••••"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 dark:border-amber-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-base font-mono font-bold tracking-widest focus:outline-none focus:ring-2 focus:ring-amber-600/40">
                            <p class="text-[11px] text-amber-800 dark:text-amber-400">
                                Requiere clave de un administrador activo para autorizar la anulación en cocina.
                            </p>
                        </div>
                    @endif

                    <div class="space-y-2.5 pt-1">
                        <button wire:click="resolveItemCancellation('restock')"
                                class="w-full px-4 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:scale-95 text-white font-semibold text-sm shadow-xs transition cursor-pointer">
                            Devolución (No se preparó - Devuelve al stock)
                        </button>
                        <button wire:click="resolveItemCancellation('waste')"
                                class="w-full px-4 py-3 rounded-xl bg-rose-600 hover:bg-rose-700 active:scale-95 text-white font-semibold text-sm shadow-xs transition cursor-pointer">
                            Merma (Ya se cocinó - Registrar pérdida)
                        </button>
                        <button wire:click="closeCancelModal"
                                class="w-full px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-700 dark:text-stone-200 font-semibold text-sm cursor-pointer">
                            Volver sin cancelar
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL 2B: Anulación Total de la Venta (Requiere SIEMPRE PIN Admin) --}}
    @if ($showCancelOrderModal)
        <div wire:key="pos-modal-cancel-order" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/70 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-rose-700 text-white flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold">Anular Toda la Venta</h2>
                        <p class="text-xs text-rose-100">{{ $order->table_name }} · {{ $activeItems->sum('quantity') }} platillo(s) activo(s)</p>
                    </div>
                    <button wire:click="closeCancelOrderModal" class="text-rose-200 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <form wire:submit="confirmCancelEntireOrder" class="p-6 space-y-4">
                    <div class="p-3.5 rounded-xl bg-[#F7F5F2] dark:bg-[#121110] border border-stone-200 dark:border-[#292522] text-xs text-stone-600 dark:text-stone-400 space-y-1">
                        <div class="flex justify-between">
                            <span>Ítems por enviar (pendientes):</span>
                            <span class="font-mono font-bold text-stone-900 dark:text-stone-100">{{ $pendingCount }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Ítems confirmados (descontados):</span>
                            <span class="font-mono font-bold text-amber-700 dark:text-amber-400">{{ $sentCount }}</span>
                        </div>
                        <div class="flex justify-between pt-1 border-t border-stone-200 dark:border-[#292522]">
                            <span>Total actual a anular:</span>
                            <span class="font-mono font-bold tabular-nums text-rose-600 dark:text-rose-400">{{ $settings->formatMoney($order->total) }}</span>
                        </div>
                    </div>

                    @if ($cancelOrderError)
                        <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/60 border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs font-bold">
                            {{ $cancelOrderError }}
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">
                            Motivo de anulación (obligatorio)
                        </label>
                        <input type="text" wire:model="cancelOrderReason"
                               placeholder="{{ $isTakeaway ? 'Ej: Cliente desistió del pedido...' : 'Ej: Cliente se retiró, error de mesa...' }}"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm focus:outline-none focus:ring-2 focus:ring-rose-500">
                    </div>

                    @if ($sentCount > 0)
                        <div class="space-y-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">
                                Destino de platos ya enviados a cocina
                            </label>
                            <div class="grid grid-cols-1 gap-2">
                                <button type="button" wire:click="$set('cancelOrderResolution', 'restock')"
                                        class="text-left px-3.5 py-2.5 rounded-xl border-2 text-xs font-bold transition cursor-pointer {{ $cancelOrderResolution === 'restock' ? 'bg-emerald-50 dark:bg-emerald-950/50 border-emerald-500 text-emerald-800 dark:text-emerald-200' : 'bg-white dark:bg-[#121110] border-stone-200 dark:border-stone-700 text-stone-700 dark:text-stone-300' }}">
                                    Devolución (No se preparó - Devuelve al stock)
                                </button>
                                <button type="button" wire:click="$set('cancelOrderResolution', 'waste')"
                                        class="text-left px-3.5 py-2.5 rounded-xl border-2 text-xs font-bold transition cursor-pointer {{ $cancelOrderResolution === 'waste' ? 'bg-rose-50 dark:bg-rose-950/50 border-rose-500 text-rose-800 dark:text-rose-200' : 'bg-white dark:bg-[#121110] border-stone-200 dark:border-stone-700 text-stone-700 dark:text-stone-300' }}">
                                    Merma (Ya se cocinó - Registrar pérdida)
                                </button>
                            </div>
                        </div>
                    @endif

                    <div class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/70 space-y-1.5">
                        <label class="block text-xs font-bold uppercase tracking-wider text-amber-900 dark:text-amber-300">
                            PIN de Administrador (4 dígitos)
                        </label>
                        <input type="password" inputmode="numeric" maxlength="4" wire:model="cancelOrderAdminPin"
                               placeholder="••••"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-amber-300 dark:border-amber-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-base font-mono font-bold tracking-widest focus:outline-none focus:ring-2 focus:ring-rose-500">
                        <p class="text-[11px] text-amber-800 dark:text-amber-400">
                            {{ $isTakeaway ? 'Confirmación obligatoria de administrador para anular toda la orden Para Llevar.' : 'Confirmación obligatoria de administrador para anular toda la orden y liberar la mesa.' }}
                        </p>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button type="button" wire:click="closeCancelOrderModal"
                                class="px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-800 dark:text-stone-200 font-semibold text-sm cursor-pointer">
                            Volver
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                            Confirmar Anulación Total
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL 3: Cobro de Mesa (Admin y Cajero) --}}
    @if ($showCheckoutModal && $canCharge)
        <div wire:key="pos-modal-checkout" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/65 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-lg overflow-hidden">
                <div class="px-6 py-4 bg-[#181614] text-white flex items-center justify-between gap-3">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-10 h-10 rounded-xl bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center text-xl shrink-0">
                            🧾
                        </span>
                        <div class="min-w-0">
                            <h2 class="text-lg font-bold truncate">
                                {{ $isTakeaway ? 'Cobrar Pedido Para Llevar' : 'Cobrar ' . $order->table_name }}
                            </h2>
                            <p class="text-xs text-stone-400 font-mono">
                                @if ($isTakeaway)
                                    {{ $order->table_name }} &middot;
                                @endif
                                Orden #{{ $order->id }} &middot; {{ $activeItems->sum('quantity') }} ítem(s)
                            </p>
                        </div>
                    </div>
                    <button wire:click="closeCheckoutModal" class="text-stone-400 hover:text-white text-2xl leading-none cursor-pointer shrink-0">&times;</button>
                </div>

                <div class="p-6 space-y-5">
                    <div class="text-center p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800">
                        <div class="text-xs uppercase font-bold text-emerald-700 dark:text-emerald-400 flex items-center justify-center gap-1.5">
                            <span>💰</span>
                            <span>Total a Pagar</span>
                        </div>
                        <div class="text-3xl font-bold font-mono tabular-nums text-emerald-900 dark:text-emerald-200 mt-1">{{ $settings->formatMoney($order->total) }}</div>
                    </div>

                    @if ($checkoutError)
                        <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-bold">
                            {{ $checkoutError }}
                        </div>
                    @endif

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-2">
                            Método de Pago
                        </label>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            @foreach (['Efectivo', 'Nequi', 'Daviplata', 'Datáfono', 'Pago Mixto'] as $method)
                                <button wire:click="$set('paymentMethod', '{{ $method }}')"
                                        class="px-3 py-2.5 rounded-xl text-xs font-bold border-2 active:scale-95 transition cursor-pointer inline-flex items-center justify-center gap-1.5 {{ $paymentMethod === $method ? 'bg-[#B45309] dark:bg-[#D97706] text-white border-[#B45309] shadow-sm shadow-amber-900/15' : 'bg-white dark:bg-[#121110] text-stone-700 dark:text-stone-300 border-stone-200 dark:border-stone-700 hover:border-stone-400' }}">
                                    <span class="text-sm leading-none">{{ \App\Support\MenuIcon::forPaymentMethod($method) }}</span>
                                    <span>{{ $method === 'Pago Mixto' ? 'Mixto' : $method }}</span>
                                </button>
                            @endforeach
                        </div>
                    </div>

                    @if ($paymentMethod === 'Efectivo')
                        <div class="space-y-2">
                            <label class="block text-xs font-bold text-stone-600 dark:text-stone-400">💵 Recibido con ({{ $settings->currency_code }})</label>
                            <input type="number" wire:model.live="cashReceived" min="0" step="500"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-base font-mono font-bold focus:outline-none focus:ring-2 focus:ring-emerald-500">
                            @php
                                $change = (float) ($cashReceived !== '' ? $cashReceived : 0) - (float) $order->total;
                            @endphp
                            <div class="flex items-center justify-between text-sm pt-1">
                                <span class="text-stone-500 dark:text-stone-400 inline-flex items-center gap-1.5">
                                    <span>🪙</span>
                                    <span>Cambio / Devuelta:</span>
                                </span>
                                <span class="font-mono font-bold tabular-nums {{ $change >= 0 ? 'text-emerald-700 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                    {{ $settings->formatMoney(max(0, $change)) }}
                                </span>
                            </div>
                        </div>
                    @elseif ($paymentMethod === 'Pago Mixto')
                        <div class="space-y-3 bg-[#F7F5F2] dark:bg-[#121110] p-4 rounded-xl border border-stone-200 dark:border-[#292522]">
                            <div class="space-y-2">
                                <div class="grid grid-cols-2 gap-2">
                                    <select wire:model.live="mixedMethod1" class="px-3 py-2 rounded-lg border border-stone-300 dark:border-stone-700 text-xs font-bold bg-white dark:bg-[#181614] text-stone-900 dark:text-stone-100">
                                        <option value="Efectivo">Efectivo</option>
                                        <option value="Nequi">Nequi</option>
                                        <option value="Daviplata">Daviplata</option>
                                        <option value="Datáfono">Datáfono</option>
                                    </select>
                                    <input type="number" wire:model="mixedAmount1" min="0" step="500" placeholder="Monto 1"
                                           class="px-3 py-2 rounded-lg border border-stone-300 dark:border-stone-700 text-sm font-mono font-bold bg-white dark:bg-[#181614] text-stone-900 dark:text-stone-100">
                                </div>
                                @if ($mixedMethod1 !== 'Efectivo')
                                    <div class="space-y-1">
                                        <label class="block text-[11px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400">
                                            Últimos 6 dígitos de referencia ({{ $mixedMethod1 }})
                                        </label>
                                        <input type="text"
                                               inputmode="numeric"
                                               maxlength="6"
                                               wire:model="mixedReference1"
                                               placeholder="000000"
                                               class="w-full px-3.5 py-2 rounded-xl border border-sky-300 dark:border-sky-800 bg-white dark:bg-[#181614] text-stone-900 dark:text-white font-mono text-lg tracking-[0.25em] text-center font-bold focus:outline-none focus:ring-2 focus:ring-amber-600/40">
                                        @error('mixedReference1')
                                            <p class="text-[11px] text-rose-600 dark:text-rose-400 font-semibold">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endif
                            </div>

                            <div class="space-y-2 pt-2 border-t border-stone-200/80 dark:border-[#292522]">
                                <div class="grid grid-cols-2 gap-2">
                                    <select wire:model.live="mixedMethod2" class="px-3 py-2 rounded-lg border border-stone-300 dark:border-stone-700 text-xs font-bold bg-white dark:bg-[#181614] text-stone-900 dark:text-stone-100">
                                        <option value="Nequi">Nequi</option>
                                        <option value="Efectivo">Efectivo</option>
                                        <option value="Daviplata">Daviplata</option>
                                        <option value="Datáfono">Datáfono</option>
                                    </select>
                                    <input type="number" wire:model="mixedAmount2" min="0" step="500" placeholder="Monto 2"
                                           class="px-3 py-2 rounded-lg border border-stone-300 dark:border-stone-700 text-sm font-mono font-bold bg-white dark:bg-[#181614] text-stone-900 dark:text-stone-100">
                                </div>
                                @if ($mixedMethod2 !== 'Efectivo')
                                    <div class="space-y-1">
                                        <label class="block text-[11px] font-bold uppercase tracking-wider text-sky-700 dark:text-sky-400">
                                            Últimos 6 dígitos de referencia ({{ $mixedMethod2 }})
                                        </label>
                                        <input type="text"
                                               inputmode="numeric"
                                               maxlength="6"
                                               wire:model="mixedReference2"
                                               placeholder="000000"
                                               class="w-full px-3.5 py-2 rounded-xl border border-sky-300 dark:border-sky-800 bg-white dark:bg-[#181614] text-stone-900 dark:text-white font-mono text-lg tracking-[0.25em] text-center font-bold focus:outline-none focus:ring-2 focus:ring-amber-600/40">
                                        @error('mixedReference2')
                                            <p class="text-[11px] text-rose-600 dark:text-rose-400 font-semibold">{{ $message }}</p>
                                        @enderror
                                    </div>
                                @endif
                            </div>
                        </div>
                    @else
                        {{-- Pago digital único: exige últimos 6 dígitos de comprobante --}}
                        <div class="p-4 rounded-xl bg-sky-50/70 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800/70 space-y-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-sky-800 dark:text-sky-300">
                                Últimos 6 dígitos de referencia
                            </label>
                            <input type="text"
                                   inputmode="numeric"
                                   maxlength="6"
                                   wire:model="paymentReference"
                                   placeholder="000000"
                                   autofocus
                                   class="w-full px-4 py-3 rounded-xl border border-sky-300 dark:border-sky-700 bg-white dark:bg-[#121110] text-stone-900 dark:text-white font-mono text-lg tracking-[0.25em] text-center font-bold focus:outline-none focus:ring-2 focus:ring-amber-600/40">
                            @error('paymentReference')
                                <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold">{{ $message }}</p>
                            @else
                                <p class="text-[11px] text-sky-700/80 dark:text-sky-300/80">
                                    Obligatorio para conciliar el pago de {{ $paymentMethod }} en cierre de caja.
                                </p>
                            @enderror
                        </div>
                    @endif

                    @if (! $isTakeaway && ! $order->isSplitSubAccount())
                        <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border transition cursor-pointer {{ $keepTableOccupied ? 'bg-sky-50 dark:bg-sky-950/40 border-sky-300 dark:border-sky-800' : 'bg-[#F7F5F2] dark:bg-[#121110] border-stone-200 dark:border-[#292522] hover:border-stone-300 dark:hover:border-stone-700' }}">
                            <div class="min-w-0">
                                <div class="text-xs sm:text-sm font-bold text-stone-900 dark:text-stone-100 leading-snug">
                                    Mantener mesa ocupada (Cliente esperando / comiendo)
                                </div>
                                <div class="text-[11px] text-stone-500 dark:text-stone-400 mt-0.5">
                                    La cuenta quedará pagada en caja, pero la mesa seguirá marcada como Pagada en el mapa hasta liberarla.
                                </div>
                            </div>
                            <span class="relative inline-flex items-center shrink-0">
                                <input type="checkbox" wire:model.live="keepTableOccupied" class="sr-only peer">
                                <span class="w-11 h-6 rounded-full bg-stone-300 dark:bg-stone-700 peer-checked:bg-sky-600 transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-5 after:h-5 after:rounded-full after:bg-white after:shadow-sm after:transition-transform peer-checked:after:translate-x-5"></span>
                            </span>
                        </label>
                    @endif
                </div>

                <div class="px-6 py-4 bg-[#F7F5F2] dark:bg-[#121110] border-t border-stone-200 dark:border-[#292522] flex items-center justify-end gap-2.5">
                    <button wire:click="closeCheckoutModal"
                            class="min-h-[42px] px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 border border-stone-200/80 dark:border-stone-700 text-stone-700 dark:text-stone-200 font-semibold text-sm transition-all duration-150 ease-out active:scale-[0.98] cursor-pointer">
                        Cancelar
                    </button>
                    <button wire:click="confirmPayment"
                            class="min-h-[42px] px-6 py-2.5 rounded-xl bg-gradient-to-r from-emerald-500 to-teal-500 hover:from-emerald-600 hover:to-teal-600 active:scale-[0.98] text-white font-semibold tracking-wide text-sm shadow-md shadow-emerald-500/25 transition-all duration-150 ease-out cursor-pointer">
                        Confirmar Cobro
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL 4: Comanda Térmica de Cocina (80mm) --}}
    @if ($showKitchenModal)
        @php
            $kitchenItems = $order->items->whereIn('id', $kitchenItemIds);
        @endphp
        <div wire:key="pos-modal-kitchen" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/75 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-sm overflow-hidden">
                <div class="px-5 py-3 bg-[#181614] text-white flex items-center justify-between">
                    <span class="text-xs font-bold uppercase tracking-wider text-amber-400">Comanda Térmica 80mm</span>
                    <button wire:click="closeKitchenModal" class="text-stone-400 hover:text-white text-xl leading-none cursor-pointer">&times;</button>
                </div>

                <div class="p-5 bg-[#F7F5F2] dark:bg-[#0E0D0C] max-h-[65vh] overflow-y-auto">
                    <div id="printable-kitchen-ticket" class="printable-ticket mx-auto bg-white border border-dashed border-stone-400 p-4 font-mono text-xs text-stone-950 space-y-3 shadow-xs">
                        <div class="text-center border-b-2 border-dashed border-stone-900 pb-2.5">
                            @if ($logoUrl)
                                <img src="{{ $logoUrl }}" alt="{{ $settings->business_name }}" class="w-12 h-12 object-contain mx-auto mb-1.5 rounded-lg">
                            @endif
                            <div class="font-bold text-sm uppercase">{{ $settings->business_name }}</div>
                            <div class="font-bold text-base tracking-wide mt-0.5">*** COMANDA COCINA ***</div>
                            <div class="text-lg font-bold mt-1">{{ mb_strtoupper($order->table_name) }}</div>
                            <div class="text-[11px] mt-0.5">Orden #{{ $order->id }} · {{ now()->format('d/m/Y h:i A') }}</div>
                        </div>

                        <div class="space-y-3 divide-y divide-dashed divide-stone-400">
                            @foreach ($kitchenItems as $kItem)
                                <div class="pt-2 first:pt-0">
                                    <div class="text-base font-bold uppercase leading-tight">
                                        {{ $kItem->quantity }}x {{ $kItem->product->name }}
                                    </div>

                                    @foreach ($kItem->modifiers as $mod)
                                        @if ($mod->type === 'remove')
                                            <div class="mt-1 text-sm font-bold uppercase bg-stone-900 text-white px-2 py-0.5">
                                                *** SIN {{ mb_strtoupper($mod->originalIngredient?->name ?? '') }} ***
                                            </div>
                                        @elseif ($mod->type === 'swap')
                                            <div class="mt-1 text-sm font-bold uppercase bg-stone-900 text-white px-2 py-0.5">
                                                *** CAMBIO: {{ mb_strtoupper($mod->replacementIngredient?->name ?? '') }} ***
                                            </div>
                                        @elseif ($mod->type === 'extra')
                                            <div class="mt-1 text-sm font-bold uppercase border-2 border-stone-900 px-2 py-0.5">
                                                *** + EXTRA: {{ mb_strtoupper($mod->replacementIngredient?->name ?? '') }} ***
                                            </div>
                                        @endif
                                    @endforeach

                                    @if ($kItem->notes)
                                        <div class="mt-1.5 text-xs font-bold uppercase border-l-4 border-stone-900 pl-2">
                                            NOTA: {{ $kItem->notes }}
                                        </div>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        <div class="border-t-2 border-dashed border-stone-900 pt-2 text-center text-[11px] font-bold">
                            --- INVENTARIO DESCONTADO ---
                        </div>
                    </div>
                </div>

                <div class="px-5 py-4 bg-[#F7F5F2] dark:bg-[#121110] border-t border-stone-200 dark:border-[#292522] flex items-center gap-2.5">
                    <button onclick="window.print()"
                            class="flex-1 px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-900 dark:text-stone-100 font-semibold text-sm cursor-pointer">
                        Imprimir Comanda
                    </button>
                    <button wire:click="backToTables"
                            class="flex-1 px-4 py-2.5 rounded-xl bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] text-white font-semibold text-sm cursor-pointer">
                        Volver a Mesas
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL 5: Recibo de Venta --}}
    @if ($showReceiptModal)
        <div wire:key="pos-modal-receipt" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/75 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-md overflow-hidden">
                {{-- Encabezado visual de éxito (NO imprimible, fuera de #printable-receipt) --}}
                <div class="px-6 py-4 bg-gradient-to-r from-emerald-600 to-teal-600 text-white flex items-center gap-3">
                    <span class="w-10 h-10 rounded-full bg-white/20 flex items-center justify-center text-xl shrink-0">
                        ✅
                    </span>
                    <div class="min-w-0">
                        <h2 class="text-base font-extrabold leading-tight">¡Pago Confirmado!</h2>
                        <p class="text-xs text-emerald-50/90 truncate">
                            {{ $order->table_name }} &middot; {{ $order->payment_method }}
                            @if ($order->reference)
                                &middot; Ref: #{{ $order->reference }}
                            @endif
                        </p>
                    </div>
                </div>

                <div id="printable-receipt" class="printable-ticket p-6 bg-white font-mono text-sm text-stone-900 space-y-4">
                    <div class="text-center border-b border-dashed border-stone-300 pb-3">
                        @if ($logoUrl)
                            <img src="{{ $logoUrl }}" alt="{{ $settings->business_name }}" class="w-12 h-12 object-contain mx-auto mb-1.5 rounded-lg">
                        @endif
                        <div class="text-lg font-bold uppercase">{{ $settings->business_name }}</div>
                        @if ($settings->tax_id)
                            <div class="text-[11px] text-stone-600">NIT/RUT: {{ $settings->tax_id }}</div>
                        @endif
                        @if ($settings->address)
                            <div class="text-[11px] text-stone-600">{{ $settings->address }}</div>
                        @endif
                        @if ($settings->phone)
                            <div class="text-[11px] text-stone-600">Tel: {{ $settings->phone }}</div>
                        @endif
                        <div class="text-xs text-stone-500 mt-0.5">RECIBO DE VENTA</div>
                        <div class="text-xs mt-1">
                            Orden #{{ $order->id }} · {{ $order->table_name }}
                        </div>
                        <div class="text-xs text-stone-500">
                            {{ $order->paid_at?->format('d/m/Y h:i A') ?? now()->format('d/m/Y h:i A') }}
                        </div>
                    </div>

                    <div class="space-y-2.5 border-b border-dashed border-stone-300 pb-3">
                        @foreach ($activeItems as $item)
                            <div>
                                <div class="flex justify-between font-bold">
                                    <span>{{ $item->quantity }}x {{ $item->product->name }}</span>
                                    <span class="tabular-nums">{{ $settings->formatMoney($item->line_total) }}</span>
                                </div>
                                @foreach ($item->modifiers as $mod)
                                    <div class="text-xs pl-3 text-stone-600">
                                        @if ($mod->type === 'remove')
                                            - SIN {{ $mod->originalIngredient?->name }}
                                        @elseif ($mod->type === 'swap')
                                            * CAMBIO {{ $mod->originalIngredient?->name }} -> {{ $mod->replacementIngredient?->name }}
                                        @elseif ($mod->type === 'extra')
                                            + EXTRA {{ $mod->replacementIngredient?->name }} ({{ $settings->formatMoney($mod->extra_price) }})
                                        @endif
                                    </div>
                                @endforeach
                                @if ($item->notes)
                                    <div class="text-xs pl-3 italic text-stone-600">Nota: {{ $item->notes }}</div>
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <div class="space-y-1 text-xs">
                        <div class="flex justify-between text-base font-bold">
                            <span>TOTAL PAGADO</span>
                            <span class="tabular-nums">{{ $settings->formatMoney($order->total) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>Método de pago:</span>
                            <span class="font-bold">{{ $order->payment_method }}</span>
                        </div>
                        @if ($order->reference)
                            <div class="flex justify-between">
                                <span>Referencia:</span>
                                <span class="font-bold">Ref: #{{ $order->reference }}</span>
                            </div>
                        @endif
                        @if (isset($order->payment_details['change']) && $order->payment_details['change'] > 0)
                            <div class="flex justify-between">
                                <span>Cambio:</span>
                                <span class="font-bold tabular-nums">{{ $settings->formatMoney($order->payment_details['change']) }}</span>
                            </div>
                        @endif
                        <div class="pt-2 text-center text-[11px] text-emerald-700 font-sans font-bold">
                            &#10003; Pago confirmado e inventario sincronizado
                        </div>
                        @if ($settings->ticket_footer)
                            <div class="pt-1 text-center text-[11px] text-stone-600">
                                {{ $settings->ticket_footer }}
                            </div>
                        @endif
                    </div>
                </div>

                <div class="px-6 py-4 bg-[#F7F5F2] dark:bg-[#121110] border-t border-stone-200 dark:border-[#292522] flex items-center justify-between gap-3">
                    <button onclick="window.print()"
                            class="flex-1 px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-800 dark:text-stone-100 font-semibold text-sm cursor-pointer">
                        Imprimir Recibo
                    </button>
                    <button wire:click="backToTables"
                            class="flex-1 px-4 py-2.5 rounded-xl bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] text-white font-semibold text-sm cursor-pointer">
                        Volver a Mesas
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL 6: Cambiar de Mesa (Table Transfer) --}}
    @if ($showTransferModal)
        <div wire:key="pos-modal-transfer" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/70 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-[#181614] text-white flex items-center justify-between gap-3">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-widest text-amber-400">Traslado de Mesa</div>
                        <h2 class="text-lg font-bold">Cambiar {{ $order->table_name }}</h2>
                    </div>
                    <button type="button" wire:click="closeTransferModal" class="text-stone-400 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <div class="p-6 space-y-4">
                    <p class="text-xs text-stone-500 dark:text-stone-400">
                        Selecciona una mesa libre para mover esta cuenta y todos sus ítems sin afectar cocina ni inventario.
                    </p>

                    @if ($transferError)
                        <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-bold">
                            {{ $transferError }}
                        </div>
                    @endif

                    @if (empty($availableTables))
                        <div class="p-6 rounded-xl bg-[#F7F5F2] dark:bg-[#121110] border border-stone-200 dark:border-[#292522] text-center text-xs font-semibold text-stone-500 dark:text-stone-400">
                            No hay otras mesas libres en este momento.
                        </div>
                    @else
                        <div class="grid grid-cols-3 gap-2.5 max-h-64 overflow-y-auto pos-scroll pr-0.5">
                            @foreach ($availableTables as $tableNum)
                                <button type="button"
                                        wire:key="transfer-table-{{ $tableNum }}"
                                        wire:click="transferTable({{ $tableNum }})"
                                        class="p-3 rounded-xl border border-stone-200 dark:border-stone-700 bg-[#F7F5F2] dark:bg-[#121110] hover:border-emerald-500 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 active:scale-95 transition cursor-pointer flex flex-col items-center gap-1">
                                    <span class="font-mono font-extrabold text-lg text-stone-900 dark:text-white leading-none">
                                        {{ str_pad((string) $tableNum, 2, '0', STR_PAD_LEFT) }}
                                    </span>
                                    <span class="text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                        Mesa {{ $tableNum }}
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="px-6 py-4 bg-[#F7F5F2] dark:bg-[#121110] border-t border-stone-200 dark:border-[#292522] flex justify-end">
                    <button type="button" wire:click="closeTransferModal"
                            class="px-4 py-2 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-800 dark:text-stone-200 font-semibold text-sm cursor-pointer">
                        Cancelar
                    </button>
                </div>
            </div>
        </div>
    @endif

    {{-- MODAL 7: Dividir Cuenta por Ítems (Split Bill) --}}
    @if ($showSplitModal)
        <div wire:key="pos-modal-split" class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/70 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-4 bg-[#181614] text-white flex items-center justify-between gap-3 shrink-0">
                    <div>
                        <div class="text-[10px] font-bold uppercase tracking-widest text-amber-400">División de Cuenta</div>
                        <h2 class="text-lg font-bold">✂️ Dividir {{ $order->table_name }}</h2>
                    </div>
                    <button type="button" wire:click="closeSplitModal" class="text-stone-400 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <div class="p-5 overflow-y-auto pos-scroll space-y-3 flex-1 min-h-0">
                    <p class="text-xs text-stone-500 dark:text-stone-400">
                        Elige qué ítems separar hacia una nueva cuenta independiente. El inventario y cocina permanecen intactos sin doble descuento.
                    </p>

                    @if ($splitError)
                        <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/50 border border-rose-200 dark:border-rose-800 text-rose-700 dark:text-rose-300 text-xs font-bold">
                            {{ $splitError }}
                        </div>
                    @endif

                    <div class="space-y-2">
                        @foreach ($activeItems as $sItem)
                            @php
                                $selectedQty = (int) ($splitQuantities[$sItem->id] ?? 0);
                                $unitEffective = (float) $sItem->unit_price + (float) $sItem->modifiers_price;
                                $sEmoji = \App\Support\MenuIcon::for($sItem->product?->category?->name, $sItem->product?->name);
                            @endphp
                            <div wire:key="split-row-{{ $sItem->id }}"
                                 class="p-3 rounded-xl border transition flex items-center justify-between gap-3 {{ $selectedQty > 0 ? 'bg-amber-50/70 dark:bg-amber-950/30 border-amber-300 dark:border-amber-700/60' : 'bg-[#F7F5F2] dark:bg-[#121110] border-stone-200 dark:border-[#292522]' }}">
                                <div class="flex items-start gap-2.5 min-w-0 flex-1">
                                    <span class="w-8 h-8 rounded-lg bg-[#B45309]/10 dark:bg-[#D97706]/12 border border-amber-600/25 flex items-center justify-center text-base shrink-0">
                                        {{ $sEmoji }}
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <div class="font-bold text-sm text-stone-900 dark:text-stone-100 leading-snug truncate">
                                            {{ $sItem->product?->name }}
                                        </div>
                                        <div class="text-[11px] font-mono text-stone-500 dark:text-stone-400">
                                            {{ $settings->formatMoney($unitEffective) }} c/u &middot; Disp: {{ $sItem->quantity }}
                                        </div>
                                        @if ($sItem->modifiers->isNotEmpty())
                                            <div class="flex flex-wrap gap-1 mt-1">
                                                @foreach ($sItem->modifiers as $mod)
                                                    <span class="px-1.5 py-0.5 rounded text-[10px] font-semibold bg-white dark:bg-[#181614] border border-stone-200 dark:border-stone-700 text-stone-600 dark:text-stone-300">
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
                                    </div>
                                </div>

                                <div class="shrink-0 flex items-center gap-2">
                                    <button type="button"
                                            wire:click="decrementSplitItem({{ $sItem->id }})"
                                            @disabled($selectedQty <= 0)
                                            class="w-8 h-8 rounded-lg bg-white dark:bg-[#181614] border border-stone-300 dark:border-stone-700 font-bold text-stone-800 dark:text-stone-100 disabled:opacity-40 active:scale-95 transition cursor-pointer">&minus;</button>
                                    <span class="w-7 text-center font-mono font-bold text-sm tabular-nums {{ $selectedQty > 0 ? 'text-[#B45309] dark:text-amber-400' : 'text-stone-500' }}">
                                        {{ $selectedQty }}
                                    </span>
                                    <button type="button"
                                            wire:click="incrementSplitItem({{ $sItem->id }})"
                                            @disabled($selectedQty >= $sItem->quantity)
                                            class="w-8 h-8 rounded-lg bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] text-white font-bold disabled:opacity-40 active:scale-95 transition cursor-pointer">+</button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="px-6 py-4 bg-[#F7F5F2] dark:bg-[#121110] border-t border-stone-200 dark:border-[#292522] space-y-3 shrink-0">
                    <div class="grid grid-cols-2 gap-3 text-center">
                        <div class="p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/35 border border-amber-200 dark:border-amber-800/60">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[#92400E] dark:text-amber-300">Nueva Cuenta ({{ $splitSelectedUnits }})</div>
                            <div class="text-lg font-mono font-bold tabular-nums text-[#B45309] dark:text-amber-400">
                                {{ $settings->formatMoney($splitSelectedTotal) }}
                            </div>
                        </div>
                        <div class="p-2.5 rounded-xl bg-white dark:bg-[#181614] border border-stone-200 dark:border-[#292522]">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">
                                {{ $isTakeaway ? 'Restante en Cuenta' : 'Restante en Mesa' }}
                            </div>
                            <div class="text-lg font-mono font-bold tabular-nums text-stone-900 dark:text-stone-100">
                                {{ $settings->formatMoney($splitRemainingTotal) }}
                            </div>
                        </div>
                    </div>

                    @if ($splitSelectedUnits >= $totalActiveUnits)
                        <p class="text-[11px] font-semibold text-amber-700 dark:text-amber-400 text-center">
                            Debe quedar al menos 1 ítem en la cuenta original.
                        </p>
                    @endif

                    <div class="flex items-center justify-end gap-2.5">
                        <button type="button" wire:click="closeSplitModal"
                                class="px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-800 dark:text-stone-200 font-semibold text-sm cursor-pointer">
                            Cancelar
                        </button>
                        <button type="button"
                                wire:click="splitOrder"
                                @disabled($splitSelectedUnits <= 0 || $splitSelectedUnits >= $totalActiveUnits)
                                class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-[#B45309] to-[#D97706] hover:from-[#92400E] hover:to-[#B45309] disabled:opacity-50 disabled:cursor-not-allowed active:scale-95 text-white font-bold text-sm shadow-sm transition cursor-pointer">
                            Crear Cuenta Dividida &rarr;
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

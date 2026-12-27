@php
    $logoUrl = $settings->logoUrl();
    $resolveItemIcon = static fn (?string $categoryName, ?string $productName = null): string => \App\Support\MenuIcon::for($categoryName, $productName);
@endphp
<div class="space-y-4 md:space-y-5">
    {{-- ========================================================== --}}
    {{-- VISTA DESKTOP / MAC (hidden md:block) — HERO + TARJETAS    --}}
    {{-- ========================================================== --}}
    <div class="hidden md:block space-y-5">
        {{-- Cabecera Hero completa --}}
        <section class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-[#121417] via-[#1A1D24] to-[#121417] text-white border border-stone-800/90 shadow-xl p-7">
            <div class="pointer-events-none absolute -top-24 -right-24 w-64 h-64 rounded-full bg-orange-600/20 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-24 -left-16 w-56 h-56 rounded-full bg-amber-500/10 blur-3xl"></div>

            <div class="relative flex items-center justify-between gap-6">
                <div class="flex items-center gap-4 min-w-0">
                    @if ($logoUrl)
                        <img src="{{ $logoUrl }}" alt="{{ $settings->business_name }}"
                             class="w-16 h-16 rounded-2xl object-cover ring-2 ring-white/10 shadow-lg shrink-0 bg-white/5">
                    @else
                        <div class="w-16 h-16 rounded-2xl bg-gradient-to-br from-orange-500 to-amber-600 text-white font-extrabold text-xl flex items-center justify-center shadow-lg shadow-orange-600/30 shrink-0">
                            {{ mb_strtoupper(mb_substr($settings->business_name, 0, 2)) }}
                        </div>
                    @endif

                    <div class="space-y-1.5 min-w-0">
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-orange-500/15 border border-orange-500/30 text-orange-300 text-[11px] font-bold uppercase tracking-wider">
                            <span class="w-1.5 h-1.5 rounded-full bg-orange-400"></span>
                            Carta Digital
                        </span>
                        <h1 class="text-3xl font-extrabold tracking-tight leading-tight truncate">
                            {{ $settings->business_name }}
                        </h1>
                        <p class="text-sm text-stone-400 max-w-lg">
                            Explora precios, descripciones e ingredientes frescos de nuestra cocina al instante.
                        </p>
                    </div>
                </div>

                {{-- Buscador spotlight desktop --}}
                <div class="relative w-80 shrink-0">
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z" />
                    </svg>
                    <input type="text"
                           wire:key="catalog-search-desktop"
                           wire:model.live.debounce.250ms="search"
                           placeholder="Buscar plato o bebida..."
                           class="w-full pl-10 pr-10 py-3 rounded-xl bg-white/10 hover:bg-white/15 focus:bg-[#121418] border border-white/15 focus:border-orange-500 text-white placeholder:text-stone-400 text-sm shadow-inner focus:outline-none focus:ring-2 focus:ring-orange-500/50 transition">
                    @if (trim($search) !== '')
                        <button type="button"
                                wire:click="$set('search', '')"
                                title="Limpiar búsqueda"
                                aria-label="Limpiar búsqueda"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-xs font-bold transition cursor-pointer">
                            &#10005;
                        </button>
                    @endif
                </div>
            </div>
        </section>

        {{-- Barra sticky de pills de categorías (Desktop) --}}
        <div class="sticky top-16 z-30 backdrop-blur-md bg-[#F6F4EF]/90 dark:bg-[#0F1115]/90 -mx-6 px-6 py-3 border-b border-stone-200/80 dark:border-stone-800/80">
            <div class="flex items-center gap-2 overflow-x-auto no-scrollbar whitespace-nowrap">
                <button type="button"
                        wire:click="selectCategory(null)"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap active:scale-95 transition cursor-pointer {{ $selectedCategoryId === null ? 'bg-gradient-to-r from-orange-600 to-amber-600 text-white shadow-lg shadow-orange-600/20' : 'bg-white dark:bg-[#181B20] text-stone-700 dark:text-stone-300 border border-stone-200 dark:border-stone-800 hover:border-orange-500/50' }}">
                    <span>Todas</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold tabular-nums {{ $selectedCategoryId === null ? 'bg-white/20 text-white' : 'bg-stone-100 dark:bg-[#121418] text-stone-500 dark:text-stone-400' }}">
                        {{ $totalProductsCount }}
                    </span>
                </button>

                @foreach ($categories as $category)
                    @php
                        $isActiveCat = $selectedCategoryId === $category->id;
                        $catEmoji = $resolveItemIcon($category->name);
                    @endphp
                    <button type="button"
                            wire:click="selectCategory({{ $category->id }})"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-sm font-semibold whitespace-nowrap active:scale-95 transition cursor-pointer {{ $isActiveCat ? 'bg-gradient-to-r from-orange-600 to-amber-600 text-white shadow-lg shadow-orange-600/20' : 'bg-white dark:bg-[#181B20] text-stone-700 dark:text-stone-300 border border-stone-200 dark:border-stone-800 hover:border-orange-500/50' }}">
                        <span class="text-sm leading-none">{{ $catEmoji }}</span>
                        <span>{{ $category->name }}</span>
                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold tabular-nums {{ $isActiveCat ? 'bg-white/20 text-white' : 'bg-stone-100 dark:bg-[#121418] text-stone-500 dark:text-stone-400' }}">
                            {{ $category->active_products_count }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- Cuadrícula de tarjetas amplias (Desktop) --}}
        @if ($products->isEmpty())
            <div class="rounded-3xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-[#181B20] px-8 py-14 text-center space-y-3 shadow-sm">
                <p class="text-base font-bold text-stone-800 dark:text-stone-100">
                    No encontramos ese producto
                </p>
                @if (trim($search) !== '' || $selectedCategoryId !== null)
                    <button type="button"
                            wire:click="$set('search', ''); selectCategory(null)"
                            class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-500 hover:to-amber-500 active:scale-95 text-white text-sm font-semibold shadow-lg shadow-orange-600/20 transition cursor-pointer">
                        Ver toda la carta
                    </button>
                @endif
            </div>
        @else
            <div class="space-y-8 pt-1">
                @foreach ($groupedProducts as $group)
                    @php
                        $cat = $group['category'];
                        $items = $group['items'];
                        $catEmoji = $resolveItemIcon($cat->name);
                    @endphp
                    <section wire:key="catalog-desktop-group-{{ $cat->id }}" class="space-y-4">
                        <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-stone-200 dark:border-stone-800">
                            <div class="flex items-center gap-2.5">
                                <span class="w-9 h-9 rounded-xl bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-lg shrink-0">
                                    {{ $catEmoji }}
                                </span>
                                <h2 class="text-xl font-extrabold text-stone-900 dark:text-white tracking-tight">
                                    {{ $cat->name }}
                                </h2>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-full bg-stone-100 dark:bg-[#181B20] border border-stone-200 dark:border-stone-800 text-stone-500 dark:text-stone-400 text-xs font-mono font-bold tabular-nums">
                                {{ $items->count() }} {{ $items->count() === 1 ? 'opción' : 'opciones' }}
                            </span>
                        </div>

                        <div class="grid grid-cols-2 lg:grid-cols-3 gap-4">
                            @foreach ($items as $product)
                                @php
                                    $itemEmoji = $resolveItemIcon($product->category?->name, $product->name);
                                    $ingredientNames = $product->recipes
                                        ->map(fn ($r) => $r->ingredient?->name)
                                        ->filter()
                                        ->values();
                                @endphp
                                <article wire:key="catalog-desktop-card-{{ $product->id }}"
                                         class="group rounded-2xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-[#181B20] hover:border-orange-500/50 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-orange-500/10 transition-all duration-150 p-5 flex flex-col justify-between gap-4">
                                    <div class="space-y-3">
                                        {{-- Arriba: Ícono + nombre + badge de categoría --}}
                                        <div class="flex items-start gap-3">
                                            <span class="w-10 h-10 rounded-xl bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-xl shrink-0">
                                                {{ $itemEmoji }}
                                            </span>
                                            <div class="min-w-0 flex-1 space-y-1">
                                                <h3 class="text-lg font-extrabold text-stone-900 dark:text-stone-100 leading-snug group-hover:text-orange-600 dark:group-hover:text-orange-400 transition">
                                                    {{ $product->name }}
                                                </h3>
                                                <div class="flex items-center gap-1.5 flex-wrap">
                                                    <span class="inline-block text-[10px] font-bold uppercase tracking-wider text-orange-600 dark:text-orange-400">
                                                        {{ $product->category?->name ?? 'General' }}
                                                    </span>
                                                    @if (! $product->requires_kitchen)
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-sky-500/10 border border-sky-500/25 text-sky-700 dark:text-sky-300 text-[10px] font-bold">
                                                            🥤 Directo
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>

                                        {{-- Centro: Descripción e ingredientes --}}
                                        @if (filled($product->description))
                                            <p class="text-sm text-stone-600 dark:text-stone-400 leading-relaxed">
                                                {{ $product->description }}
                                            </p>
                                        @endif

                                        @if ($ingredientNames->isNotEmpty())
                                            <div class="flex flex-wrap gap-1.5 pt-0.5">
                                                @foreach ($ingredientNames as $ingredientName)
                                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#F6F4EF] dark:bg-[#121418] text-stone-600 dark:text-stone-300 border border-stone-200/80 dark:border-stone-700/80">
                                                        {{ $ingredientName }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    {{-- Abajo: Línea divisoria y precio grande --}}
                                    <div class="pt-3.5 border-t border-stone-100 dark:border-stone-800/80 flex items-center justify-between gap-2">
                                        <span class="text-xl font-mono font-bold tabular-nums text-orange-600 dark:text-orange-400">
                                            {{ $settings->formatMoney($product->price) }}
                                        </span>
                                        <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-emerald-600 dark:text-emerald-400">
                                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                            Disponible
                                        </span>
                                    </div>
                                </article>
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </div>
        @endif
    </div>

    {{-- ========================================================== --}}
    {{-- VISTA MÓVIL (md:hidden) — MOSAICO INSTANTÁNEO + ACORDEÓN   --}}
    {{-- ========================================================== --}}
    @php
        $hasMobileSearch = trim($search) !== '';
        $mobileCategoriesMeta = $categories->mapWithKeys(fn ($c) => [
            $c->id => [
                'name' => $c->name,
                'icon' => $resolveItemIcon($c->name),
                'count' => (int) $c->active_products_count,
            ],
        ])->all();
    @endphp
    <div class="md:hidden space-y-4"
         x-data="{
             mobileCategoryId: null,
             categoriesMeta: @js($mobileCategoriesMeta)
         }">
        {{-- Barra sticky superior compacta --}}
        <div class="sticky top-16 z-30 backdrop-blur-md bg-white/95 dark:bg-[#0F1115]/95 border-b border-stone-200 dark:border-stone-800 -mx-3.5 -mt-4 px-3 py-2.5 space-y-2.5">
            <div class="relative">
                <svg class="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z" />
                </svg>
                <input type="text"
                       wire:key="catalog-search-mobile"
                       wire:model.live.debounce.250ms="search"
                       placeholder="Buscar plato o bebida..."
                       class="w-full pl-9 pr-9 py-2.5 rounded-xl bg-stone-100 dark:bg-[#181B20] border border-stone-200 dark:border-stone-700/80 focus:border-orange-500 text-stone-900 dark:text-white placeholder:text-stone-400 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500/40 transition">
                @if ($hasMobileSearch)
                    <button type="button"
                            wire:click="$set('search', '')"
                            title="Limpiar búsqueda"
                            aria-label="Limpiar búsqueda"
                            class="absolute right-2 top-1/2 -translate-y-1/2 w-6 h-6 rounded-lg bg-stone-200 dark:bg-stone-700 text-stone-600 dark:text-stone-200 flex items-center justify-center text-xs font-bold cursor-pointer">
                        &#10005;
                    </button>
                @endif
            </div>

            {{-- Barra de regreso instantánea cuando hay una categoría abierta (y no se está buscando) --}}
            <div x-cloak
                 x-show="mobileCategoryId !== null && !@js($hasMobileSearch)"
                 class="flex items-center justify-between gap-3 pt-0.5">
                <button type="button"
                        @click="mobileCategoryId = null"
                        class="inline-flex items-center gap-2 min-h-[40px] px-3.5 py-2 rounded-xl bg-orange-500/15 dark:bg-orange-500/20 border border-orange-500/40 text-orange-600 dark:text-orange-400 hover:bg-orange-500/25 font-bold text-sm shadow-sm active:scale-95 transition-all cursor-pointer shrink-0">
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

        {{-- Estado inicial: Mosaico de categorías 2 columnas (0ms cambio en cliente con Alpine) --}}
        <div x-show="mobileCategoryId === null && !@js($hasMobileSearch)"
             class="grid grid-cols-2 gap-3 pt-1">
            @foreach ($categories as $category)
                @php $catEmoji = $resolveItemIcon($category->name); @endphp
                <button type="button"
                        wire:key="catalog-mobile-tile-{{ $category->id }}"
                        @click="mobileCategoryId = {{ $category->id }}"
                        class="rounded-2xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-[#181B20] hover:border-orange-500/60 active:scale-[0.97] transition-all p-5 flex flex-col items-center justify-center text-center gap-2 shadow-xs cursor-pointer">
                    <div class="w-14 h-14 rounded-2xl bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-4xl">
                        {{ $catEmoji }}
                    </div>
                    <div class="font-bold text-stone-900 dark:text-white text-sm leading-snug">
                        {{ $category->name }}
                    </div>
                    <span class="px-2.5 py-0.5 rounded-full bg-stone-100 dark:bg-[#121418] border border-stone-200/80 dark:border-stone-800 text-stone-500 dark:text-stone-400 text-[11px] font-mono font-semibold tabular-nums">
                        {{ $category->active_products_count }} {{ $category->active_products_count === 1 ? 'opción' : 'opciones' }}
                    </span>
                </button>
            @endforeach
        </div>

        {{-- Lista filtrada instantáneamente en cliente (cero parpadeo) --}}
        <div x-cloak x-show="mobileCategoryId !== null || @js($hasMobileSearch)">
            @if ($allMatchingProducts->isEmpty())
                <div class="rounded-2xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-[#181B20] px-6 py-12 text-center space-y-3">
                    <p class="text-sm font-semibold text-stone-700 dark:text-stone-200">
                        No encontramos ese producto
                    </p>
                    <button type="button"
                            @click="mobileCategoryId = null; $wire.set('search', '')"
                            class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-500 active:scale-95 text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                        Ver toda la carta
                    </button>
                </div>
            @else
                {{-- Estado vacío si se toca una categoría sin productos activos --}}
                <div x-cloak
                     x-show="!@js($hasMobileSearch) && mobileCategoryId !== null && (categoriesMeta[mobileCategoryId]?.count ?? 0) === 0"
                     class="rounded-2xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-[#181B20] px-6 py-12 text-center space-y-3">
                    <p class="text-sm font-semibold text-stone-700 dark:text-stone-200">
                        Esta categoría aún no tiene productos activos
                    </p>
                    <button type="button"
                            @click="mobileCategoryId = null"
                            class="inline-flex items-center justify-center px-4 py-2 rounded-xl bg-orange-600 hover:bg-orange-500 active:scale-95 text-white text-sm font-semibold shadow-sm transition cursor-pointer">
                        Ver categorías
                    </button>
                </div>

                <div class="space-y-5">
                    @foreach ($mobileGroupedProducts as $group)
                        @php
                            $cat = $group['category'];
                            $items = $group['items'];
                        @endphp
                        <section wire:key="catalog-mobile-group-{{ $cat->id }}"
                                 x-show="@js($hasMobileSearch) || mobileCategoryId === {{ $cat->id }}"
                                 class="space-y-2">
                            @if ($hasMobileSearch)
                                <div class="flex items-center gap-2.5 px-1">
                                    <h2 class="text-xs font-bold tracking-wider uppercase text-orange-600 dark:text-orange-500 whitespace-nowrap">
                                        {{ $cat->name }} &middot; {{ $items->count() }}
                                    </h2>
                                    <div class="h-px flex-1 bg-stone-200 dark:bg-stone-800"></div>
                                </div>
                            @endif

                            <div class="rounded-2xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-[#181B20] divide-y divide-stone-100 dark:divide-stone-800/80 overflow-hidden shadow-xs">
                                @foreach ($items as $product)
                                    @php
                                        $itemEmoji = $resolveItemIcon($product->category?->name, $product->name);
                                        $ingredientNames = $product->recipes
                                            ->map(fn ($r) => $r->ingredient?->name)
                                            ->filter()
                                            ->values();
                                        $hasDetails = filled($product->description) || $ingredientNames->isNotEmpty();
                                        $previewText = filled($product->description)
                                            ? $product->description
                                            : ($ingredientNames->isNotEmpty() ? $ingredientNames->join(', ') : null);
                                    @endphp
                                    <div wire:key="catalog-mobile-row-{{ $product->id }}" x-data="{ open: false }">
                                        <button type="button"
                                                @click="open = !open"
                                                :aria-expanded="open.toString()"
                                                class="w-full text-left px-3.5 py-3 flex items-center justify-between gap-2.5 hover:bg-stone-50/80 dark:hover:bg-white/[0.03] active:bg-stone-100/70 dark:active:bg-white/[0.05] transition cursor-pointer">
                                            <div class="flex items-center gap-3 min-w-0 flex-1">
                                                <span class="w-9 h-9 rounded-xl bg-orange-500/10 border border-orange-500/20 flex items-center justify-center text-lg shrink-0">
                                                    {{ $itemEmoji }}
                                                </span>
                                                <div class="min-w-0 flex-1">
                                                    <div class="flex items-center gap-1.5 min-w-0">
                                                        <span class="font-semibold text-stone-900 dark:text-stone-100 text-sm leading-snug truncate">
                                                            {{ $product->name }}
                                                        </span>
                                                        @if (! $product->requires_kitchen)
                                                            <span class="shrink-0 inline-flex items-center px-1.5 py-0.5 rounded-full bg-sky-500/10 border border-sky-500/25 text-sky-700 dark:text-sky-300 text-[10px] font-bold">
                                                                🥤 Directo
                                                            </span>
                                                        @endif
                                                    </div>
                                                    @if ($previewText)
                                                        <div class="text-xs text-stone-500 dark:text-stone-400 truncate mt-0.5">
                                                            {{ $previewText }}
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>

                                            <div class="shrink-0 flex items-center gap-1.5">
                                                <span class="font-mono font-bold tabular-nums text-orange-600 dark:text-orange-400 text-sm whitespace-nowrap">
                                                    {{ $settings->formatMoney($product->price) }}
                                                </span>
                                                <svg class="w-4 h-4 transition-transform duration-150 shrink-0"
                                                     :class="open ? 'rotate-180 text-orange-500' : 'text-stone-400 dark:text-stone-500'"
                                                     fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </div>
                                        </button>

                                        <div x-show="open"
                                             x-cloak
                                             x-transition:enter="transition ease-out duration-150"
                                             x-transition:enter-start="opacity-0 -translate-y-1"
                                             x-transition:enter-end="opacity-100 translate-y-0"
                                             x-transition:leave="transition ease-in duration-100"
                                             x-transition:leave-start="opacity-100"
                                             x-transition:leave-end="opacity-0"
                                             class="bg-stone-50/80 dark:bg-[#12151A] px-4 py-3 border-t border-stone-100 dark:border-stone-800/70 space-y-2.5 text-sm">
                                            @if (filled($product->description))
                                                <p class="text-stone-600 dark:text-stone-300 leading-relaxed">
                                                    {{ $product->description }}
                                                </p>
                                            @endif

                                            @if ($ingredientNames->isNotEmpty())
                                                <div class="space-y-1.5">
                                                    <div class="text-[11px] font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400">
                                                        Ingredientes
                                                    </div>
                                                    <div class="flex flex-wrap gap-1.5">
                                                        @foreach ($ingredientNames as $ingredientName)
                                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-white dark:bg-[#181B20] text-stone-700 dark:text-stone-200 border border-stone-200 dark:border-stone-700/80">
                                                                {{ $ingredientName }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @endif

                                            @if (! $hasDetails)
                                                <p class="text-xs text-stone-500 dark:text-stone-400">
                                                    Producto de venta directa, sin ingredientes adicionales registrados.
                                                </p>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</div>

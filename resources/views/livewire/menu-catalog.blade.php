@php
    $logoUrl = $settings->logoUrl();
    $resolveCategoryIcon = function (?string $categoryName): array {
        $name = mb_strtolower((string) $categoryName);

        return match (true) {
            str_contains($name, 'hamburg') => ['bg' => 'bg-orange-500/10 text-orange-600 dark:text-orange-400', 'glyph' => 'M4 11h16M5 11a7 7 0 0114 0M5 15h14a1 1 0 010 2H5a1 1 0 010-2zM6 19h12'],
            str_contains($name, 'perro') => ['bg' => 'bg-amber-500/10 text-amber-600 dark:text-amber-400', 'glyph' => 'M5 12h14M6 9h12a3 3 0 010 6H6a3 3 0 010-6z'],
            str_contains($name, 'salchipapa') || str_contains($name, 'papa') || str_contains($name, 'acompa') => ['bg' => 'bg-yellow-500/10 text-yellow-600 dark:text-yellow-400', 'glyph' => 'M7 10l1 10h8l1-10H7zM9 10V5m3 5V4m3 6V6'],
            str_contains($name, 'bebida') || str_contains($name, 'jugo') => ['bg' => 'bg-sky-500/10 text-sky-600 dark:text-sky-400', 'glyph' => 'M7 7h10l-1.2 12a2 2 0 01-2 1.8H10.2a2 2 0 01-2-1.8L7 7zM12 7l2-4h3'],
            str_contains($name, 'postre') => ['bg' => 'bg-rose-500/10 text-rose-600 dark:text-rose-400', 'glyph' => 'M12 3l2.2 4.5 5 .7-3.6 3.5.8 5L12 14.4 7.6 16.7l.8-5L4.8 8.2l5-.7L12 3z'],
            default => ['bg' => 'bg-orange-500/10 text-orange-600 dark:text-orange-400', 'glyph' => 'M12 3c2.5 3 5 5.6 5 9a5 5 0 11-10 0c0-2.1 1.1-4.1 2.2-5.4.2 1.6 1 2.6 2 3.1-.1-2.5.3-4.7.8-6.7z'],
        };
    };
@endphp
<div class="space-y-4">
    {{-- 1. ENCABEZADO HERO COMPACTO --}}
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
                        Carta Digital
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight leading-tight">
                        {{ $settings->business_name }}
                    </h1>
                    <p class="text-xs sm:text-sm text-stone-400 max-w-md">
                        Explora precios, descripciones e ingredientes frescos de nuestra cocina al instante.
                    </p>
                </div>
            </div>

            {{-- Buscador spotlight --}}
            <div class="relative w-full md:w-80 shrink-0">
                <svg class="pointer-events-none absolute left-3.5 top-1/2 -translate-y-1/2 w-4 h-4 text-stone-400" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z" />
                </svg>
                <input type="text"
                       wire:model.live.debounce.250ms="search"
                       placeholder="Buscar platillo, bebida o postre..."
                       class="w-full pl-10 pr-10 py-3 rounded-xl bg-white/10 hover:bg-white/15 focus:bg-[#121418] border border-white/15 focus:border-orange-500 text-white placeholder:text-stone-400 text-sm shadow-inner focus:outline-none focus:ring-2 focus:ring-orange-500/50 transition">
                @if (trim($search) !== '')
                    <button type="button"
                            wire:click="$set('search', '')"
                            title="Limpiar búsqueda"
                            class="absolute right-2.5 top-1/2 -translate-y-1/2 w-6 h-6 rounded-lg bg-white/15 hover:bg-white/25 text-white flex items-center justify-center text-xs font-bold transition cursor-pointer">
                        &#10005;
                    </button>
                @endif
            </div>
        </div>
    </section>

    {{-- 2. BARRA DE CATEGORÍAS STICKY TIPO PILLS --}}
    <div class="sticky top-16 z-30 backdrop-blur-md bg-[#F6F4EF]/85 dark:bg-[#0F1115]/85 -mx-4 sm:-mx-6 px-4 sm:px-6 py-3 border-b border-stone-200/70 dark:border-stone-800/70">
        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar whitespace-nowrap">
            <button type="button"
                    wire:click="selectCategory(null)"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap active:scale-95 transition-all cursor-pointer {{ $selectedCategoryId === null ? 'bg-gradient-to-r from-orange-600 to-amber-600 text-white shadow-lg shadow-orange-600/20' : 'bg-white dark:bg-[#181B20] text-stone-700 dark:text-stone-300 border border-stone-200 dark:border-stone-800 hover:border-orange-500/50' }}">
                <span>Todas</span>
                <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold tabular-nums {{ $selectedCategoryId === null ? 'bg-white/20 text-white' : 'bg-stone-100 dark:bg-[#121418] text-stone-500 dark:text-stone-400' }}">
                    {{ $totalProductsCount }}
                </span>
            </button>

            @foreach ($categories as $category)
                @php $isActiveCat = $selectedCategoryId === $category->id; @endphp
                <button type="button"
                        wire:click="selectCategory({{ $category->id }})"
                        class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap active:scale-95 transition-all cursor-pointer {{ $isActiveCat ? 'bg-gradient-to-r from-orange-600 to-amber-600 text-white shadow-lg shadow-orange-600/20' : 'bg-white dark:bg-[#181B20] text-stone-700 dark:text-stone-300 border border-stone-200 dark:border-stone-800 hover:border-orange-500/50' }}">
                    <span>{{ $category->name }}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-mono font-bold tabular-nums {{ $isActiveCat ? 'bg-white/20 text-white' : 'bg-stone-100 dark:bg-[#121418] text-stone-500 dark:text-stone-400' }}">
                        {{ $category->active_products_count }}
                    </span>
                </button>
            @endforeach
        </div>
    </div>

    {{-- 3. TARJETAS DE PLATILLOS ESTILO CARTA PREMIUM --}}
    @if ($products->isEmpty())
        <div class="bg-white dark:bg-[#181B20] rounded-3xl border border-stone-200 dark:border-stone-800 p-12 text-center space-y-3 shadow-sm">
            <div class="w-14 h-14 mx-auto rounded-2xl bg-stone-100 dark:bg-[#121418] text-stone-400 flex items-center justify-center">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 110-15 7.5 7.5 0 010 15z" />
                </svg>
            </div>
            <h2 class="text-lg font-bold text-stone-900 dark:text-stone-100">Sin resultados para tu búsqueda</h2>
            <p class="text-xs sm:text-sm text-stone-500 dark:text-stone-400 max-w-sm mx-auto">
                No encontramos platillos que coincidan con «{{ $search }}».
            </p>
            @if (trim($search) !== '' || $selectedCategoryId !== null)
                <div class="pt-1">
                    <button type="button"
                            wire:click="$set('search', ''); selectCategory(null)"
                            class="px-5 py-2.5 rounded-xl bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-500 hover:to-amber-500 active:scale-95 text-white font-semibold text-sm shadow-lg shadow-orange-600/20 transition cursor-pointer">
                        Limpiar búsqueda
                    </button>
                </div>
            @endif
        </div>
    @elseif ($selectedCategoryId === null)
        {{-- Vista "Todas": Agrupada visualmente por categoría --}}
        <div class="space-y-8 pt-2">
            @foreach ($groupedProducts as $group)
                @php
                    $cat = $group['category'];
                    $items = $group['items'];
                    $catIcon = $resolveCategoryIcon($cat->name);
                @endphp
                <section wire:key="catalog-group-{{ $cat->id }}" class="space-y-4">
                    <div class="flex items-center justify-between gap-3 pb-2.5 border-b border-stone-200 dark:border-stone-800">
                        <div class="flex items-center gap-2.5">
                            <span class="w-8 h-8 rounded-xl {{ $catIcon['bg'] }} flex items-center justify-center shrink-0">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $catIcon['glyph'] }}" />
                                </svg>
                            </span>
                            <h2 class="text-lg sm:text-xl font-extrabold text-stone-900 dark:text-white tracking-tight">
                                {{ $cat->name }}
                            </h2>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full bg-stone-100 dark:bg-[#181B20] border border-stone-200 dark:border-stone-800 text-stone-500 dark:text-stone-400 text-xs font-mono font-bold tabular-nums">
                            {{ $items->count() }} {{ $items->count() === 1 ? 'opción' : 'opciones' }}
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        @foreach ($items as $product)
                            @php $icon = $resolveCategoryIcon($product->category?->name); @endphp
                            <article wire:key="catalog-card-{{ $product->id }}"
                                     class="group rounded-2xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-[#181B20] hover:border-orange-500/50 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-orange-500/10 transition-all duration-150 p-4 flex flex-col justify-between gap-4">
                                <div class="space-y-2.5">
                                    <div class="flex items-start justify-between gap-3">
                                        <div class="space-y-1 min-w-0">
                                            <span class="inline-block text-[10px] font-bold uppercase tracking-wider text-orange-600 dark:text-orange-400">
                                                {{ $product->category?->name ?? 'General' }}
                                            </span>
                                            <h3 class="text-base sm:text-lg font-extrabold text-stone-900 dark:text-stone-100 leading-snug group-hover:text-orange-600 dark:group-hover:text-orange-400 transition">
                                                {{ $product->name }}
                                            </h3>
                                        </div>
                                        <span class="shrink-0 w-9 h-9 rounded-xl {{ $icon['bg'] }} flex items-center justify-center">
                                            <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['glyph'] }}" />
                                            </svg>
                                        </span>
                                    </div>

                                    @if ($product->description)
                                        <p class="text-stone-600 dark:text-stone-400 text-sm leading-relaxed">
                                            {{ $product->description }}
                                        </p>
                                    @endif

                                    @if ($product->recipes->isNotEmpty())
                                        <div class="flex flex-wrap gap-1.5 pt-0.5">
                                            @foreach ($product->recipes as $recipe)
                                                @if ($recipe->ingredient)
                                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#F6F4EF] dark:bg-[#121418] text-stone-600 dark:text-stone-300 border border-stone-200/80 dark:border-stone-700/80">
                                                        {{ $recipe->ingredient->name }}
                                                    </span>
                                                @endif
                                            @endforeach
                                        </div>
                                    @endif
                                </div>

                                <div class="pt-3 border-t border-stone-100 dark:border-stone-800/80 flex items-center justify-between gap-2">
                                    <span class="text-lg font-mono font-bold tabular-nums text-orange-600 dark:text-orange-400">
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
    @else
        {{-- Vista filtrada por una categoría específica --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 pt-2">
            @foreach ($products as $product)
                @php $icon = $resolveCategoryIcon($product->category?->name); @endphp
                <article wire:key="catalog-card-{{ $product->id }}"
                         class="group rounded-2xl border border-stone-200 dark:border-stone-800 bg-white dark:bg-[#181B20] hover:border-orange-500/50 hover:-translate-y-0.5 hover:shadow-lg hover:shadow-orange-500/10 transition-all duration-150 p-4 flex flex-col justify-between gap-4">
                    <div class="space-y-2.5">
                        <div class="flex items-start justify-between gap-3">
                            <div class="space-y-1 min-w-0">
                                <span class="inline-block text-[10px] font-bold uppercase tracking-wider text-orange-600 dark:text-orange-400">
                                    {{ $product->category?->name ?? 'General' }}
                                </span>
                                <h3 class="text-base sm:text-lg font-extrabold text-stone-900 dark:text-stone-100 leading-snug group-hover:text-orange-600 dark:group-hover:text-orange-400 transition">
                                    {{ $product->name }}
                                </h3>
                            </div>
                            <span class="shrink-0 w-9 h-9 rounded-xl {{ $icon['bg'] }} flex items-center justify-center">
                                <svg class="w-4.5 h-4.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon['glyph'] }}" />
                                </svg>
                            </span>
                        </div>

                        @if ($product->description)
                            <p class="text-stone-600 dark:text-stone-400 text-sm leading-relaxed">
                                {{ $product->description }}
                            </p>
                        @endif

                        @if ($product->recipes->isNotEmpty())
                            <div class="flex flex-wrap gap-1.5 pt-0.5">
                                @foreach ($product->recipes as $recipe)
                                    @if ($recipe->ingredient)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#F6F4EF] dark:bg-[#121418] text-stone-600 dark:text-stone-300 border border-stone-200/80 dark:border-stone-700/80">
                                            {{ $recipe->ingredient->name }}
                                        </span>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-stone-100 dark:border-stone-800/80 flex items-center justify-between gap-2">
                        <span class="text-lg font-mono font-bold tabular-nums text-orange-600 dark:text-orange-400">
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
    @endif
</div>

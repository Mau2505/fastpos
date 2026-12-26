<div class="space-y-6">
    <div class="bg-white dark:bg-[#181B20] rounded-2xl border border-stone-200/80 dark:border-stone-800 shadow-sm p-5 space-y-4">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-2xl font-extrabold text-stone-900 dark:text-stone-100 tracking-tight">Carta · {{ $settings->business_name }}</h1>
                <p class="text-xs sm:text-sm text-stone-500 dark:text-stone-400 mt-0.5">Consulta precios, descripciones e ingredientes sin necesidad de abrir una mesa.</p>
            </div>
            <div class="w-full sm:w-72">
                <input type="search" wire:model.live.debounce.250ms="search"
                       placeholder="Buscar platillo o bebida..."
                       class="w-full px-4 py-2.5 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121418] text-stone-900 dark:text-stone-100 text-sm focus:outline-none focus:ring-2 focus:ring-orange-500">
            </div>
        </div>

        <div class="flex items-center gap-2 overflow-x-auto pb-1">
            <button wire:click="selectCategory(null)"
                    class="px-4 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition cursor-pointer {{ $selectedCategoryId === null ? 'bg-[#121417] dark:bg-orange-600 text-white shadow-sm' : 'bg-stone-100 dark:bg-[#121418] text-stone-700 dark:text-stone-300 hover:bg-stone-200 dark:hover:bg-stone-800' }}">
                Toda la Carta
            </button>
            @foreach ($categories as $category)
                <button wire:click="selectCategory({{ $category->id }})"
                        class="px-4 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition cursor-pointer {{ $selectedCategoryId === $category->id ? 'bg-orange-600 text-white shadow-sm' : 'bg-stone-100 dark:bg-[#121418] text-stone-700 dark:text-stone-300 hover:bg-stone-200 dark:hover:bg-stone-800' }}">
                    {{ $category->name }}
                </button>
            @endforeach
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse ($products as $product)
            <div class="bg-white dark:bg-[#181B20] rounded-2xl border border-stone-200/80 dark:border-stone-800 shadow-sm hover:shadow-md transition-all duration-200 p-5 flex flex-col justify-between gap-4">
                <div class="space-y-2">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <span class="inline-block text-[11px] font-bold uppercase tracking-wider text-orange-600 dark:text-orange-400">
                                {{ $product->category?->name ?? 'General' }}
                            </span>
                            <h2 class="text-lg font-extrabold text-stone-900 dark:text-stone-100 leading-snug mt-0.5">
                                {{ $product->name }}
                            </h2>
                        </div>
                        <span class="shrink-0 text-lg font-bold font-mono tabular-nums text-stone-900 dark:text-stone-100 bg-stone-100 dark:bg-[#121418] px-3 py-1 rounded-xl border border-stone-200 dark:border-stone-700">
                            {{ $settings->formatMoney($product->price) }}
                        </span>
                    </div>

                    @if ($product->description)
                        <p class="text-xs sm:text-sm text-stone-600 dark:text-stone-400 leading-relaxed">
                            {{ $product->description }}
                        </p>
                    @endif
                </div>

                @if ($product->recipes->isNotEmpty())
                    <div class="pt-3 border-t border-stone-100 dark:border-stone-800">
                        <div class="text-[10px] font-bold uppercase tracking-wider text-stone-400 mb-1.5">Ingredientes incluidos</div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($product->recipes as $recipe)
                                @if ($recipe->ingredient)
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-medium bg-[#F6F4EF] dark:bg-[#121418] text-stone-700 dark:text-stone-300 border border-stone-200/80 dark:border-stone-700">
                                        {{ $recipe->ingredient->name }}
                                    </span>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        @empty
            <div class="col-span-full bg-white dark:bg-[#181B20] rounded-2xl border border-stone-200 dark:border-stone-800 p-12 text-center text-stone-400">
                No se encontraron platillos con tu búsqueda.
            </div>
        @endforelse
    </div>
</div>

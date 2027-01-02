<div class="space-y-6">
    {{-- Encabezado --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-extrabold text-stone-900 dark:text-stone-100 tracking-tight">Menú, Ingredientes y Escandallo</h1>
            <p class="text-sm text-stone-500 dark:text-stone-400 mt-0.5">Administra tu carta, construye recetas con cálculo de margen en vivo y organiza tus insumos.</p>
        </div>

        <div class="flex items-center gap-2">
            @if ($activeTab === 'products')
                <button wire:click="openProductModal"
                        class="px-4 py-2.5 rounded-xl bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                    + Nuevo Producto
                </button>
            @elseif ($activeTab === 'ingredients')
                <button wire:click="openIngredientModal"
                        class="px-4 py-2.5 rounded-xl bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                    + Nuevo Ingrediente
                </button>
            @else
                <button wire:click="openCategoryModal"
                        class="px-4 py-2.5 rounded-xl bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                    + Nueva Categoría
                </button>
            @endif
        </div>
    </div>

    @if ($feedbackMessage)
        <div class="px-4 py-3 rounded-2xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-sm font-semibold flex items-center justify-between">
            <span>&#10003; {{ $feedbackMessage }}</span>
            <button wire:click="$set('feedbackMessage', null)" class="font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    {{-- Navegación de 3 Pestañas --}}
    <div class="flex items-center gap-2 overflow-x-auto border-b border-stone-200 pb-3">
        <button wire:click="setTab('products')"
                class="px-4 py-2.5 rounded-full text-sm font-semibold whitespace-nowrap transition cursor-pointer {{ $activeTab === 'products' ? 'bg-[#181614] text-white shadow-sm' : 'bg-white text-stone-700 border border-stone-200 hover:bg-stone-100' }}">
            Productos y Recetas ({{ $products->count() }})
        </button>
        <button wire:click="setTab('ingredients')"
                class="px-4 py-2.5 rounded-full text-sm font-semibold whitespace-nowrap transition cursor-pointer {{ $activeTab === 'ingredients' ? 'bg-[#181614] text-white shadow-sm' : 'bg-white text-stone-700 border border-stone-200 hover:bg-stone-100' }}">
            Ingredientes ({{ $ingredients->count() }})
        </button>
        <button wire:click="setTab('categories')"
                class="px-4 py-2.5 rounded-full text-sm font-semibold whitespace-nowrap transition cursor-pointer {{ $activeTab === 'categories' ? 'bg-[#181614] text-white shadow-sm' : 'bg-white text-stone-700 border border-stone-200 hover:bg-stone-100' }}">
            Categorías ({{ $categories->count() }})
        </button>
    </div>

    {{-- PESTAÑA 1: PRODUCTOS Y RECETAS --}}
    @if ($activeTab === 'products')
        <div class="space-y-4">
            <div class="flex flex-wrap items-center gap-2">
                <button wire:click="$set('productCategoryFilter', '')"
                        class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer {{ $productCategoryFilter === '' ? 'bg-[#B45309] dark:bg-[#D97706] text-white' : 'bg-white text-stone-600 border border-stone-200 hover:bg-stone-100' }}">
                    Todas las categorías
                </button>
                @foreach ($categories as $cat)
                    <button wire:click="$set('productCategoryFilter', '{{ $cat->id }}')"
                            class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer {{ (string) $productCategoryFilter === (string) $cat->id ? 'bg-[#B45309] dark:bg-[#D97706] text-white' : 'bg-white text-stone-600 border border-stone-200 hover:bg-stone-100' }}">
                        {{ $cat->name }}
                    </button>
                @endforeach
            </div>

            <div class="bg-white dark:bg-[#181614] rounded-2xl border border-stone-200/80 dark:border-[#292522] shadow-sm overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-stone-200 dark:divide-[#292522] text-sm">
                        <thead class="bg-[#F7F5F2] dark:bg-[#121110] text-xs uppercase tracking-wider text-stone-500 dark:text-stone-400 font-bold">
                            <tr>
                                <th class="px-5 py-3.5 text-left">Producto</th>
                                <th class="px-5 py-3.5 text-left">Categoría</th>
                                <th class="px-5 py-3.5 text-right">Precio Venta</th>
                                <th class="px-5 py-3.5 text-right">Costo Receta</th>
                                <th class="px-5 py-3.5 text-right">Ganancia</th>
                                <th class="px-5 py-3.5 text-center">% Margen</th>
                                <th class="px-5 py-3.5 text-center">Estado</th>
                                <th class="px-5 py-3.5 text-right">Acciones</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-stone-100">
                            @forelse ($products as $row)
                                @php
                                    $p = $row['model'];
                                    $margin = $row['margin'];
                                    $marginClass = $margin < 30
                                        ? 'bg-rose-50 text-rose-700 border-rose-200'
                                        : ($margin <= 55
                                            ? 'bg-amber-50 text-amber-800 border-amber-200'
                                            : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                                @endphp
                                <tr class="hover:bg-[#F7F5F2] dark:hover:bg-white/5 transition">
                                    <td class="px-5 py-3.5">
                                        <div class="font-bold text-stone-900 dark:text-stone-100">{{ $p->name }}</div>
                                        <div class="text-xs text-stone-400">{{ $p->recipes->count() }} ingrediente(s) en receta</div>
                                    </td>
                                    <td class="px-5 py-3.5 text-stone-600 dark:text-stone-400 font-medium">
                                        {{ $p->category?->name ?? 'Sin categoría' }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono font-bold tabular-nums text-stone-900 dark:text-stone-100">
                                        {{ $settings->formatMoney($p->price) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono tabular-nums text-stone-600 dark:text-stone-400">
                                        {{ $settings->formatMoney($row['cost']) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-right font-mono font-bold tabular-nums {{ $row['profit'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">
                                        {{ $settings->formatMoney($row['profit']) }}
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-mono font-bold border {{ $marginClass }}">
                                            {{ number_format($margin, 1) }}%
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-center">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $p->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                                            {{ $p->is_active ? 'Activo' : 'Inactivo' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button wire:click="openProductModal({{ $p->id }})"
                                                    class="px-3 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-900 text-stone-700 hover:text-white text-xs font-semibold transition cursor-pointer">
                                                Editar
                                            </button>
                                            <button wire:click="deleteProduct({{ $p->id }})"
                                                    wire:confirm="¿Eliminar «{{ $p->name }}» del menú? El historial de ventas se conservará."
                                                    class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-xs font-semibold transition cursor-pointer">
                                                Eliminar
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-5 py-10 text-center text-stone-400">
                                        No hay productos en esta categoría.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif

    {{-- PESTAÑA 2: CATÁLOGO DE INGREDIENTES --}}
    @if ($activeTab === 'ingredients')
        <div class="bg-white dark:bg-[#181614] rounded-2xl border border-stone-200/80 dark:border-[#292522] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 dark:divide-[#292522] text-sm">
                    <thead class="bg-[#F7F5F2] dark:bg-[#121110] text-xs uppercase tracking-wider text-stone-500 dark:text-stone-400 font-bold">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Ingrediente</th>
                            <th class="px-5 py-3.5 text-center">Unidad</th>
                            <th class="px-5 py-3.5 text-right">Stock / Mín.</th>
                            <th class="px-5 py-3.5 text-right">Costo Unit.</th>
                            <th class="px-5 py-3.5 text-center">Grupo Sustitución</th>
                            <th class="px-5 py-3.5 text-center">Extra</th>
                            <th class="px-5 py-3.5 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($ingredients as $ing)
                            <tr class="hover:bg-[#F7F5F2] transition">
                                <td class="px-5 py-3.5 font-bold text-stone-900">{{ $ing->name }}</td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="px-2 py-0.5 rounded-md bg-stone-100 text-stone-700 text-xs font-mono font-bold uppercase">{{ $ing->unit }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono tabular-nums text-stone-700">
                                    <span class="font-bold text-stone-900">{{ rtrim(rtrim(number_format((float) $ing->current_stock, 2, '.', ','), '0'), '.') }}</span>
                                    <span class="text-stone-400">/ {{ rtrim(rtrim(number_format((float) $ing->min_stock, 2, '.', ','), '0'), '.') }}</span>
                                </td>
                                <td class="px-5 py-3.5 text-right font-mono tabular-nums font-semibold text-stone-900">
                                    {{ $settings->formatMoney($ing->unit_cost) }}
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @if ($ing->substitution_group)
                                        <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-[#92400E] border border-amber-200 text-xs font-bold">
                                            {{ $ing->substitution_group }}
                                        </span>
                                    @else
                                        <span class="text-stone-400">&mdash;</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-center">
                                    @if ($ing->allow_as_extra)
                                        <div class="inline-flex flex-col items-center gap-1">
                                            <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 dark:bg-emerald-950/50 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/70 text-xs font-mono font-bold">
                                                +{{ $settings->formatMoney($ing->extra_price) }}
                                            </span>
                                            @if ($ing->extraCategories->isNotEmpty())
                                                <div class="flex flex-wrap items-center justify-center gap-1 max-w-[200px]">
                                                    @foreach ($ing->extraCategories as $eCat)
                                                        <span class="px-1.5 py-0.5 rounded bg-stone-100 dark:bg-[#121110] text-stone-600 dark:text-stone-300 border border-stone-200/80 dark:border-[#292522] text-[10px] font-semibold">
                                                            {{ $eCat->name }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @else
                                                <span class="text-[10px] font-semibold text-amber-700 dark:text-amber-400">Sin categorías</span>
                                            @endif
                                        </div>
                                    @else
                                        <span class="text-stone-400 text-xs">No</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button wire:click="openIngredientModal({{ $ing->id }})"
                                                class="px-3 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-900 text-stone-700 hover:text-white text-xs font-semibold transition cursor-pointer">
                                            Editar
                                        </button>
                                        <button wire:click="deleteIngredient({{ $ing->id }})"
                                                wire:confirm="¿Eliminar «{{ $ing->name }}»? El Kardex histórico se conservará."
                                                class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-xs font-semibold transition cursor-pointer">
                                            Eliminar
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- PESTAÑA 3: CATEGORÍAS --}}
    @if ($activeTab === 'categories')
        <div class="bg-white dark:bg-[#181614] rounded-2xl border border-stone-200/80 dark:border-[#292522] shadow-sm overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-stone-200 dark:divide-[#292522] text-sm">
                    <thead class="bg-[#F7F5F2] dark:bg-[#121110] text-xs uppercase tracking-wider text-stone-500 dark:text-stone-400 font-bold">
                        <tr>
                            <th class="px-5 py-3.5 text-left">Categoría</th>
                            <th class="px-5 py-3.5 text-center">Orden</th>
                            <th class="px-5 py-3.5 text-center">Productos</th>
                            <th class="px-5 py-3.5 text-center">Estado</th>
                            <th class="px-5 py-3.5 text-right">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($categories as $cat)
                            <tr class="hover:bg-[#F7F5F2] transition">
                                <td class="px-5 py-3.5 font-bold text-stone-900">{{ $cat->name }}</td>
                                <td class="px-5 py-3.5 text-center font-mono font-bold text-stone-600">{{ $cat->sort_order }}</td>
                                <td class="px-5 py-3.5 text-center font-mono text-stone-700">{{ $cat->products_count }}</td>
                                <td class="px-5 py-3.5 text-center">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold {{ $cat->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">
                                        {{ $cat->is_active ? 'Activa' : 'Inactiva' }}
                                    </span>
                                </td>
                                <td class="px-5 py-3.5 text-right whitespace-nowrap">
                                    <div class="inline-flex items-center gap-1.5">
                                        <button wire:click="openCategoryModal({{ $cat->id }})"
                                                class="px-3 py-1.5 rounded-lg bg-stone-100 hover:bg-stone-900 text-stone-700 hover:text-white text-xs font-semibold transition cursor-pointer">
                                            Editar
                                        </button>
                                        <button wire:click="deleteCategory({{ $cat->id }})"
                                                wire:confirm="¿Eliminar la categoría «{{ $cat->name }}»?"
                                                class="px-3 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-700 hover:text-white text-xs font-semibold transition cursor-pointer">
                                            Eliminar
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    {{-- MODAL 1: Crear / Editar Producto + Constructor de Receta con Rentabilidad en Vivo --}}
    @if ($showProductModal)
        @php
            $lp = $liveProfitability;
            $barWidth = min(100, max(0, $lp['margin']));
            $barColor = $lp['margin'] < 30 ? 'bg-rose-500' : ($lp['margin'] <= 55 ? 'bg-amber-500' : 'bg-emerald-500');
            $badgeColor = $lp['margin'] < 30 ? 'text-rose-400' : ($lp['margin'] <= 55 ? 'text-amber-400' : 'text-emerald-400');
        @endphp
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-3xl max-h-[92vh] flex flex-col overflow-hidden">
                <div class="px-6 py-4 bg-[#181614] text-white flex items-center justify-between">
                    <div>
                        <h2 class="text-lg font-bold">{{ $editingProductId ? 'Editar Producto y Receta' : 'Nuevo Producto y Receta' }}</h2>
                        <p class="text-xs text-stone-400">Calcula el costo exacto de producción y margen antes de guardar.</p>
                    </div>
                    <button wire:click="closeProductModal" class="text-stone-400 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <form wire:submit="saveProduct" class="flex-1 overflow-y-auto p-6 space-y-6">
                    {{-- Tarjeta de Rentabilidad en Vivo --}}
                    <div class="rounded-2xl bg-[#181614] text-white p-5 space-y-3 shadow-sm">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Rentabilidad en Vivo</span>
                            <span class="text-lg font-mono font-bold tabular-nums {{ $badgeColor }}">
                                {{ number_format($lp['margin'], 1) }}% margen
                            </span>
                        </div>

                        <div class="grid grid-cols-3 gap-3 text-center">
                            <div class="bg-white/5 rounded-xl p-3">
                                <div class="text-[11px] text-stone-400">Precio Venta</div>
                                <div class="text-base sm:text-lg font-mono font-bold tabular-nums mt-0.5">{{ $settings->formatMoney($lp['price']) }}</div>
                            </div>
                            <div class="bg-white/5 rounded-xl p-3">
                                <div class="text-[11px] text-stone-400">Costo Receta</div>
                                <div class="text-base sm:text-lg font-mono font-bold tabular-nums text-amber-400 mt-0.5">{{ $settings->formatMoney($lp['cost']) }}</div>
                            </div>
                            <div class="bg-white/5 rounded-xl p-3">
                                <div class="text-[11px] text-stone-400">Utilidad Bruta</div>
                                <div class="text-base sm:text-lg font-mono font-bold tabular-nums {{ $lp['profit'] >= 0 ? 'text-emerald-400' : 'text-rose-400' }} mt-0.5">
                                    {{ $settings->formatMoney($lp['profit']) }}
                                </div>
                            </div>
                        </div>

                        <div class="w-full h-2.5 bg-white/10 rounded-full overflow-hidden">
                            <div class="h-full {{ $barColor }} transition-all duration-300" style="width: {{ $barWidth }}%"></div>
                        </div>
                    </div>

                    {{-- Datos Base del Producto --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Nombre del Platillo</label>
                            <input type="text" wire:model="productName" placeholder="Ej: Hamburguesa Doble Brasa"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm font-semibold focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                            @error('productName') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Categoría</label>
                            <select wire:model="productCategoryId"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-semibold focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                                <option value="" class="bg-white dark:bg-[#121110]">Seleccionar...</option>
                                @foreach ($categories as $cat)
                                    <option value="{{ $cat->id }}" class="bg-white dark:bg-[#121110]">{{ $cat->name }}</option>
                                @endforeach
                            </select>
                            @error('productCategoryId') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Precio de Venta ({{ $settings->currency_code }})</label>
                            <input type="number" step="100" min="0" wire:model.live="productPrice" placeholder="24000"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm font-mono font-bold focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                            @error('productPrice') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="flex items-center pt-5">
                            <label class="inline-flex items-center gap-2.5 cursor-pointer">
                                <input type="checkbox" wire:model="productIsActive" class="w-4 h-4 rounded text-[#B45309] focus:ring-amber-600/40">
                                <span class="text-sm font-semibold text-stone-800 dark:text-stone-200">Producto visible en el POS</span>
                            </label>
                        </div>
                    </div>

                    {{-- Toggle Enviar a Cocina (KDS) --}}
                    <label class="flex items-center justify-between gap-3 p-3.5 rounded-xl border transition cursor-pointer {{ $productRequiresKitchen ? 'bg-amber-50/70 dark:bg-amber-950/30 border-amber-200 dark:border-amber-800/60' : 'bg-sky-50/70 dark:bg-sky-950/30 border-sky-200 dark:border-sky-800/70' }}">
                        <div class="min-w-0">
                            <div class="text-sm font-bold text-stone-900 dark:text-stone-100">
                                Enviar a Cocina (KDS)
                            </div>
                            <div class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">
                                Desactívalo para aguas, gaseosas o productos de entrega directa en barra/caja.
                            </div>
                        </div>
                        <span class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" wire:model.live="productRequiresKitchen" class="sr-only peer">
                            <span class="w-11 h-6 rounded-full bg-stone-300 dark:bg-stone-700 peer-checked:bg-[#B45309] dark:peer-checked:bg-[#D97706] transition-colors after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:w-5 after:h-5 after:rounded-full after:bg-white after:shadow-sm after:transition-transform peer-checked:after:translate-x-5"></span>
                        </span>
                    </label>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Descripción (opcional)</label>
                        <input type="text" wire:model="productDescription" placeholder="Descripción corta para caja..."
                               class="w-full px-3.5 py-2.5 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                    </div>

                    {{-- Constructor Dinámico de Receta --}}
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-stone-500">Escandallo / Ingredientes de la Receta</h3>
                                <p class="text-xs text-stone-400">Cada venta descontará exactamente estas cantidades del inventario.</p>
                            </div>
                            <button type="button" wire:click="addRecipeRow"
                                    class="px-3 py-1.5 rounded-lg bg-stone-900 hover:bg-stone-800 text-white text-xs font-semibold cursor-pointer">
                                + Agregar Ingrediente
                            </button>
                        </div>

                        <div class="space-y-2">
                            @foreach ($recipeRows as $idx => $row)
                                @php
                                    $selIng = ! empty($row['ingredient_id']) ? $ingredientsById->get((int) $row['ingredient_id']) : null;
                                    $rowCost = $selIng ? round((float) ($row['quantity'] ?: 0) * (float) $selIng->unit_cost, 2) : 0;
                                @endphp
                                <div wire:key="recipe-row-{{ $idx }}" class="p-3 rounded-xl bg-[#F7F5F2] dark:bg-[#121110] border border-[#E7E2DC] dark:border-[#292522] grid grid-cols-1 sm:grid-cols-12 gap-2.5 items-center">
                                    <div class="sm:col-span-5">
                                        <select wire:model.live="recipeRows.{{ $idx }}.ingredient_id"
                                                class="w-full px-3 py-2 rounded-lg border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#181614] text-stone-900 dark:text-stone-100 text-xs sm:text-sm font-semibold">
                                            <option value="" class="bg-white dark:bg-[#181614]">Seleccionar insumo...</option>
                                            @foreach ($ingredients as $ing)
                                                <option value="{{ $ing->id }}" class="bg-white dark:bg-[#181614]">{{ $ing->name }} ({{ $ing->unit }})</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="sm:col-span-2 flex items-center gap-1">
                                        <input type="number" step="0.01" min="0.01" wire:model.live="recipeRows.{{ $idx }}.quantity"
                                               placeholder="Cant."
                                               class="w-full px-2.5 py-2 rounded-lg border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#181614] text-stone-900 dark:text-stone-100 text-xs sm:text-sm font-mono font-bold">
                                        @if ($selIng)
                                            <span class="text-xs font-mono text-stone-500 dark:text-stone-400">{{ $selIng->unit }}</span>
                                        @endif
                                    </div>

                                    <div class="sm:col-span-2 text-right font-mono text-xs font-bold text-stone-700 dark:text-stone-200">
                                        {{ $settings->formatMoney($rowCost) }}
                                    </div>

                                    <div class="sm:col-span-2 flex items-center justify-center">
                                        <label class="inline-flex items-center gap-1.5 text-xs font-semibold text-stone-600 dark:text-stone-300 cursor-pointer">
                                            <input type="checkbox" wire:model="recipeRows.{{ $idx }}.is_removable" class="rounded text-[#B45309]">
                                            <span>Removible</span>
                                        </label>
                                    </div>

                                    <div class="sm:col-span-1 text-right">
                                        <button type="button" wire:click="removeRecipeRow({{ $idx }})"
                                                class="w-8 h-8 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 font-bold text-sm cursor-pointer">
                                            &times;
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    <div class="pt-4 border-t border-[#E7E2DC] dark:border-[#292522] flex items-center justify-end gap-2.5">
                        <button type="button" wire:click="closeProductModal"
                                class="px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-[#221F1D] hover:bg-stone-200 dark:hover:bg-[#2D2926] text-stone-700 dark:text-stone-200 font-semibold text-sm cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-6 py-2.5 rounded-xl bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                            Guardar Producto y Receta
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL 2: Crear / Editar Ingrediente --}}
    @if ($showIngredientModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-lg max-h-[90vh] flex flex-col overflow-hidden">
                <div class="shrink-0 px-6 py-4 bg-[#181614] text-white flex items-center justify-between">
                    <h2 class="text-lg font-bold">{{ $editingIngredientId ? 'Editar Ingrediente' : 'Nuevo Ingrediente' }}</h2>
                    <button wire:click="closeIngredientModal" class="text-stone-400 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <form wire:submit="saveIngredient" class="flex-1 overflow-y-auto p-6 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Nombre</label>
                            <input type="text" wire:model="ingName" placeholder="Ej: Salsa de Ajo"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm font-semibold focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                            @error('ingName') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Unidad</label>
                            <select wire:model="ingUnit" class="w-full px-3 py-2.5 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-bold">
                                <option value="und" class="bg-white dark:bg-[#121110]">und</option>
                                <option value="g" class="bg-white dark:bg-[#121110]">g</option>
                                <option value="ml" class="bg-white dark:bg-[#121110]">ml</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        @if (! $editingIngredientId)
                            <div>
                                <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Stock Inicial</label>
                                <input type="number" step="0.01" min="0" wire:model="ingCurrentStock"
                                       class="w-full px-3.5 py-2.5 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-mono font-bold">
                            </div>
                        @endif
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Stock Mínimo</label>
                            <input type="number" step="0.01" min="0" wire:model="ingMinStock"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-mono font-bold">
                        </div>
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Costo Unit. (COP)</label>
                            <input type="number" step="0.01" min="0" wire:model="ingUnitCost"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-mono font-bold">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Grupo de Sustitución (opcional)</label>
                        <input type="text" wire:model="ingSubstitutionGroup" list="substitution-groups-list"
                               placeholder="Ej: quesos, vegetales, salsas"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm">
                        <datalist id="substitution-groups-list">
                            @foreach ($existingGroups as $grp)
                                <option value="{{ $grp }}"></option>
                            @endforeach
                        </datalist>
                    </div>

                    <div class="pt-2 border-t border-[#E7E2DC] dark:border-[#292522] space-y-3">
                        <label class="inline-flex items-center gap-2.5 cursor-pointer">
                            <input type="checkbox" wire:model.live="ingAllowAsExtra" class="w-4 h-4 rounded text-[#B45309]">
                            <span class="text-sm font-semibold text-stone-800 dark:text-stone-200">Permitir agregar como Extra (+) en el POS</span>
                        </label>

                        @if ($ingAllowAsExtra)
                            <div class="space-y-3 bg-[#F7F5F2] dark:bg-[#121110] p-3.5 rounded-xl border border-[#E7E2DC] dark:border-[#292522]">
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1">Precio Extra (COP)</label>
                                        <input type="number" step="100" min="0" wire:model="ingExtraPrice"
                                               class="w-full px-3 py-2 rounded-lg border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#181614] text-stone-900 dark:text-stone-100 text-sm font-mono font-bold">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1">Cantidad por Extra</label>
                                        <input type="number" step="0.01" min="0.01" wire:model="ingExtraQuantity"
                                               class="w-full px-3 py-2 rounded-lg border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#181614] text-stone-900 dark:text-stone-100 text-sm font-mono font-bold">
                                    </div>
                                </div>

                                <div class="pt-2.5 border-t border-[#E7E2DC] dark:border-[#292522] space-y-2">
                                    <div>
                                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300">
                                            Categorías donde aplica este extra
                                        </label>
                                        <p class="text-[11px] text-stone-500 dark:text-stone-400 mt-0.5">
                                            Solo aparecerá en el POS para los productos de las categorías marcadas.
                                        </p>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                        @foreach ($categories as $cat)
                                            <label wire:key="extra-cat-{{ $cat->id }}"
                                                   class="flex items-center gap-2.5 px-3 py-2 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#181614] hover:border-amber-600/50 transition cursor-pointer">
                                                <input type="checkbox"
                                                       wire:model="ingExtraCategoryIds"
                                                       value="{{ $cat->id }}"
                                                       class="w-4 h-4 rounded text-[#B45309] focus:ring-amber-600/40 shrink-0">
                                                <span class="text-sm leading-none shrink-0">{{ \App\Support\MenuIcon::for($cat->name) }}</span>
                                                <span class="text-xs font-bold text-stone-800 dark:text-stone-200 truncate">{{ $cat->name }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button type="button" wire:click="closeIngredientModal"
                                class="px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-[#221F1D] hover:bg-stone-200 dark:hover:bg-[#2D2926] text-stone-700 dark:text-stone-200 font-semibold text-sm cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                            Guardar Ingrediente
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- MODAL 3: Crear / Editar Categoría --}}
    @if ($showCategoryModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/60 backdrop-blur-xs p-4">
            <div class="bg-white dark:bg-[#181614] rounded-2xl shadow-2xl border border-stone-200 dark:border-[#292522] w-full max-w-md overflow-hidden">
                <div class="px-6 py-4 bg-[#181614] text-white flex items-center justify-between">
                    <h2 class="text-lg font-bold">{{ $editingCategoryId ? 'Editar Categoría' : 'Nueva Categoría' }}</h2>
                    <button wire:click="closeCategoryModal" class="text-stone-400 hover:text-white text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <form wire:submit="saveCategory" class="p-6 space-y-4">
                    <div>
                        <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Nombre</label>
                        <input type="text" wire:model="catName" placeholder="Ej: Perros Calientes"
                               class="w-full px-3.5 py-2.5 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm font-semibold focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                        @error('catName') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3 items-center">
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Orden</label>
                            <input type="number" min="0" wire:model="catSortOrder"
                                   class="w-full px-3.5 py-2.5 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-mono font-bold">
                        </div>
                        <div class="pt-5">
                            <label class="inline-flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" wire:model="catIsActive" class="w-4 h-4 rounded text-[#B45309]">
                                <span class="text-sm font-semibold text-stone-800 dark:text-stone-200">Activa</span>
                            </label>
                        </div>
                    </div>

                    <div class="flex items-center justify-end gap-2.5 pt-2">
                        <button type="button" wire:click="closeCategoryModal"
                                class="px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-[#221F1D] hover:bg-stone-200 dark:hover:bg-[#2D2926] text-stone-700 dark:text-stone-200 font-semibold text-sm cursor-pointer">
                            Cancelar
                        </button>
                        <button type="submit"
                                class="px-5 py-2.5 rounded-xl bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                            Guardar Categoría
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

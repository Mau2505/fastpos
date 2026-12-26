<div class="max-w-3xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold text-stone-900 dark:text-stone-100 tracking-tight">Configuración de Marca Blanca</h1>
        <p class="text-sm text-stone-500 dark:text-stone-400 mt-0.5">Personaliza el nombre del local, logo en comandas y barra superior, moneda y cantidad de mesas.</p>
    </div>

    @if ($savedMessage)
        <div class="px-4 py-3 rounded-2xl bg-emerald-50 border border-emerald-300 text-emerald-900 text-sm font-semibold flex items-center justify-between">
            <span>&#10003; {{ $savedMessage }}</span>
            <button wire:click="$set('savedMessage', null)" class="font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    <form wire:submit="save" class="bg-white dark:bg-[#181B20] rounded-2xl border border-stone-200/80 dark:border-stone-800 shadow-sm overflow-hidden">
        <div class="p-6 space-y-6">
            {{-- Logo del Negocio --}}
            <div class="flex flex-col sm:flex-row sm:items-center gap-5 pb-6 border-b border-stone-100">
                <div class="shrink-0">
                    @if ($logo)
                        <img src="{{ $logo->temporaryUrl() }}" alt="Vista previa del logo"
                             class="w-24 h-24 rounded-2xl object-cover border-2 border-orange-500 shadow-sm bg-stone-50">
                    @elseif ($currentLogoUrl)
                        <img src="{{ $currentLogoUrl }}" alt="{{ $business_name }}"
                             class="w-24 h-24 rounded-2xl object-cover border border-stone-200 shadow-sm bg-stone-50">
                    @else
                        <div class="w-24 h-24 rounded-2xl bg-gradient-to-br from-orange-500 to-orange-600 text-white font-extrabold text-2xl flex items-center justify-center shadow-sm">
                            {{ mb_strtoupper(mb_substr($business_name ?: 'FP', 0, 2)) }}
                        </div>
                    @endif
                </div>

                <div class="flex-1 space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-500">Logo del Local</label>
                    <p class="text-xs text-stone-500">Se muestra en la barra superior y en el encabezado de la Comanda Térmica 80mm. PNG, JPG o WebP (máx. 2 MB).</p>
                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <label class="inline-flex items-center px-4 py-2 rounded-xl bg-stone-900 hover:bg-stone-800 text-white text-xs font-semibold cursor-pointer transition">
                            <span>Subir Logo</span>
                            <input type="file" wire:model="logo" accept="image/*" class="hidden">
                        </label>

                        @if ($currentLogoUrl || $logo)
                            <button type="button" wire:click="removeLogo"
                                    class="px-3.5 py-2 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-semibold cursor-pointer transition">
                                Quitar Logo
                            </button>
                        @endif

                        <span wire:loading wire:target="logo" class="text-xs font-semibold text-orange-600">Cargando vista previa...</span>
                    </div>
                    @error('logo') <p class="text-xs text-rose-600 font-semibold">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Nombre del Negocio --}}
            <div>
                <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">Nombre del Negocio</label>
                <input type="text" wire:model="business_name"
                       class="w-full px-4 py-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121418] text-stone-900 dark:text-stone-100 text-sm font-semibold focus:outline-none focus:ring-2 focus:ring-orange-500">
                @error('business_name') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
            </div>

            {{-- Moneda y Mesas --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">Símbolo Moneda</label>
                    <input type="text" wire:model="currency_symbol" placeholder="$"
                           class="w-full px-4 py-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121418] text-stone-900 dark:text-stone-100 text-sm font-mono font-bold focus:outline-none focus:ring-2 focus:ring-orange-500">
                    @error('currency_symbol') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">Código Moneda</label>
                    <input type="text" wire:model="currency_code" placeholder="COP"
                           class="w-full px-4 py-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121418] text-stone-900 dark:text-stone-100 text-sm font-mono font-bold uppercase focus:outline-none focus:ring-2 focus:ring-orange-500">
                    @error('currency_code') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-500 dark:text-stone-400 mb-1.5">Total de Mesas (1-50)</label>
                    <input type="number" min="1" max="50" wire:model="total_tables"
                           class="w-full px-4 py-3 rounded-xl border border-stone-300 dark:border-stone-700 bg-white dark:bg-[#121418] text-stone-900 dark:text-stone-100 text-sm font-mono font-bold focus:outline-none focus:ring-2 focus:ring-orange-500">
                    @error('total_tables') <p class="text-xs text-rose-600 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="px-6 py-4 bg-[#FAF9F6] dark:bg-[#121418] border-t border-stone-200 dark:border-stone-800 flex items-center justify-end gap-3">
            <a href="{{ route('pos.tables') }}" wire:navigate
               class="px-4 py-2.5 rounded-xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-800 dark:text-stone-200 font-semibold text-sm transition">
                Volver al POS
            </a>
            <button type="submit"
                    class="px-6 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-700 active:scale-95 text-white font-semibold text-sm shadow-sm transition cursor-pointer">
                Guardar Cambios
            </button>
        </div>
    </form>
</div>

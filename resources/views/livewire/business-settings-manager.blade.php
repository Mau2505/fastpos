<div class="max-w-4xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-extrabold text-stone-900 dark:text-stone-100 tracking-tight">Configuración del Negocio</h1>
        <p class="text-sm text-stone-500 dark:text-stone-400 mt-0.5">Personaliza la identidad del restaurante, datos para el ticket térmico, moneda y cantidad de mesas.</p>
    </div>

    @if ($savedMessage)
        <div class="px-4 py-3 rounded-2xl bg-emerald-50 dark:bg-emerald-950/50 border border-emerald-300 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 text-sm font-semibold flex items-center justify-between">
            <span>&#10003; {{ $savedMessage }}</span>
            <button wire:click="$set('savedMessage', null)" class="font-bold cursor-pointer">&times;</button>
        </div>
    @endif

    <form wire:submit="save" class="bg-white dark:bg-[#181614] rounded-2xl border border-[#E7E2DC] dark:border-[#292522] shadow-sm overflow-hidden">
        <div class="p-6 space-y-6">
            {{-- Logo Circular del Negocio --}}
            <div class="flex flex-col sm:flex-row sm:items-center gap-5 pb-6 border-b border-[#E7E2DC] dark:border-[#292522]">
                <div class="shrink-0">
                    @if ($logo)
                        <div class="w-24 h-24 rounded-full overflow-hidden ring-2 ring-[#B45309] dark:ring-[#D97706] shadow-md shrink-0 bg-[#181614]">
                            <img src="{{ $logo->temporaryUrl() }}" alt="Vista previa del logo"
                                 class="w-full h-full object-cover scale-[1.06] block">
                        </div>
                    @else
                        <div class="w-24 h-24 rounded-full overflow-hidden ring-2 ring-amber-600/30 shadow-md shrink-0 bg-[#181614]">
                            <img src="{{ $currentLogoUrl }}" alt="{{ $business_name }}"
                                 class="w-full h-full object-cover scale-[1.06] block">
                        </div>
                    @endif
                </div>

                <div class="flex-1 space-y-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300">Logo del Local</label>
                    <p class="text-xs text-stone-500 dark:text-stone-400">Se muestra en la barra superior, pantalla de acceso, bienvenida y tickets térmicos. PNG, JPG o WebP (máx. 2 MB).</p>
                    <div class="flex flex-wrap items-center gap-2.5 pt-1">
                        <label class="inline-flex items-center px-4 py-2 rounded-xl bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] text-white text-xs font-semibold shadow-sm cursor-pointer transition">
                            <span>Subir Logo</span>
                            <input type="file" wire:model="logo" accept="image/*" class="hidden">
                        </label>

                        @if ($hasCustomLogo || $logo)
                            <button type="button" wire:click="removeLogo"
                                    class="px-3.5 py-2 rounded-xl bg-rose-50 dark:bg-rose-950/50 hover:bg-rose-100 dark:hover:bg-rose-900/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800 text-xs font-semibold cursor-pointer transition">
                                Restaurar Logo Predeterminado
                            </button>
                        @endif

                        <span wire:loading wire:target="logo" class="text-xs font-semibold text-[#B45309] dark:text-amber-400">Cargando vista previa...</span>
                    </div>
                    @error('logo') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Nombre y NIT/RUT --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Nombre del Negocio</label>
                    <input type="text" wire:model="business_name"
                           class="w-full px-4 py-3 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm font-semibold focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                    @error('business_name') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">NIT / RUT</label>
                    <input type="text" wire:model="tax_id" placeholder="Ej: 900.123.456-7"
                           class="w-full px-4 py-3 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm font-mono focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                    @error('tax_id') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Dirección y Teléfono --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Dirección del Local</label>
                    <input type="text" wire:model="address" placeholder="Ej: Calle 45 #12-34, Centro"
                           class="w-full px-4 py-3 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                    @error('address') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Teléfono / WhatsApp</label>
                    <input type="text" wire:model="phone" placeholder="Ej: +57 310 555 0199"
                           class="w-full px-4 py-3 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm font-mono focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                    @error('phone') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Pie de Ticket y Ancho de Impresora Térmica --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Mensaje al Pie del Ticket</label>
                    <input type="text" wire:model="ticket_footer" placeholder="¡Gracias por su compra!"
                           class="w-full px-4 py-3 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                    @error('ticket_footer') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Ancho de Ticket</label>
                    <div class="grid grid-cols-2 gap-2">
                        @foreach (['58mm', '80mm'] as $widthOption)
                            <button type="button"
                                    wire:click="$set('ticket_width', '{{ $widthOption }}')"
                                    class="py-3 rounded-xl text-xs font-mono font-bold border-2 transition cursor-pointer {{ $ticket_width === $widthOption ? 'bg-[#B45309] dark:bg-[#D97706] text-white border-[#B45309] dark:border-[#D97706] shadow-sm' : 'bg-white dark:bg-[#121110] text-stone-700 dark:text-stone-300 border-[#E7E2DC] dark:border-[#292522] hover:border-amber-600/60' }}">
                                {{ $widthOption }}
                            </button>
                        @endforeach
                    </div>
                    @error('ticket_width') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Moneda y Mesas --}}
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-[#E7E2DC] dark:border-[#292522]">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Símbolo Moneda</label>
                    <input type="text" wire:model="currency_symbol" placeholder="$"
                           class="w-full px-4 py-3 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-mono font-bold focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                    @error('currency_symbol') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Código Moneda</label>
                    <input type="text" wire:model="currency_code" placeholder="COP"
                           class="w-full px-4 py-3 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-mono font-bold uppercase focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                    @error('currency_code') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">Total de Mesas (1-50)</label>
                    <input type="number" min="1" max="50" wire:model="total_tables"
                           class="w-full px-4 py-3 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 text-sm font-mono font-bold focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30">
                    @error('total_tables') <p class="text-xs text-rose-600 dark:text-rose-400 font-semibold mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        <div class="px-6 py-4 bg-[#F7F5F2] dark:bg-[#121110] border-t border-[#E7E2DC] dark:border-[#292522] flex items-center justify-end gap-3">
            <a href="{{ route('pos.tables') }}" wire:navigate
               class="inline-flex items-center justify-center min-h-[42px] px-4 py-2.5 rounded-xl bg-white dark:bg-[#221F1D] hover:bg-stone-100 dark:hover:bg-[#2D2926] border border-[#E7E2DC] dark:border-[#292522] text-stone-700 dark:text-stone-200 font-semibold text-sm transition-all duration-150 ease-out active:scale-[0.98]">
                Volver al POS
            </a>
            <button type="submit"
                    class="min-h-[42px] px-6 py-2.5 rounded-xl bg-gradient-to-r from-[#B45309] to-[#D97706] hover:from-[#92400E] hover:to-[#B45309] active:scale-[0.98] text-white font-semibold tracking-wide text-sm shadow-md shadow-amber-900/15 transition-all duration-150 ease-out cursor-pointer">
                Guardar Cambios
            </button>
        </div>
    </form>

    {{-- Tarjeta "Licencia y Soporte" (Marca del Desarrollador) --}}
    <section class="bg-white dark:bg-[#181614] rounded-2xl border border-[#E7E2DC] dark:border-[#292522] shadow-sm p-6">
        <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5">
            <div class="w-28 h-28 sm:w-32 sm:h-32 rounded-2xl overflow-hidden bg-[#0B1018] border border-[#E7E2DC] dark:border-white/10 shadow-lg shrink-0 flex items-center justify-center">
                <img src="{{ asset('images/Logo.png') }}"
                     alt="Carlos Rojas — Software Developer"
                     class="w-full h-full object-cover object-center scale-[1.18] block">
            </div>

            <div class="flex-1 text-center sm:text-left space-y-2.5 min-w-0">
                <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full bg-[#B45309]/10 dark:bg-[#D97706]/15 border border-[#B45309]/25 dark:border-[#D97706]/30 text-[#B45309] dark:text-amber-400 text-[11px] font-mono font-bold">
                        FastPOS {{ config('app.fastpos.version', 'v1.0.0') }}
                    </span>
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold">
                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                        Licencia Comercial Activa
                    </span>
                    <span class="text-xs font-bold uppercase tracking-wider text-stone-400">Licencia y Soporte</span>
                </div>

                <div>
                    <h2 class="text-lg font-extrabold text-stone-900 dark:text-white tracking-tight">
                        Desarrollado por {{ config('app.fastpos.developer_name', 'Carlos Rojas — Software Developer') }}
                    </h2>
                    <p class="text-xs text-stone-500 dark:text-stone-400 mt-0.5">
                        Sistema POS local con control de inventario por recetas, cocina en vivo (KDS) y arqueo de caja.
                    </p>
                </div>

                <div class="pt-1 flex flex-wrap items-center justify-center sm:justify-start gap-2.5 text-xs">
                    @if (config('app.fastpos.support_email'))
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#F7F5F2] dark:bg-[#121110] border border-[#E7E2DC] dark:border-[#292522] text-stone-700 dark:text-stone-300 font-mono">
                            <span>✉️</span>
                            <span>{{ config('app.fastpos.support_email') }}</span>
                        </span>
                    @endif
                    @if (config('app.fastpos.support_phone'))
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#F7F5F2] dark:bg-[#121110] border border-[#E7E2DC] dark:border-[#292522] text-stone-700 dark:text-stone-300 font-mono">
                            <span>📱</span>
                            <span>{{ config('app.fastpos.support_phone') }}</span>
                        </span>
                    @endif
                    @if (config('app.fastpos.support_website'))
                        <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#F7F5F2] dark:bg-[#121110] border border-[#E7E2DC] dark:border-[#292522] text-stone-700 dark:text-stone-300 font-mono">
                            <span>🌐</span>
                            <span>{{ config('app.fastpos.support_website') }}</span>
                        </span>
                    @endif
                </div>

                <p class="text-[11px] text-stone-400 dark:text-stone-500 pt-1">
                    &copy; 2027 Carlos Rojas. Todos los derechos reservados.
                </p>
            </div>
        </div>
    </section>
</div>

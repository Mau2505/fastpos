@php
    $logoUrl = $settings->logoUrl();
@endphp
<div class="space-y-6"
     x-data
     @keydown.window="
        if (!@js((bool) $selectedUser)) return;
        if ($event.key >= '0' && $event.key <= '9') {
            $event.preventDefault();
            $wire.appendDigit($event.key);
        } else if ($event.key === 'Backspace') {
            $event.preventDefault();
            $wire.backspace();
        } else if ($event.key === 'Enter') {
            $event.preventDefault();
            $wire.submitPin();
        } else if ($event.key === 'Escape') {
            $event.preventDefault();
            $wire.backToUsers();
        }
     ">
    {{-- Cabecera Marca Blanca --}}
    <div class="text-center space-y-3">
        @if ($logoUrl)
            <img src="{{ $logoUrl }}" alt="{{ $settings->business_name }}"
                 class="w-16 h-16 mx-auto rounded-2xl object-cover border border-stone-200 dark:border-stone-800 shadow-md bg-white">
        @else
            <div class="w-16 h-16 mx-auto rounded-2xl bg-gradient-to-br from-orange-500 to-orange-600 text-white font-extrabold text-2xl flex items-center justify-center shadow-md">
                {{ mb_strtoupper(mb_substr($settings->business_name, 0, 2)) }}
            </div>
        @endif

        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900 dark:text-stone-100 tracking-tight">
                {{ $settings->business_name }}
            </h1>
            <p class="text-xs sm:text-sm text-stone-500 dark:text-stone-400 mt-0.5">
                {{ $selectedUser ? 'Ingresa tu PIN de 4 dígitos para continuar' : 'Selecciona tu perfil para iniciar turno' }}
            </p>
        </div>
    </div>

    @if ($errorMessage)
        <div class="max-w-md mx-auto px-4 py-3 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs sm:text-sm font-semibold text-center">
            {{ $errorMessage }}
        </div>
    @endif

    @if (! $selectedUser)
        {{-- PASO 1: Cuadrícula de Usuarios Activos --}}
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            @forelse ($activeUsers as $u)
                @php
                    $roleBadgeClass = match (true) {
                        $u->isAdmin() => 'bg-orange-50 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300 border-orange-200 dark:border-orange-800',
                        $u->isCashier() => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                        default => 'bg-stone-100 dark:bg-stone-800 text-stone-700 dark:text-stone-300 border-stone-200 dark:border-stone-700',
                    };
                @endphp
                <button type="button"
                        wire:click="selectUser({{ $u->id }})"
                        class="group p-6 rounded-2xl bg-white dark:bg-[#181B20] border border-stone-200/80 dark:border-stone-800 hover:border-orange-500 shadow-sm hover:shadow-md active:scale-95 transition-all cursor-pointer flex flex-col items-center text-center gap-3">
                    <div class="w-14 h-14 rounded-2xl bg-[#121417] text-white font-extrabold text-xl flex items-center justify-center group-hover:bg-orange-600 transition shadow-sm">
                        {{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}
                    </div>
                    <div>
                        <div class="font-bold text-base text-stone-900 dark:text-stone-100">{{ $u->name }}</div>
                        <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $roleBadgeClass }}">
                            {{ $u->roleLabel() }}
                        </span>
                    </div>
                </button>
            @empty
                <div class="col-span-full p-8 rounded-2xl bg-white dark:bg-[#181B20] border border-stone-200 dark:border-stone-800 text-center text-stone-500 text-sm">
                    No hay empleados activos configurados.
                </div>
            @endforelse
        </div>
    @else
        {{-- PASO 2: Teclado Numérico Táctil Estilo POS --}}
        <div class="max-w-sm mx-auto bg-white dark:bg-[#181B20] rounded-3xl border border-stone-200/80 dark:border-stone-800 shadow-lg overflow-hidden">
            <div class="px-5 py-4 bg-[#121417] text-white flex items-center justify-between">
                <button type="button" wire:click="backToUsers"
                        class="text-xs font-semibold text-stone-300 hover:text-white transition cursor-pointer">
                    &larr; Cambiar
                </button>
                <div class="text-right">
                    <div class="font-bold text-sm leading-tight">{{ $selectedUser->name }}</div>
                    <div class="text-[11px] text-orange-400 font-semibold">{{ $selectedUser->roleLabel() }}</div>
                </div>
            </div>

            <div class="p-6 space-y-6">
                {{-- 4 Indicadores Circulares de Dígitos --}}
                <div class="flex items-center justify-center gap-4 py-2" aria-label="Indicador de PIN">
                    @for ($i = 0; $i < 4; $i++)
                        <div class="w-4 h-4 rounded-full transition-all duration-150 {{ strlen($pin) > $i ? 'bg-orange-600 scale-110 shadow-sm' : 'bg-stone-200 dark:bg-stone-700' }}"></div>
                    @endfor
                </div>

                {{-- Cuadrícula Táctil 0-9 + Borrar + Entrar --}}
                <div class="grid grid-cols-3 gap-3">
                    @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9'] as $digit)
                        <button type="button"
                                wire:click="appendDigit('{{ $digit }}')"
                                class="h-15 rounded-2xl bg-[#F6F4EF] dark:bg-[#121418] hover:bg-stone-200 dark:hover:bg-stone-800 active:scale-95 border border-stone-200/80 dark:border-stone-700 text-stone-900 dark:text-stone-100 font-mono font-bold text-2xl transition cursor-pointer">
                            {{ $digit }}
                        </button>
                    @endforeach

                    <button type="button"
                            wire:click="backspace"
                            class="h-15 rounded-2xl bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 active:scale-95 text-stone-700 dark:text-stone-200 font-semibold text-sm transition cursor-pointer">
                        Borrar
                    </button>

                    <button type="button"
                            wire:click="appendDigit('0')"
                            class="h-15 rounded-2xl bg-[#F6F4EF] dark:bg-[#121418] hover:bg-stone-200 dark:hover:bg-stone-800 active:scale-95 border border-stone-200/80 dark:border-stone-700 text-stone-900 dark:text-stone-100 font-mono font-bold text-2xl transition cursor-pointer">
                        0
                    </button>

                    <button type="button"
                            wire:click="submitPin"
                            class="h-15 rounded-2xl bg-orange-600 hover:bg-orange-700 active:scale-95 text-white font-bold text-sm shadow-sm transition cursor-pointer">
                        Entrar
                    </button>
                </div>
            </div>
        </div>
    @endif

    @if (app()->environment('local'))
        <p class="text-center text-[11px] font-mono text-stone-400 dark:text-stone-500 pt-2">
            PINs demo (local): Admin: 1111 &middot; Cajera: 2222 &middot; Mesero: 3333
        </p>
    @endif
</div>

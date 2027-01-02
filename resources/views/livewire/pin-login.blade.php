@php
    $logoUrl = $settings->logoUrl();
    $userCount = $activeUsers->count();
    $useTwoColGrid = $userCount > 0 && $userCount <= 4 && $userCount % 2 === 0;
@endphp
<div class="space-y-6"
     x-data="{ shaking: false, loginSuccess: false, showPassword: false }"
     @login-error.window="
        loginSuccess = false;
        window.UiSounds?.playLoginError();
        shaking = false;
        $nextTick(() => {
            shaking = true;
            setTimeout(() => shaking = false, 460);
        });
     "
     @login-success.window="
        loginSuccess = true;
        window.UiSounds?.playLoginSuccess();
     "
     @keydown.window="
        if (@js($loginMode !== 'pin') || !@js((bool) $selectedUser)) return;
        if ($event.key >= '0' && $event.key <= '9') {
            $event.preventDefault();
            window.UiSounds?.playKeyTick();
            $wire.appendDigit($event.key);
        } else if ($event.key === 'Backspace') {
            $event.preventDefault();
            window.UiSounds?.playKeyTick();
            $wire.backspace();
        } else if ($event.key === 'Enter') {
            $event.preventDefault();
            $wire.submitPin();
        } else if ($event.key === 'Escape') {
            $event.preventDefault();
            $wire.backToUsers();
        }
     ">
    {{-- Cabecera Marca Blanca con Emblema Circular --}}
    <div class="text-center space-y-3">
        <div class="w-20 h-20 mx-auto rounded-full overflow-hidden ring-2 ring-amber-600/30 shadow-md shrink-0 bg-[#181614]">
            <img src="{{ $logoUrl }}" alt="{{ $settings->business_name }}"
                 class="w-full h-full object-cover scale-[1.06] block">
        </div>

        <div>
            <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-900 dark:text-stone-100 tracking-tight">
                {{ $settings->business_name }}
            </h1>
            <p class="text-xs sm:text-sm text-stone-500 dark:text-stone-400 mt-0.5">
                @if ($loginMode === 'credentials')
                    Ingresa con tu correo o usuario y contraseña
                @elseif ($selectedUser)
                    Ingresa tu PIN de 4 dígitos para continuar
                @else
                    Selecciona tu perfil para iniciar turno
                @endif
            </p>
        </div>

        {{-- Segmented Control / Pestañas de Doble Modo de Acceso --}}
        <div class="pt-1 flex justify-center">
            <div class="inline-flex items-center p-1 rounded-2xl bg-stone-200/75 dark:bg-[#181614] border border-[#E7E2DC] dark:border-[#292522] shadow-inner gap-1">
                <button type="button"
                        wire:click="switchMode('pin')"
                        @click="window.UiSounds?.playKeyTick()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all duration-150 ease-out cursor-pointer {{ $loginMode === 'pin' ? 'bg-gradient-to-r from-[#B45309] to-[#D97706] text-white shadow-md shadow-amber-900/15' : 'text-stone-600 dark:text-stone-300 hover:text-stone-900 dark:hover:text-white hover:bg-white/60 dark:hover:bg-white/5' }}">
                    <span>⚡</span>
                    <span>Inicio Rápido</span>
                </button>

                <button type="button"
                        wire:click="switchMode('credentials')"
                        @click="window.UiSounds?.playKeyTick()"
                        class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all duration-150 ease-out cursor-pointer {{ $loginMode === 'credentials' ? 'bg-gradient-to-r from-[#B45309] to-[#D97706] text-white shadow-md shadow-amber-900/15' : 'text-stone-600 dark:text-stone-300 hover:text-stone-900 dark:hover:text-white hover:bg-white/60 dark:hover:bg-white/5' }}">
                    <span>🔐</span>
                    <span>Usuario y Contraseña</span>
                </button>
            </div>
        </div>
    </div>

    @if ($errorMessage)
        <div class="max-w-md mx-auto px-4 py-3 rounded-2xl bg-rose-50 dark:bg-rose-950/60 border border-rose-300 dark:border-rose-800 text-rose-800 dark:text-rose-200 text-xs sm:text-sm font-semibold text-center">
            {{ $errorMessage }}
        </div>
    @endif

    @if ($loginMode === 'pin')
        @if (! $selectedUser)
            {{-- PASO 1: Organización Simétrica de Perfiles --}}
            @if ($activeUsers->isEmpty())
                <div class="max-w-md mx-auto p-8 rounded-2xl bg-white dark:bg-[#181614] border border-[#E7E2DC] dark:border-[#292522] text-center text-stone-500 text-sm">
                    No hay empleados activos configurados.
                </div>
            @elseif ($useTwoColGrid)
                {{-- 2 o 4 perfiles: Grilla simétrica 2 columnas centrada (2 arriba, 2 abajo) --}}
                <div class="grid grid-cols-2 max-w-md mx-auto gap-4">
                    @foreach ($activeUsers as $u)
                        @php
                            $roleBadgeClass = match (true) {
                                $u->isAdmin() => 'bg-[#B45309]/10 dark:bg-[#D97706]/15 text-[#B45309] dark:text-amber-400 border-[#B45309]/25 dark:border-[#D97706]/30',
                                $u->isCashier() => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                                $u->isKitchen() => 'bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border-sky-200 dark:border-sky-800',
                                default => 'bg-stone-100 dark:bg-[#221F1D] text-stone-700 dark:text-stone-300 border-[#E7E2DC] dark:border-[#292522]',
                            };
                        @endphp
                        <button type="button"
                                wire:key="pin-user-{{ $u->id }}"
                                @click="window.UiSounds?.playKeyTick()"
                                wire:click="selectUser({{ $u->id }})"
                                class="group p-5 sm:p-6 rounded-2xl bg-white dark:bg-[#181614] border border-[#E7E2DC] dark:border-[#292522] hover:border-[#B45309] dark:hover:border-[#D97706] shadow-sm hover:shadow-md active:scale-[0.97] transition-all duration-150 ease-out cursor-pointer flex flex-col items-center text-center gap-3">
                            <div class="w-14 h-14 rounded-2xl bg-[#181614] dark:bg-[#24211E] text-white font-extrabold text-xl flex items-center justify-center group-hover:bg-gradient-to-br group-hover:from-[#B45309] group-hover:to-[#D97706] transition-all shadow-sm">
                                {{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0 w-full">
                                <div class="font-bold text-sm sm:text-base text-stone-900 dark:text-stone-100 truncate">{{ $u->name }}</div>
                                <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $roleBadgeClass }}">
                                    {{ $u->roleLabel() }}
                                </span>
                            </div>
                        </button>
                    @endforeach
                </div>
            @else
                {{-- 1, 3 o > 4 perfiles: Flex centrado con tarjetas uniformes --}}
                <div class="flex flex-wrap justify-center gap-4 max-w-2xl mx-auto">
                    @foreach ($activeUsers as $u)
                        @php
                            $roleBadgeClass = match (true) {
                                $u->isAdmin() => 'bg-[#B45309]/10 dark:bg-[#D97706]/15 text-[#B45309] dark:text-amber-400 border-[#B45309]/25 dark:border-[#D97706]/30',
                                $u->isCashier() => 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
                                $u->isKitchen() => 'bg-sky-50 dark:bg-sky-950/60 text-sky-700 dark:text-sky-300 border-sky-200 dark:border-sky-800',
                                default => 'bg-stone-100 dark:bg-[#221F1D] text-stone-700 dark:text-stone-300 border-[#E7E2DC] dark:border-[#292522]',
                            };
                        @endphp
                        <button type="button"
                                wire:key="pin-user-{{ $u->id }}"
                                @click="window.UiSounds?.playKeyTick()"
                                wire:click="selectUser({{ $u->id }})"
                                class="w-40 sm:w-44 group p-5 sm:p-6 rounded-2xl bg-white dark:bg-[#181614] border border-[#E7E2DC] dark:border-[#292522] hover:border-[#B45309] dark:hover:border-[#D97706] shadow-sm hover:shadow-md active:scale-[0.97] transition-all duration-150 ease-out cursor-pointer flex flex-col items-center text-center gap-3">
                            <div class="w-14 h-14 rounded-2xl bg-[#181614] dark:bg-[#24211E] text-white font-extrabold text-xl flex items-center justify-center group-hover:bg-gradient-to-br group-hover:from-[#B45309] group-hover:to-[#D97706] transition-all shadow-sm">
                                {{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}
                            </div>
                            <div class="min-w-0 w-full">
                                <div class="font-bold text-sm sm:text-base text-stone-900 dark:text-stone-100 truncate">{{ $u->name }}</div>
                                <span class="inline-block mt-1.5 px-2.5 py-0.5 rounded-full text-[11px] font-bold border {{ $roleBadgeClass }}">
                                    {{ $u->roleLabel() }}
                                </span>
                            </div>
                        </button>
                    @endforeach
                </div>
            @endif
        @else
            {{-- PASO 2: Teclado Numérico Táctil Estilo POS --}}
            <div :class="shaking ? 'animate-shake ring-2 ring-rose-500/70' : ''"
                 class="max-w-sm mx-auto bg-white dark:bg-[#181614] rounded-3xl border border-[#E7E2DC] dark:border-[#292522] shadow-xl overflow-hidden transition-shadow duration-150">
                <div class="px-4 py-3.5 bg-[#F7F5F2] dark:bg-[#121110] border-b border-[#E7E2DC] dark:border-[#292522] flex items-center justify-between gap-3">
                    <button type="button"
                            wire:click="backToUsers"
                            @click="window.UiSounds?.playKeyTick()"
                            class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs sm:text-sm font-semibold bg-white hover:bg-amber-50 text-stone-700 hover:text-[#B45309] border border-[#E7E2DC] hover:border-amber-600/40 dark:bg-[#221F1D] dark:hover:bg-[#D97706]/15 dark:text-stone-200 dark:hover:text-amber-400 dark:border-[#292522] dark:hover:border-amber-500/40 shadow-sm active:scale-[0.97] transition-all cursor-pointer shrink-0">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18" />
                        </svg>
                        <span>Cambiar perfil</span>
                    </button>

                    <div class="text-right min-w-0">
                        <div class="font-bold text-sm text-stone-900 dark:text-white leading-tight truncate">{{ $selectedUser->name }}</div>
                        <div class="text-[11px] text-[#B45309] dark:text-amber-400 font-semibold">{{ $selectedUser->roleLabel() }}</div>
                    </div>
                </div>

                <div class="p-6 space-y-6">
                    {{-- 4 Indicadores Circulares de Dígitos --}}
                    <div class="flex items-center justify-center gap-4 py-2" aria-label="Indicador de PIN">
                        @for ($i = 0; $i < 4; $i++)
                            <div class="w-4 h-4 rounded-full transition-all duration-150 {{ strlen($pin) > $i ? 'bg-gradient-to-br from-[#B45309] to-[#D97706] scale-115 shadow-sm shadow-amber-700/40' : 'bg-stone-200 dark:bg-[#292522]' }}"></div>
                        @endfor
                    </div>

                    {{-- Cuadrícula Táctil 0-9 + Borrar + Entrar --}}
                    <div class="grid grid-cols-3 gap-3">
                        @foreach (['1', '2', '3', '4', '5', '6', '7', '8', '9'] as $digit)
                            <button type="button"
                                    @click="window.UiSounds?.playKeyTick()"
                                    wire:click="appendDigit('{{ $digit }}')"
                                    class="h-15 rounded-2xl bg-[#F7F5F2] dark:bg-[#121110] hover:bg-stone-200/80 dark:hover:bg-[#24211E] active:scale-[0.96] border border-[#E7E2DC] dark:border-[#292522] text-stone-900 dark:text-stone-100 font-mono font-bold text-2xl transition-all duration-150 ease-out cursor-pointer">
                                {{ $digit }}
                            </button>
                        @endforeach

                        <button type="button"
                                @click="window.UiSounds?.playKeyTick()"
                                wire:click="backspace"
                                class="h-15 rounded-2xl bg-stone-100 dark:bg-[#221F1D] hover:bg-stone-200 dark:hover:bg-[#2D2926] active:scale-[0.96] border border-[#E7E2DC] dark:border-[#292522] text-stone-700 dark:text-stone-200 font-semibold text-sm transition-all duration-150 ease-out cursor-pointer">
                            Borrar
                        </button>

                        <button type="button"
                                @click="window.UiSounds?.playKeyTick()"
                                wire:click="appendDigit('0')"
                                class="h-15 rounded-2xl bg-[#F7F5F2] dark:bg-[#121110] hover:bg-stone-200/80 dark:hover:bg-[#24211E] active:scale-[0.96] border border-[#E7E2DC] dark:border-[#292522] text-stone-900 dark:text-stone-100 font-mono font-bold text-2xl transition-all duration-150 ease-out cursor-pointer">
                            0
                        </button>

                        <button type="button"
                                wire:click="submitPin"
                                :class="loginSuccess
                                    ? 'bg-gradient-to-r from-emerald-600 to-teal-600 shadow-emerald-600/25'
                                    : 'bg-gradient-to-r from-[#B45309] to-[#D97706] hover:from-[#92400E] hover:to-[#B45309] shadow-amber-900/20'"
                                class="h-15 rounded-2xl text-white font-semibold tracking-wide text-sm shadow-md active:scale-[0.98] transition-all duration-150 ease-out cursor-pointer">
                            <span x-show="!loginSuccess">Entrar</span>
                            <span x-show="loginSuccess" x-cloak class="text-xs font-bold">&#10003; Acceso...</span>
                        </button>
                    </div>
                </div>
            </div>
        @endif
    @else
        {{-- PESTAÑA 2: Formulario Clásico de Usuario y Contraseña --}}
        <div :class="shaking ? 'animate-shake ring-2 ring-rose-500/70' : ''"
             class="max-w-md mx-auto bg-white dark:bg-[#181614] rounded-3xl border border-[#E7E2DC] dark:border-[#292522] shadow-xl overflow-hidden transition-shadow duration-150">
            <form wire:submit="submitCredentials" class="p-6 sm:p-7 space-y-4">
                <div>
                    <label for="login-email" class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">
                        Correo o Usuario
                    </label>
                    <input id="login-email"
                           type="text"
                           wire:model="email"
                           @input="window.UiSounds?.playKeyTick()"
                           autocomplete="username"
                           placeholder="Ej: admin@pos.local"
                           class="w-full px-4 py-3 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm font-medium focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30 transition">
                </div>

                <div>
                    <label for="login-password" class="block text-xs font-bold uppercase tracking-wider text-stone-700 dark:text-stone-300 mb-1.5">
                        Contraseña
                    </label>
                    <div class="relative">
                        <input id="login-password"
                               :type="showPassword ? 'text' : 'password'"
                               wire:model="password"
                               @input="window.UiSounds?.playKeyTick()"
                               autocomplete="current-password"
                               placeholder="••••••••"
                               class="w-full pl-4 pr-12 py-3 rounded-xl border border-[#E7E2DC] dark:border-[#292522] bg-white dark:bg-[#121110] text-stone-900 dark:text-stone-100 placeholder:text-stone-400 dark:placeholder:text-stone-500 text-sm font-medium focus:outline-none focus:border-amber-600 focus:ring-2 focus:ring-amber-600/30 transition">
                        <button type="button"
                                @click="showPassword = !showPassword; window.UiSounds?.playKeyTick()"
                                :aria-label="showPassword ? 'Ocultar contraseña' : 'Mostrar contraseña'"
                                class="absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg text-stone-400 hover:text-stone-700 dark:hover:text-stone-200 hover:bg-stone-100 dark:hover:bg-[#221F1D] flex items-center justify-center transition cursor-pointer">
                            <svg x-show="!showPassword" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            <svg x-show="showPassword" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                            </svg>
                        </button>
                    </div>
                </div>

                <button type="submit"
                        :class="loginSuccess
                            ? 'bg-gradient-to-r from-emerald-600 to-teal-600 shadow-emerald-600/25'
                            : 'bg-gradient-to-r from-[#B45309] to-[#D97706] hover:from-[#92400E] hover:to-[#B45309] shadow-amber-900/20'"
                        class="w-full min-h-[44px] py-3 rounded-xl text-white font-semibold tracking-wide text-sm shadow-md active:scale-[0.98] transition-all duration-150 ease-out cursor-pointer">
                    <span x-show="!loginSuccess">Iniciar Sesión</span>
                    <span x-show="loginSuccess" x-cloak>&#10003; Acceso concedido...</span>
                </button>
            </form>
        </div>
    @endif

    @if (! app()->isProduction())
        <p class="text-center text-[11px] font-mono text-stone-400 dark:text-stone-500 pt-1">
            PINs demo (local): Admin: 1111 &middot; Cajera: 2222 &middot; Mesero: 3333 &middot; Cocina: 4444
        </p>
    @endif

    {{-- Placa horizontal del Desarrollador --}}
    <div class="mt-6 flex flex-col items-center justify-center gap-2.5">
        <div class="w-72 sm:w-80 h-20 sm:h-24 mx-auto rounded-xl overflow-hidden bg-[#0B1018] border border-[#E7E2DC] dark:border-white/10 shadow-md flex items-center justify-center">
            <img src="{{ asset('images/' . rawurlencode('Para los sistemas.png')) }}"
                 alt="Carlos Rojas — Software Developer"
                 class="w-full h-full object-cover object-center scale-[1.32] block">
        </div>
        <p class="text-center text-[11px] text-stone-400 dark:text-stone-500">
            &copy; 2027 Carlos Rojas — Software Developer &bull; Todos los derechos reservados.
        </p>
    </div>
</div>

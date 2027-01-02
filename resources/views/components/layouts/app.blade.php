@php
    $business = \App\Models\BusinessSetting::current();
    $logoUrl = $business->logoUrl();
    $currentUser = auth()->user();
    $isAdminUser = $currentUser?->isAdmin() ?? false;
    $isKitchenUser = $currentUser?->isKitchen() ?? false;
    $canChargeUser = $currentUser?->canCharge() ?? false;
    $canAccessKitchen = $currentUser?->canAccessKitchen() ?? false;
    $hasOpenCashShift = $canChargeUser
        && \Illuminate\Support\Facades\Schema::hasTable('cash_shifts')
        && \App\Models\CashShift::query()->where('status', 'open')->exists();

    $isManagementActive = request()->routeIs('inventory.*', 'menu.manager', 'users.*', 'settings.*', 'reports.*');
    $isPosTerminal = request()->routeIs('pos.terminal');

    $activePill = 'bg-[#B45309]/12 dark:bg-[#D97706]/15 text-[#B45309] dark:text-amber-400 border border-[#B45309]/30 dark:border-[#D97706]/35 font-semibold shadow-xs';
    $inactivePill = 'text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/5 hover:text-stone-900 dark:hover:text-white border border-transparent font-medium';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ isset($title) ? $title . ' — ' . $business->business_name : $business->business_name }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/Logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('images/Logo.png') }}">
    <script>
        (function () {
            const applyTheme = () => {
                const saved = localStorage.getItem('theme');
                if (saved === 'dark') {
                    document.documentElement.classList.add('dark');
                } else {
                    document.documentElement.classList.remove('dark');
                }
            };
            applyTheme();
            if (!window.__fastposThemeListenerBound) {
                window.__fastposThemeListenerBound = true;
                document.addEventListener('livewire:navigated', applyTheme);
            }
            window.toggleFastPosTheme = function () {
                const isDark = document.documentElement.classList.toggle('dark');
                localStorage.setItem('theme', isDark ? 'dark' : 'light');
            };
        })();
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
    <style>
        [x-cloak] {
            display: none !important;
        }
        @media print {
            body * {
                visibility: hidden;
            }
            .printable-ticket, .printable-ticket * {
                visibility: visible;
            }
            .printable-ticket {
                position: absolute;
                left: 0;
                top: 0;
                width: {{ $business->ticket_width === '58mm' ? '58mm' : '80mm' }};
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body class="bg-[#F7F5F2] dark:bg-[#0E0D0C] text-stone-900 dark:text-stone-100 font-sans antialiased min-h-screen flex flex-col transition-colors duration-200">
    @if ($isKitchenUser)
        {{-- BARRA SUPERIOR MINIMALISTA — MODO TABLET KDS (100% PANTALLA, SIN DISTRACCIONES) --}}
        <header x-data="{
                    nowText: '',
                    isFullscreen: false,
                    _clockTick: null,
                    _fsHandler: null,
                    soundOn: (typeof window.PosSounds !== 'undefined') ? window.PosSounds.isEnabled() : (localStorage.getItem('fastpos_sound_enabled') !== 'false'),
                    updateClock() {
                        this.nowText = new Date().toLocaleTimeString('es-CO', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
                    },
                    init() {
                        this.destroy();
                        this.updateClock();
                        this._clockTick = setInterval(() => this.updateClock(), 1000);
                        this._fsHandler = () => { this.isFullscreen = Boolean(document.fullscreenElement); };
                        document.addEventListener('fullscreenchange', this._fsHandler);
                    },
                    destroy() {
                        if (this._clockTick) {
                            clearInterval(this._clockTick);
                            this._clockTick = null;
                        }
                        if (this._fsHandler) {
                            document.removeEventListener('fullscreenchange', this._fsHandler);
                            this._fsHandler = null;
                        }
                    },
                    toggleFullscreen() {
                        if (!document.fullscreenElement) {
                            document.documentElement.requestFullscreen?.().catch(() => {});
                        } else {
                            document.exitFullscreen?.().catch(() => {});
                        }
                    },
                    toggleSound() {
                        this.soundOn = window.PosSounds ? window.PosSounds.toggle('newOrder') : !this.soundOn;
                        if (this.soundOn) {
                            window.UiSounds?.playKitchenBell();
                        }
                    }
                }"
                @pos-sound-state-changed.window="soundOn = $event.detail.enabled"
                class="sticky top-0 z-40 backdrop-blur-md bg-white/95 dark:bg-[#0E0D0C]/95 border-b border-[#E7E2DC] dark:border-[#292522] transition-colors">
            <div class="max-w-[1600px] mx-auto min-h-16 py-2 px-4 flex flex-wrap items-center justify-between gap-3">
                {{-- Izquierda: Logo circular La Estiba + Cocina — En Vivo --}}
                <div class="flex items-center gap-3 shrink-0">
                    <div class="w-10 h-10 rounded-full overflow-hidden ring-2 ring-amber-600/35 shadow-md shrink-0 bg-[#181614]">
                        <img src="{{ $logoUrl }}" alt="{{ $business->business_name }}"
                             class="w-full h-full object-cover scale-[1.06] block">
                    </div>
                    <div class="leading-tight">
                        <div class="flex items-center gap-2">
                            <span class="relative flex h-2.5 w-2.5 shrink-0">
                                <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex rounded-full h-2.5 w-2.5 bg-emerald-500"></span>
                            </span>
                            <span class="font-extrabold text-base sm:text-lg text-stone-900 dark:text-white tracking-tight">Cocina — En Vivo</span>
                        </div>
                        <div class="text-[11px] font-semibold text-stone-500 dark:text-stone-400">{{ $business->business_name }}</div>
                    </div>
                </div>

                {{-- Derecha: Reloj en vivo, Pantalla Completa, Sonido Activo, Tema y Salir --}}
                <div class="flex items-center flex-wrap gap-2 shrink-0">
                    <div class="px-3 py-1.5 rounded-xl bg-[#F7F5F2] dark:bg-[#181614] border border-[#E7E2DC] dark:border-[#292522] font-mono font-bold text-xs sm:text-sm tabular-nums text-stone-800 dark:text-amber-400">
                        <span x-text="nowText">{{ now()->format('h:i:s A') }}</span>
                    </div>

                    <button type="button"
                            @click="toggleFullscreen()"
                            :title="isFullscreen ? 'Salir de pantalla completa' : 'Activar pantalla completa'"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#F7F5F2] dark:bg-[#181614] hover:bg-stone-200/80 dark:hover:bg-[#24211E] border border-[#E7E2DC] dark:border-[#292522] text-stone-700 dark:text-stone-200 text-xs font-semibold active:scale-[0.98] transition cursor-pointer">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                        </svg>
                        <span class="hidden md:inline" x-text="isFullscreen ? 'Salir Pantalla' : 'Pantalla Completa'">Pantalla Completa</span>
                    </button>

                    <button type="button"
                            @click="toggleSound()"
                            :class="soundOn
                                ? 'bg-emerald-600/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/35 hover:bg-emerald-600/25'
                                : 'bg-rose-500/10 text-rose-600 dark:text-rose-400 border-rose-500/30 hover:bg-rose-500/20'"
                            class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl border text-xs font-bold active:scale-[0.98] transition cursor-pointer">
                        <span x-text="soundOn ? '🔊' : '🔇'">🔊</span>
                        <span class="hidden sm:inline" x-text="soundOn ? 'Sonido Activo' : 'Silenciado'">Sonido Activo</span>
                    </button>

                    <button type="button" onclick="window.toggleFastPosTheme()"
                            title="Cambiar modo claro / oscuro"
                            class="w-9 h-9 rounded-xl bg-[#F7F5F2] dark:bg-[#181614] hover:bg-stone-200 dark:hover:bg-[#24211E] border border-[#E7E2DC] dark:border-[#292522] flex items-center justify-center text-sm transition cursor-pointer shrink-0">
                        <span class="dark:hidden">&#127769;</span>
                        <span class="hidden dark:inline">&#9728;&#65039;</span>
                    </button>

                    <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                        @csrf
                        <button type="submit"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-600/10 hover:bg-rose-600 text-rose-600 dark:text-rose-400 hover:text-white border border-rose-500/30 text-xs font-bold active:scale-[0.98] transition cursor-pointer">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span>Salir</span>
                        </button>
                    </form>
                </div>
            </div>
        </header>
    @else
    <header x-data="{ mobileMenuOpen: false }"
            class="sticky top-0 z-40 backdrop-blur-md bg-white/90 dark:bg-[#0E0D0C]/90 border-b border-[#E7E2DC] dark:border-[#292522] transition-colors">
        <div class="max-w-[1600px] mx-auto h-16 px-4 flex items-center justify-between gap-3">
            {{-- Marca / Logo Circular --}}
            <a href="{{ route('pos.tables') }}" wire:navigate class="flex items-center gap-2.5 group shrink-0">
                <div class="w-10 h-10 rounded-full overflow-hidden ring-2 ring-amber-600/30 shadow-md shrink-0 bg-[#181614]">
                    <img src="{{ $logoUrl }}" alt="{{ $business->business_name }}"
                         class="w-full h-full object-cover scale-[1.06] block">
                </div>
                <div class="leading-tight hidden sm:block">
                    <div class="font-bold text-sm text-stone-900 dark:text-white tracking-tight whitespace-nowrap">{{ $business->business_name }}</div>
                    <div class="text-[10px] font-mono text-stone-500 dark:text-stone-400 uppercase tracking-wider whitespace-nowrap">POS &middot; {{ $business->currency_code }}</div>
                </div>
            </a>

            {{-- Navegación Central Desktop (lg+) --}}
            <nav class="hidden lg:flex items-center gap-1.5 shrink-0">
                <a href="{{ route('pos.tables') }}" wire:navigate
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-sm whitespace-nowrap transition {{ request()->routeIs('pos.*') ? $activePill : $inactivePill }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span>Mesas</span>
                </a>

                <a href="{{ route('menu.catalog') }}" wire:navigate
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-sm whitespace-nowrap transition {{ request()->routeIs('menu.catalog') ? $activePill : $inactivePill }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span>Carta</span>
                </a>

                @if ($canAccessKitchen)
                    <a href="{{ route('kitchen.display') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-sm whitespace-nowrap transition {{ request()->routeIs('kitchen.*') ? $activePill : $inactivePill }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.5 3 5 5.6 5 9a5 5 0 11-10 0c0-2.1 1.1-4.1 2.2-5.4.2 1.6 1 2.6 2 3.1-.1-2.5.3-4.7.8-6.7z" />
                        </svg>
                        <span>Cocina</span>
                        <livewire:kitchen-badge />
                    </a>
                @endif

                @if ($canChargeUser)
                    <a href="{{ route('cash.register') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-sm whitespace-nowrap transition {{ request()->routeIs('cash.*') ? $activePill : $inactivePill }}">
                        <span class="w-2 h-2 rounded-full shrink-0 {{ $hasOpenCashShift ? 'bg-emerald-500 shadow-xs shadow-emerald-500/50' : 'bg-amber-400' }}"
                              title="{{ $hasOpenCashShift ? 'Turno abierto' : 'Caja cerrada' }}"></span>
                        <span>Caja</span>
                    </a>
                @endif

                {{-- Dropdown Gestión (SOLO Admin) --}}
                @if ($isAdminUser)
                    <div x-data="{ open: false }"
                         @click.outside="open = false"
                         @keydown.escape.window="open = false"
                         class="relative">
                        <button type="button"
                                @click="open = !open"
                                :aria-expanded="open"
                                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-sm whitespace-nowrap transition cursor-pointer {{ $isManagementActive ? $activePill : $inactivePill }}">
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Gestión</span>
                            <svg class="w-3.5 h-3.5 transition-transform duration-150" :class="open ? 'rotate-180' : ''" fill="none" stroke="currentColor" stroke-width="2.4" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                            </svg>
                        </button>

                        <div x-show="open"
                             x-cloak
                             x-transition:enter="transition ease-out duration-150"
                             x-transition:enter-start="opacity-0 scale-95 -translate-y-1"
                             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
                             x-transition:leave="transition ease-in duration-100"
                             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
                             x-transition:leave-end="opacity-0 scale-95 -translate-y-1"
                             class="absolute left-0 top-full mt-2 w-56 rounded-2xl bg-white dark:bg-[#181614] border border-[#E7E2DC] dark:border-[#292522] shadow-2xl p-2 space-y-1 z-50">
                            <a href="{{ route('inventory.dashboard') }}" wire:navigate @click="open = false"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('inventory.*') ? 'bg-[#B45309]/12 dark:bg-[#D97706]/15 text-[#B45309] dark:text-amber-400 font-semibold' : 'text-stone-700 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-white/5 font-medium' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                                <span>Inventario</span>
                            </a>

                            <a href="{{ route('reports.index') }}" wire:navigate @click="open = false"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('reports.*') ? 'bg-[#B45309]/12 dark:bg-[#D97706]/15 text-[#B45309] dark:text-amber-400 font-semibold' : 'text-stone-700 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-white/5 font-medium' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-6m3 6V7m3 10v-4m4 8H5a2 2 0 01-2-2V5a2 2 0 012-2h14a2 2 0 012 2v14a2 2 0 01-2 2z" />
                                </svg>
                                <span>Reportes</span>
                            </a>

                            <a href="{{ route('menu.manager') }}" wire:navigate @click="open = false"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('menu.manager') ? 'bg-[#B45309]/12 dark:bg-[#D97706]/15 text-[#B45309] dark:text-amber-400 font-semibold' : 'text-stone-700 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-white/5 font-medium' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                <span>Menú y Recetas</span>
                            </a>

                            <a href="{{ route('users.manager') }}" wire:navigate @click="open = false"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('users.*') ? 'bg-[#B45309]/12 dark:bg-[#D97706]/15 text-[#B45309] dark:text-amber-400 font-semibold' : 'text-stone-700 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-white/5 font-medium' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Equipo / Usuarios</span>
                            </a>

                            <div class="my-1 border-t border-[#E7E2DC] dark:border-[#292522]"></div>

                            <a href="{{ route('settings.manager') }}" wire:navigate @click="open = false"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('settings.*') ? 'bg-[#B45309]/12 dark:bg-[#D97706]/15 text-[#B45309] dark:text-amber-400 font-semibold' : 'text-stone-700 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-white/5 font-medium' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6V4m0 2a2 2 0 100 4m0-4a2 2 0 110 4m-6 8a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4m6 6v10m6-2a2 2 0 100-4m0 4a2 2 0 110-4m0 4v2m0-6V4" />
                                </svg>
                                <span>Configuración</span>
                            </a>
                        </div>
                    </div>
                @endif
            </nav>

            {{-- Zona Derecha: Alertas, Modo Oscuro, Usuario y Bloquear --}}
            <div class="flex items-center gap-2 shrink-0">
                @if ($canChargeUser)
                    <livewire:alert-badge />
                @endif

                {{-- Toggle Sonido Global (Web Audio API) --}}
                <button type="button"
                        x-data="{ soundOn: (typeof window.PosSounds !== 'undefined') ? window.PosSounds.isEnabled() : (localStorage.getItem('fastpos_sound_enabled') !== 'false') }"
                        @pos-sound-state-changed.window="soundOn = $event.detail.enabled"
                        @click="soundOn = window.PosSounds ? window.PosSounds.toggle('orderPaid') : !soundOn"
                        :title="soundOn ? 'Sonido activado (clic para silenciar)' : 'Sonido silenciado (clic para activar)'"
                        :aria-label="soundOn ? 'Silenciar alertas sonoras' : 'Activar alertas sonoras'"
                        :class="soundOn
                            ? 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border-emerald-500/30 hover:bg-emerald-500/25'
                            : 'bg-stone-100/90 dark:bg-[#181614] text-stone-400 border-[#E7E2DC] dark:border-[#292522] hover:bg-stone-200 dark:hover:bg-stone-800'"
                        class="w-9 h-9 rounded-full border flex items-center justify-center text-sm transition cursor-pointer shrink-0">
                    <span x-show="soundOn">🔊</span>
                    <span x-show="!soundOn" x-cloak>🔇</span>
                </button>

                {{-- Toggle Modo Claro / Oscuro --}}
                <button type="button" onclick="window.toggleFastPosTheme()"
                        title="Cambiar modo claro / oscuro"
                        class="w-9 h-9 rounded-full bg-stone-100/90 dark:bg-[#181614] hover:bg-stone-200 dark:hover:bg-stone-800 border border-[#E7E2DC] dark:border-[#292522] flex items-center justify-center text-sm transition cursor-pointer shrink-0">
                    <span class="dark:hidden">&#127769;</span>
                    <span class="hidden dark:inline">&#9728;&#65039;</span>
                </button>

                @if ($currentUser)
                    <div class="hidden sm:flex items-center gap-2 pl-2 border-l border-[#E7E2DC] dark:border-[#292522] shrink-0">
                        <div class="flex items-center gap-2 pr-1">
                            <span class="w-8 h-8 rounded-full bg-gradient-to-br from-[#1C1917] to-[#121110] dark:from-[#B45309]/25 dark:to-[#D97706]/25 dark:border dark:border-amber-600/40 text-white dark:text-amber-300 font-bold text-xs flex items-center justify-center shrink-0">
                                {{ mb_strtoupper(mb_substr($currentUser->name, 0, 1)) }}
                            </span>
                            <div class="hidden xl:block leading-tight">
                                <div class="text-xs font-bold text-stone-900 dark:text-stone-100 whitespace-nowrap max-w-[130px] truncate">{{ $currentUser->name }}</div>
                                <div class="text-[10px] font-semibold text-[#B45309] dark:text-amber-400 whitespace-nowrap">{{ $currentUser->roleLabel() }}</div>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                            @csrf
                            <button type="submit"
                                    title="Bloquear sesión y cambiar usuario"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-rose-500/10 hover:bg-rose-600 text-rose-600 dark:text-rose-400 hover:text-white border border-rose-500/25 text-xs font-semibold transition cursor-pointer whitespace-nowrap">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                <span>Bloquear</span>
                            </button>
                        </form>
                    </div>
                @endif

                @if ($currentUser)
                    {{-- Botón rápido Bloquear solo en móvil (< sm) para salir en 1 toque --}}
                    <form method="POST" action="{{ route('logout') }}" class="sm:hidden shrink-0">
                        @csrf
                        <button type="submit"
                                title="Bloquear sesión"
                                aria-label="Bloquear sesión"
                                class="w-9 h-9 rounded-full bg-rose-500/10 hover:bg-rose-600 text-rose-600 dark:text-rose-400 hover:text-white border border-rose-500/25 flex items-center justify-center transition cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                        </button>
                    </form>
                @endif

                {{-- Botón Hamburguesa Móvil / Tablet (< lg) — solo para Gestión (Admin) --}}
                @if ($isAdminUser)
                    <button type="button"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            aria-label="Abrir menú de gestión"
                            class="lg:hidden w-9 h-9 rounded-full bg-stone-100 dark:bg-[#181614] border border-[#E7E2DC] dark:border-[#292522] text-stone-700 dark:text-stone-200 flex items-center justify-center transition cursor-pointer shrink-0">
                        <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                        <svg x-show="mobileMenuOpen" x-cloak class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                @endif
            </div>
        </div>

        {{-- Cajón Desplegable Móvil / Tablet (< lg): Solo Gestión (Admin) --}}
        @if ($isAdminUser)
            <div x-show="mobileMenuOpen"
                 x-cloak
                 x-transition.opacity.duration.150ms
                 @click.outside="mobileMenuOpen = false"
                 class="lg:hidden border-t border-[#E7E2DC] dark:border-[#292522] bg-white/95 dark:bg-[#0E0D0C]/95 backdrop-blur-md px-4 py-4 space-y-4 shadow-xl">

                <div class="space-y-2">
                    <div class="text-[10px] font-bold uppercase tracking-widest text-stone-400 px-1">Gestión</div>
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('inventory.dashboard') }}" wire:navigate @click="mobileMenuOpen = false"
                           class="flex items-center justify-center gap-2 px-3 py-3 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('inventory.*') ? $activePill : 'bg-stone-100 dark:bg-[#181614] text-stone-700 dark:text-stone-200 border border-[#E7E2DC] dark:border-[#292522]' }}">
                            Inventario
                        </a>
                        <a href="{{ route('reports.index') }}" wire:navigate @click="mobileMenuOpen = false"
                           class="flex items-center justify-center gap-2 px-3 py-3 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('reports.*') ? $activePill : 'bg-stone-100 dark:bg-[#181614] text-stone-700 dark:text-stone-200 border border-[#E7E2DC] dark:border-[#292522]' }}">
                            Reportes
                        </a>
                        <a href="{{ route('menu.manager') }}" wire:navigate @click="mobileMenuOpen = false"
                           class="flex items-center justify-center gap-2 px-3 py-3 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('menu.manager') ? $activePill : 'bg-stone-100 dark:bg-[#181614] text-stone-700 dark:text-stone-200 border border-[#E7E2DC] dark:border-[#292522]' }}">
                            Menú y Recetas
                        </a>
                        <a href="{{ route('users.manager') }}" wire:navigate @click="mobileMenuOpen = false"
                           class="flex items-center justify-center gap-2 px-3 py-3 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('users.*') ? $activePill : 'bg-stone-100 dark:bg-[#181614] text-stone-700 dark:text-stone-200 border border-[#E7E2DC] dark:border-[#292522]' }}">
                            Equipo
                        </a>
                        <a href="{{ route('settings.manager') }}" wire:navigate @click="mobileMenuOpen = false"
                           class="flex items-center justify-center gap-2 px-3 py-3 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('settings.*') ? $activePill : 'bg-stone-100 dark:bg-[#181614] text-stone-700 dark:text-stone-200 border border-[#E7E2DC] dark:border-[#292522]' }}">
                            Configuración
                        </a>
                    </div>
                </div>

                @if ($currentUser)
                    <div class="pt-3 border-t border-[#E7E2DC] dark:border-[#292522] flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-9 h-9 rounded-full bg-[#B45309] dark:bg-[#D97706] text-white font-bold text-xs flex items-center justify-center shrink-0">
                                {{ mb_strtoupper(mb_substr($currentUser->name, 0, 1)) }}
                            </span>
                            <div class="leading-tight min-w-0">
                                <div class="text-sm font-bold text-stone-900 dark:text-white truncate">{{ $currentUser->name }}</div>
                                <div class="text-[11px] font-semibold text-[#B45309] dark:text-amber-400">{{ $currentUser->roleLabel() }}</div>
                            </div>
                        </div>

                        <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                            @csrf
                            <button type="submit"
                                    class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-sm cursor-pointer whitespace-nowrap">
                                <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                                <span>Bloquear</span>
                            </button>
                        </form>
                    </div>
                @endif
            </div>
        @endif
    </header>
    @endif

    <main class="flex-1 w-full pt-4 sm:pt-6 {{ $isPosTerminal ? 'pb-10' : 'pb-6' }} px-3.5 sm:px-6 {{ $isKitchenUser ? 'max-w-[1600px]' : 'max-w-7xl' }} mx-auto">
        {{ $slot }}
    </main>

    {{-- Pie de página comercial con marca del desarrollador y modal "Acerca del Sistema" (solo admin y cajero) --}}
    @if (! $isPosTerminal && ! $isKitchenUser)
        <div @if ($canChargeUser) x-data="{ aboutModalOpen: false }" @keydown.escape.window="aboutModalOpen = false" @endif
             class="w-full mt-auto">
            <footer class="w-full pb-20 lg:pb-4 px-4">
                <div class="max-w-7xl mx-auto border-t border-[#E7E2DC] dark:border-[#292522] flex flex-col sm:flex-row items-center justify-between gap-4 py-4">
                    {{-- Izquierda: Banner horizontal del desarrollador --}}
                    <div class="w-52 sm:w-60 h-14 sm:h-16 rounded-xl overflow-hidden bg-[#0B1018] border border-[#E7E2DC] dark:border-white/10 shadow-sm flex items-center justify-center shrink-0">
                        <img src="{{ asset('images/' . rawurlencode('Para los sistemas.png')) }}"
                             alt="Carlos Rojas — Software Developer"
                             class="w-full h-full object-cover object-center scale-[1.32] block">
                    </div>

                    {{-- Centro / Derecha: Copyright 2027 + Badge de versión/licencia --}}
                    <div class="flex flex-col items-center sm:items-end gap-2">
                        @if ($canChargeUser)
                            <button type="button"
                                    @click="aboutModalOpen = true"
                                    title="Ver información de licencia y soporte técnico"
                                    class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white dark:bg-[#181614] hover:bg-stone-50 dark:hover:bg-[#211E1B] border border-[#E7E2DC] dark:border-[#292522] hover:border-amber-600/50 text-xs font-medium text-stone-700 dark:text-stone-200 shadow-xs transition cursor-pointer">
                                <span class="relative flex h-2 w-2 shrink-0">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                                </span>
                                <span class="font-mono font-bold text-stone-900 dark:text-white">FastPOS {{ config('app.fastpos.version', 'v1.0.0') }}</span>
                                <span class="text-stone-400">&bull;</span>
                                <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Edición Comercial</span>
                            </button>
                        @else
                            <span class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white dark:bg-[#181614] border border-[#E7E2DC] dark:border-[#292522] text-xs font-medium text-stone-700 dark:text-stone-200 shadow-xs select-none">
                                <span class="relative flex h-2 w-2 shrink-0">
                                    <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                                    <span class="relative inline-flex rounded-full h-2 w-2 bg-emerald-500"></span>
                                </span>
                                <span class="font-mono font-bold text-stone-900 dark:text-white">FastPOS {{ config('app.fastpos.version', 'v1.0.0') }}</span>
                                <span class="text-stone-400">&bull;</span>
                                <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Edición Comercial</span>
                            </span>
                        @endif

                        <p class="text-[11px] text-stone-500 dark:text-stone-400 text-center sm:text-right">
                            &copy; 2027 Carlos Rojas. Todos los derechos reservados.
                        </p>
                    </div>
                </div>
            </footer>

            {{-- Modal Interactivo "Acerca del Sistema" (solo para admin y cajero) --}}
            @if ($canChargeUser)
                <div x-show="aboutModalOpen"
                     x-cloak
                     x-transition.opacity.duration.150ms
                     @click.self="aboutModalOpen = false"
                     role="dialog"
                     aria-modal="true"
                     aria-label="Acerca de FastPOS"
                     class="fixed inset-0 z-50 flex items-center justify-center bg-stone-950/70 backdrop-blur-xs p-4">
                    <div x-show="aboutModalOpen"
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="bg-white dark:bg-[#181614] rounded-2xl border border-[#E7E2DC] dark:border-[#292522] shadow-2xl w-full max-w-md overflow-hidden">
                        <div class="relative px-6 pt-7 pb-5 text-center bg-gradient-to-b from-[#F7F5F2] to-white dark:from-[#121110] dark:to-[#181614] border-b border-[#E7E2DC] dark:border-[#292522]">
                            <button type="button"
                                    @click="aboutModalOpen = false"
                                    aria-label="Cerrar"
                                    class="absolute top-3.5 right-3.5 w-8 h-8 rounded-full bg-stone-100 dark:bg-stone-800 hover:bg-stone-200 dark:hover:bg-stone-700 text-stone-500 dark:text-stone-300 flex items-center justify-center text-lg leading-none transition cursor-pointer">
                                &times;
                            </button>

                            <div class="w-28 h-28 mx-auto rounded-2xl overflow-hidden bg-[#0B1018] border border-stone-200 dark:border-white/10 shadow-xl flex items-center justify-center">
                                <img src="{{ asset('images/Logo.png') }}"
                                     alt="Carlos Rojas — Software Developer"
                                     class="w-full h-full object-cover object-center scale-[1.18] block">
                            </div>

                            <div class="mt-4 flex flex-col items-center gap-1.5">
                                <div class="flex items-center justify-center gap-2 flex-wrap">
                                    <h2 class="text-xl font-extrabold text-stone-900 dark:text-white tracking-tight">FastPOS</h2>
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-500/15 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold">
                                        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                        Licencia Comercial Activa
                                    </span>
                                </div>
                                <p class="text-xs font-mono text-stone-500 dark:text-stone-400">
                                    Versión {{ ltrim((string) config('app.fastpos.version', 'v1.0.0'), 'v') }} &bull; Arquitectura High-Speed POS
                                </p>
                            </div>
                        </div>

                        <div class="p-6 space-y-3 text-xs">
                            <div class="rounded-xl bg-[#F7F5F2] dark:bg-[#121110] border border-[#E7E2DC] dark:border-[#292522] divide-y divide-[#E7E2DC]/80 dark:divide-[#292522]">
                                <div class="px-4 py-2.5 flex items-center justify-between gap-3">
                                    <span class="text-stone-500 dark:text-stone-400 font-medium">Desarrollado por</span>
                                    <span class="font-bold text-stone-900 dark:text-stone-100 text-right">{{ config('app.fastpos.developer_name', 'Carlos Rojas — Software Developer') }}</span>
                                </div>
                                <div class="px-4 py-2.5 flex items-center justify-between gap-3">
                                    <span class="text-stone-500 dark:text-stone-400 font-medium">Licenciado a</span>
                                    <span class="font-bold text-[#B45309] dark:text-amber-400 text-right">{{ $business->business_name ?: 'Uso Comercial Autorizado' }}</span>
                                </div>
                                <div class="px-4 py-2.5 flex items-center justify-between gap-3">
                                    <span class="text-stone-500 dark:text-stone-400 font-medium">Propiedad Intelectual</span>
                                    <span class="font-semibold text-stone-700 dark:text-stone-300 text-right">&copy; 2027 Carlos Rojas</span>
                                </div>
                                <div class="px-4 py-2.5 flex flex-col gap-1">
                                    <span class="text-stone-500 dark:text-stone-400 font-medium">Soporte Técnico</span>
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 font-mono text-[11px] text-stone-800 dark:text-stone-200">
                                        @if (config('app.fastpos.support_phone'))
                                            <span>📱 {{ config('app.fastpos.support_phone') }}</span>
                                        @endif
                                        @if (config('app.fastpos.support_email'))
                                            <span>✉️ {{ config('app.fastpos.support_email') }}</span>
                                        @endif
                                        @if (config('app.fastpos.support_website'))
                                            <span>🌐 {{ config('app.fastpos.support_website') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <p class="text-[11px] text-center text-stone-400 dark:text-stone-500 pt-1">
                                &copy; 2027 Carlos Rojas. Todos los derechos reservados.
                            </p>
                        </div>

                        <div class="px-6 py-3.5 bg-[#F7F5F2] dark:bg-[#121110] border-t border-[#E7E2DC] dark:border-[#292522] flex justify-end">
                            <button type="button"
                                    @click="aboutModalOpen = false"
                                    class="px-5 py-2 rounded-xl bg-[#B45309] hover:bg-[#92400E] dark:bg-[#D97706] dark:hover:bg-[#F59E0B] text-white font-semibold text-xs shadow-sm transition cursor-pointer">
                                Cerrar
                            </button>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    @endif

    {{-- Bottom Tab Bar fija estilo App Nativa en móvil (< lg), oculta en pos.terminal y en modo tablet cocina --}}
    @if (! $isPosTerminal && ! $isKitchenUser)
        @php
            $mobileTabCount = 2 + ($canAccessKitchen ? 1 : 0) + ($canChargeUser ? 1 : 0);
            $mobileGridCols = match ($mobileTabCount) {
                4 => 'grid-cols-4',
                3 => 'grid-cols-3',
                default => 'grid-cols-2',
            };
        @endphp
        <nav aria-label="Navegación principal móvil"
             class="fixed bottom-0 inset-x-0 z-40 lg:hidden backdrop-blur-md bg-white/95 dark:bg-[#0E0D0C]/95 border-t border-[#E7E2DC] dark:border-[#292522] shadow-[0_-4px_20px_rgba(0,0,0,0.08)] dark:shadow-[0_-4px_24px_rgba(0,0,0,0.45)]">
            <div class="grid {{ $mobileGridCols }} h-16 max-w-lg mx-auto px-1">
                <a href="{{ route('pos.tables') }}" wire:navigate
                   class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold transition {{ request()->routeIs('pos.tables') ? 'text-[#B45309] dark:text-amber-400' : 'text-stone-500 dark:text-stone-400' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="{{ request()->routeIs('pos.tables') ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span>Mesas</span>
                </a>

                <a href="{{ route('menu.catalog') }}" wire:navigate
                   class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold transition {{ request()->routeIs('menu.catalog') ? 'text-[#B45309] dark:text-amber-400' : 'text-stone-500 dark:text-stone-400' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="{{ request()->routeIs('menu.catalog') ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span>Carta</span>
                </a>

                @if ($canAccessKitchen)
                    <a href="{{ route('kitchen.display') }}" wire:navigate
                       class="relative flex flex-col items-center justify-center gap-1 text-[11px] font-semibold transition {{ request()->routeIs('kitchen.*') ? 'text-[#B45309] dark:text-amber-400' : 'text-stone-500 dark:text-stone-400' }}">
                        <span class="relative inline-flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="{{ request()->routeIs('kitchen.*') ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.5 3 5 5.6 5 9a5 5 0 11-10 0c0-2.1 1.1-4.1 2.2-5.4.2 1.6 1 2.6 2 3.1-.1-2.5.3-4.7.8-6.7z" />
                            </svg>
                            <span class="absolute -top-2 -right-4 scale-90">
                                <livewire:kitchen-badge />
                            </span>
                        </span>
                        <span>Cocina</span>
                    </a>
                @endif

                @if ($canChargeUser)
                    <a href="{{ route('cash.register') }}" wire:navigate
                       class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold transition {{ request()->routeIs('cash.*') ? 'text-[#B45309] dark:text-amber-400' : 'text-stone-500 dark:text-stone-400' }}">
                        <span class="relative inline-flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="{{ request()->routeIs('cash.*') ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span class="absolute -top-0.5 -right-1 w-2 h-2 rounded-full {{ $hasOpenCashShift ? 'bg-emerald-500' : 'bg-amber-400' }} ring-2 ring-white dark:ring-[#0E0D0C]"></span>
                        </span>
                        <span>Caja</span>
                    </a>
                @endif
            </div>
        </nav>
    @endif

    @if ($currentUser && ! $isKitchenUser)
        <livewire:live-notifier />
    @endif

    {{-- Tarjeta Central de Bienvenida al Iniciar Sesión --}}
    @if (session('welcome_toast'))
        @php $welcome = session('welcome_toast'); @endphp
        <div x-data="{ show: true }"
             x-init="window.UiSounds?.playLoginSuccess(); setTimeout(() => show = false, 3500)"
             x-show="show"
             @keydown.escape.window="show = false"
             @click.self="show = false"
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             role="dialog"
             aria-modal="true"
             aria-label="Bienvenida"
             class="fixed inset-0 z-[100] flex items-center justify-center p-4 bg-stone-950/55 backdrop-blur-sm">
            <div x-show="show"
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 scale-90"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-200"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95"
                 class="max-w-md w-full rounded-3xl overflow-hidden shadow-2xl bg-white dark:bg-[#181614] border border-[#E7E2DC] dark:border-[#292522]">
                {{-- Franja superior decorativa --}}
                <div class="h-2 w-full bg-gradient-to-r from-[#B45309] via-[#D97706] to-[#B45309]"></div>

                <div class="p-7 sm:p-8 text-center">
                    {{-- Emblema circular del restaurante --}}
                    <div class="w-20 h-20 mx-auto rounded-full overflow-hidden ring-2 ring-amber-600/35 shadow-lg shadow-amber-900/20 shrink-0 bg-[#181614]">
                        <img src="{{ $logoUrl }}" alt="{{ $business->business_name }}" class="w-full h-full object-cover scale-[1.06] block">
                    </div>

                    <h2 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-stone-900 dark:text-white mt-4 leading-tight">
                        ¡{{ $welcome['greeting'] ?? 'Hola' }}, {{ $welcome['user_name'] ?? '' }}!
                    </h2>

                    <div class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-semibold bg-[#B45309]/10 dark:bg-[#D97706]/15 text-[#B45309] dark:text-amber-400 border border-[#B45309]/25 dark:border-[#D97706]/30 mt-3">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#B45309] dark:bg-[#D97706]"></span>
                        <span>Sesión de {{ $welcome['role_label'] ?? 'Usuario' }}</span>
                        <span>&bull;</span>
                        <span class="font-mono">{{ $welcome['time'] ?? now()->format('h:i A') }}</span>
                    </div>

                    <p class="text-sm text-stone-500 dark:text-stone-400 mt-3 leading-relaxed">
                        Todo listo para un excelente turno en <span class="font-semibold text-stone-700 dark:text-stone-200">{{ $business->business_name ?: 'La Estiba Fast Food' }}</span>.
                    </p>

                    <button type="button"
                            @click="show = false"
                            class="mt-6 w-full py-2.5 rounded-xl bg-gradient-to-r from-[#B45309] to-[#D97706] hover:from-[#92400E] hover:to-[#B45309] text-white font-semibold tracking-wide shadow-md shadow-amber-900/15 active:scale-[0.98] transition-all duration-150 ease-out cursor-pointer">
                        Comenzar
                    </button>
                </div>

                {{-- Barra de progreso inferior (3.5s) --}}
                <div class="h-1.5 w-full bg-stone-200/70 dark:bg-[#292522] overflow-hidden">
                    <div class="h-full w-full bg-gradient-to-r from-[#B45309] via-[#D97706] to-[#B45309] animate-toast-progress-3500ms"></div>
                </div>
            </div>
        </div>
    @endif

    {{-- Toasts Flotantes de Sistema (status / success / error) --}}
    @if (session('status') || session('success') || session('error'))
        @php
            $sysIsError = (bool) session('error');
            $sysMessage = session('error') ?? session('success') ?? session('status');
        @endphp
        <div x-data="{ show: true }"
             x-init="setTimeout(() => show = false, 5000)"
             x-show="show"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-3 sm:translate-x-6 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:translate-x-0 scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 scale-100"
             x-transition:leave-end="opacity-0 sm:translate-x-6 scale-95"
             class="fixed top-20 left-1/2 -translate-x-1/2 sm:left-auto sm:translate-x-0 sm:right-4 z-[55] w-[92vw] sm:w-[420px] max-w-md overflow-hidden rounded-2xl border border-[#E7E2DC] dark:border-[#292522] border-l-4 {{ $sysIsError ? 'border-l-rose-600 dark:border-l-rose-500' : 'border-l-emerald-600 dark:border-l-emerald-500' }} shadow-2xl bg-white/95 dark:bg-[#181614]/95 backdrop-blur-md text-stone-900 dark:text-stone-100">
            <div class="p-4 sm:p-5 flex items-start gap-3.5">
                <span class="w-11 h-11 rounded-xl flex items-center justify-center text-xl shrink-0 {{ $sysIsError ? 'bg-rose-500/15 text-rose-600 dark:text-rose-400 border border-rose-500/25' : 'bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/25' }}">
                    {{ $sysIsError ? '⚠️' : '✅' }}
                </span>
                <div class="min-w-0 flex-1 space-y-1">
                    <div class="flex items-start justify-between gap-2">
                        <h3 class="text-base sm:text-lg font-bold tracking-tight text-stone-900 dark:text-white leading-snug">
                            {{ $sysIsError ? 'Atención' : 'Confirmación' }}
                        </h3>
                        <button type="button"
                                @click="show = false"
                                aria-label="Cerrar aviso"
                                class="w-8 h-8 -mt-1 -mr-1.5 rounded-xl text-stone-400 hover:text-stone-800 dark:hover:text-white hover:bg-stone-100 dark:hover:bg-white/10 active:scale-95 flex items-center justify-center text-sm font-bold shrink-0 transition cursor-pointer">
                            &#10005;
                        </button>
                    </div>
                    <p class="text-sm text-stone-700 dark:text-stone-200 leading-relaxed">{{ $sysMessage }}</p>
                    <div class="pt-1 flex items-center justify-between gap-2">
                        <span class="inline-flex items-center px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase tracking-wider {{ $sysIsError ? 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border-rose-500/25' : 'bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border-emerald-500/25' }}">
                            Sistema
                        </span>
                        <span class="text-[11px] font-mono font-semibold text-stone-500 dark:text-stone-400">{{ now()->format('h:i A') }}</span>
                    </div>
                </div>
            </div>
            <div class="h-1 w-full bg-stone-200/70 dark:bg-stone-800/80 overflow-hidden">
                <div class="h-full w-full animate-toast-progress-5s {{ $sysIsError ? 'bg-gradient-to-r from-rose-500 to-red-500' : 'bg-gradient-to-r from-emerald-500 to-teal-500' }}"></div>
            </div>
        </div>
    @endif

    @livewireScripts
</body>
</html>

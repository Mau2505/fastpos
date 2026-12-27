@php
    $business = \App\Models\BusinessSetting::current();
    $logoUrl = $business->logoUrl();
    $currentUser = auth()->user();
    $isAdminUser = $currentUser?->isAdmin() ?? false;
    $canChargeUser = $currentUser?->canCharge() ?? false;
    $hasOpenCashShift = $canChargeUser
        && \Illuminate\Support\Facades\Schema::hasTable('cash_shifts')
        && \App\Models\CashShift::query()->where('status', 'open')->exists();

    $isManagementActive = request()->routeIs('inventory.*', 'menu.manager', 'users.*', 'settings.*', 'reports.*');
    $isPosTerminal = request()->routeIs('pos.terminal');

    $activePill = 'bg-orange-500/15 text-orange-600 dark:text-orange-400 border border-orange-500/30 font-semibold shadow-xs';
    $inactivePill = 'text-stone-600 dark:text-stone-300 hover:bg-stone-100 dark:hover:bg-white/5 hover:text-stone-900 dark:hover:text-white border border-transparent font-medium';
@endphp
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ isset($title) ? $title . ' — ' . $business->business_name : $business->business_name }}</title>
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
            document.addEventListener('livewire:navigated', applyTheme);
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
                width: 80mm;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body class="bg-[#F6F4EF] dark:bg-[#0F1115] text-stone-900 dark:text-stone-100 font-sans antialiased min-h-screen transition-colors duration-200">
    <header x-data="{ mobileMenuOpen: false }"
            class="sticky top-0 z-40 backdrop-blur-md bg-white/85 dark:bg-[#0F1115]/85 border-b border-stone-200/80 dark:border-stone-800/80 transition-colors">
        <div class="max-w-[1600px] mx-auto h-16 px-4 flex items-center justify-between gap-3">
            {{-- Marca / Logo --}}
            <a href="{{ route('pos.tables') }}" wire:navigate class="flex items-center gap-2.5 group shrink-0">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $business->business_name }}"
                         class="w-9 h-9 rounded-xl object-cover ring-1 ring-stone-200 dark:ring-white/10 shadow-sm">
                @else
                    <div class="w-9 h-9 rounded-xl bg-gradient-to-br from-orange-500 to-amber-600 text-white font-extrabold flex items-center justify-center text-sm shadow-md shadow-orange-600/20 group-hover:from-orange-400 group-hover:to-amber-500 transition">
                        {{ mb_strtoupper(mb_substr($business->business_name, 0, 2)) }}
                    </div>
                @endif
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

                <a href="{{ route('kitchen.display') }}" wire:navigate
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full text-sm whitespace-nowrap transition {{ request()->routeIs('kitchen.*') ? $activePill : $inactivePill }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 3c2.5 3 5 5.6 5 9a5 5 0 11-10 0c0-2.1 1.1-4.1 2.2-5.4.2 1.6 1 2.6 2 3.1-.1-2.5.3-4.7.8-6.7z" />
                    </svg>
                    <span>Cocina</span>
                    <livewire:kitchen-badge />
                </a>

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
                             class="absolute left-0 top-full mt-2 w-56 rounded-2xl bg-white dark:bg-[#181B20] border border-stone-200 dark:border-stone-800 shadow-2xl p-2 space-y-1 z-50">
                            <a href="{{ route('inventory.dashboard') }}" wire:navigate @click="open = false"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('inventory.*') ? 'bg-orange-500/15 text-orange-600 dark:text-orange-400 font-semibold' : 'text-stone-700 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-white/5 font-medium' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                                </svg>
                                <span>Inventario</span>
                            </a>

                            <a href="{{ route('reports.index') }}" wire:navigate @click="open = false"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('reports.*') ? 'bg-orange-500/15 text-orange-600 dark:text-orange-400 font-semibold' : 'text-stone-700 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-white/5 font-medium' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-6m3 6V7m3 10v-4m4 8H5a2 2 0 01-2-2V5a2 2 0 012-2h14a2 2 0 012 2v14a2 2 0 01-2 2z" />
                                </svg>
                                <span>Reportes</span>
                            </a>

                            <a href="{{ route('menu.manager') }}" wire:navigate @click="open = false"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('menu.manager') ? 'bg-orange-500/15 text-orange-600 dark:text-orange-400 font-semibold' : 'text-stone-700 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-white/5 font-medium' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                <span>Menú y Recetas</span>
                            </a>

                            <a href="{{ route('users.manager') }}" wire:navigate @click="open = false"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('users.*') ? 'bg-orange-500/15 text-orange-600 dark:text-orange-400 font-semibold' : 'text-stone-700 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-white/5 font-medium' }}">
                                <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                </svg>
                                <span>Equipo / Usuarios</span>
                            </a>

                            <div class="my-1 border-t border-stone-100 dark:border-stone-800"></div>

                            <a href="{{ route('settings.manager') }}" wire:navigate @click="open = false"
                               class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm transition {{ request()->routeIs('settings.*') ? 'bg-orange-500/15 text-orange-600 dark:text-orange-400 font-semibold' : 'text-stone-700 dark:text-stone-200 hover:bg-stone-100 dark:hover:bg-white/5 font-medium' }}">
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
                            : 'bg-stone-100/90 dark:bg-[#181B20] text-stone-400 border-stone-200 dark:border-stone-800 hover:bg-stone-200 dark:hover:bg-stone-800'"
                        class="w-9 h-9 rounded-full border flex items-center justify-center text-sm transition cursor-pointer shrink-0">
                    <span x-show="soundOn">🔊</span>
                    <span x-show="!soundOn" x-cloak>🔇</span>
                </button>

                {{-- Toggle Modo Claro / Oscuro --}}
                <button type="button" onclick="window.toggleFastPosTheme()"
                        title="Cambiar modo claro / oscuro"
                        class="w-9 h-9 rounded-full bg-stone-100/90 dark:bg-[#181B20] hover:bg-stone-200 dark:hover:bg-stone-800 border border-stone-200 dark:border-stone-800 flex items-center justify-center text-sm transition cursor-pointer shrink-0">
                    <span class="dark:hidden">&#127769;</span>
                    <span class="hidden dark:inline">&#9728;&#65039;</span>
                </button>

                @if ($currentUser)
                    <div class="hidden sm:flex items-center gap-2 pl-2 border-l border-stone-200 dark:border-stone-800 shrink-0">
                        <div class="flex items-center gap-2 pr-1">
                            <span class="w-8 h-8 rounded-full bg-gradient-to-br from-stone-800 to-stone-950 dark:from-orange-500/20 dark:to-amber-600/20 dark:border dark:border-orange-500/40 text-white dark:text-orange-300 font-bold text-xs flex items-center justify-center shrink-0">
                                {{ mb_strtoupper(mb_substr($currentUser->name, 0, 1)) }}
                            </span>
                            <div class="hidden xl:block leading-tight">
                                <div class="text-xs font-bold text-stone-900 dark:text-stone-100 whitespace-nowrap max-w-[130px] truncate">{{ $currentUser->name }}</div>
                                <div class="text-[10px] font-semibold text-orange-600 dark:text-orange-400 whitespace-nowrap">{{ $currentUser->roleLabel() }}</div>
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
                            class="lg:hidden w-9 h-9 rounded-full bg-stone-100 dark:bg-[#181B20] border border-stone-200 dark:border-stone-800 text-stone-700 dark:text-stone-200 flex items-center justify-center transition cursor-pointer shrink-0">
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
                 class="lg:hidden border-t border-stone-200/80 dark:border-stone-800/80 bg-white/95 dark:bg-[#0F1115]/95 backdrop-blur-md px-4 py-4 space-y-4 shadow-xl">

                <div class="space-y-2">
                    <div class="text-[10px] font-bold uppercase tracking-widest text-stone-400 px-1">Gestión</div>
                    <div class="grid grid-cols-2 gap-2">
                        <a href="{{ route('inventory.dashboard') }}" wire:navigate @click="mobileMenuOpen = false"
                           class="flex items-center justify-center gap-2 px-3 py-3 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('inventory.*') ? $activePill : 'bg-stone-100 dark:bg-[#181B20] text-stone-700 dark:text-stone-200 border border-stone-200/60 dark:border-stone-800' }}">
                            Inventario
                        </a>
                        <a href="{{ route('reports.index') }}" wire:navigate @click="mobileMenuOpen = false"
                           class="flex items-center justify-center gap-2 px-3 py-3 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('reports.*') ? $activePill : 'bg-stone-100 dark:bg-[#181B20] text-stone-700 dark:text-stone-200 border border-stone-200/60 dark:border-stone-800' }}">
                            Reportes
                        </a>
                        <a href="{{ route('menu.manager') }}" wire:navigate @click="mobileMenuOpen = false"
                           class="flex items-center justify-center gap-2 px-3 py-3 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('menu.manager') ? $activePill : 'bg-stone-100 dark:bg-[#181B20] text-stone-700 dark:text-stone-200 border border-stone-200/60 dark:border-stone-800' }}">
                            Menú y Recetas
                        </a>
                        <a href="{{ route('users.manager') }}" wire:navigate @click="mobileMenuOpen = false"
                           class="flex items-center justify-center gap-2 px-3 py-3 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('users.*') ? $activePill : 'bg-stone-100 dark:bg-[#181B20] text-stone-700 dark:text-stone-200 border border-stone-200/60 dark:border-stone-800' }}">
                            Equipo
                        </a>
                        <a href="{{ route('settings.manager') }}" wire:navigate @click="mobileMenuOpen = false"
                           class="flex items-center justify-center gap-2 px-3 py-3 rounded-xl text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('settings.*') ? $activePill : 'bg-stone-100 dark:bg-[#181B20] text-stone-700 dark:text-stone-200 border border-stone-200/60 dark:border-stone-800' }}">
                            Configuración
                        </a>
                    </div>
                </div>

                @if ($currentUser)
                    <div class="pt-3 border-t border-stone-200/70 dark:border-stone-800/80 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <span class="w-9 h-9 rounded-full bg-orange-600 text-white font-bold text-xs flex items-center justify-center shrink-0">
                                {{ mb_strtoupper(mb_substr($currentUser->name, 0, 1)) }}
                            </span>
                            <div class="leading-tight min-w-0">
                                <div class="text-sm font-bold text-stone-900 dark:text-white truncate">{{ $currentUser->name }}</div>
                                <div class="text-[11px] font-semibold text-orange-600 dark:text-orange-400">{{ $currentUser->roleLabel() }}</div>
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

    <main class="pt-4 sm:pt-6 {{ $isPosTerminal ? 'pb-10' : 'pb-24 lg:pb-10' }} px-3.5 sm:px-6 max-w-7xl mx-auto">
        {{ $slot }}
    </main>

    {{-- Bottom Tab Bar fija estilo App Nativa en móvil (< lg), oculta en pos.terminal --}}
    @if (! $isPosTerminal)
        <nav aria-label="Navegación principal móvil"
             class="fixed bottom-0 inset-x-0 z-40 lg:hidden backdrop-blur-md bg-white/90 dark:bg-[#0F1115]/95 border-t border-stone-200 dark:border-stone-800 shadow-[0_-4px_20px_rgba(0,0,0,0.08)] dark:shadow-[0_-4px_24px_rgba(0,0,0,0.45)]">
            <div class="grid {{ $canChargeUser ? 'grid-cols-4' : 'grid-cols-3' }} h-16 max-w-lg mx-auto px-1">
                <a href="{{ route('pos.tables') }}" wire:navigate
                   class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold transition {{ request()->routeIs('pos.tables') ? 'text-orange-600 dark:text-orange-400' : 'text-stone-500 dark:text-stone-400' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="{{ request()->routeIs('pos.tables') ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span>Mesas</span>
                </a>

                <a href="{{ route('menu.catalog') }}" wire:navigate
                   class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold transition {{ request()->routeIs('menu.catalog') ? 'text-orange-600 dark:text-orange-400' : 'text-stone-500 dark:text-stone-400' }}">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="{{ request()->routeIs('menu.catalog') ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
                    <span>Carta</span>
                </a>

                <a href="{{ route('kitchen.display') }}" wire:navigate
                   class="relative flex flex-col items-center justify-center gap-1 text-[11px] font-semibold transition {{ request()->routeIs('kitchen.*') ? 'text-orange-600 dark:text-orange-400' : 'text-stone-500 dark:text-stone-400' }}">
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

                @if ($canChargeUser)
                    <a href="{{ route('cash.register') }}" wire:navigate
                       class="flex flex-col items-center justify-center gap-1 text-[11px] font-semibold transition {{ request()->routeIs('cash.*') ? 'text-orange-600 dark:text-orange-400' : 'text-stone-500 dark:text-stone-400' }}">
                        <span class="relative inline-flex items-center justify-center">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="{{ request()->routeIs('cash.*') ? '2.2' : '1.8' }}" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span class="absolute -top-0.5 -right-1 w-2 h-2 rounded-full {{ $hasOpenCashShift ? 'bg-emerald-500' : 'bg-amber-400' }} ring-2 ring-white dark:ring-[#0F1115]"></span>
                        </span>
                        <span>Caja</span>
                    </a>
                @endif
            </div>
        </nav>
    @endif

    @if ($currentUser)
        <livewire:live-notifier />
    @endif

    @livewireScripts
</body>
</html>

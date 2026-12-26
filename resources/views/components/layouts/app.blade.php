@php
    $business = \App\Models\BusinessSetting::current();
    $logoUrl = $business->logoUrl();
    $currentUser = auth()->user();
    $isAdminUser = $currentUser?->isAdmin() ?? false;
    $canChargeUser = $currentUser?->canCharge() ?? false;
    $hasOpenCashShift = $canChargeUser
        && \Illuminate\Support\Facades\Schema::hasTable('cash_shifts')
        && \App\Models\CashShift::query()->where('status', 'open')->exists();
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
    <header class="fixed top-0 inset-x-0 z-40 h-16 bg-[#121417] text-stone-200 border-b border-white/10 shadow-lg">
        <div class="max-w-7xl mx-auto h-full px-3 sm:px-6 flex items-center justify-between gap-2 sm:gap-3">
            <a href="{{ route('pos.tables') }}" wire:navigate class="flex items-center gap-2.5 sm:gap-3 group shrink-0">
                @if ($logoUrl)
                    <img src="{{ $logoUrl }}" alt="{{ $business->business_name }}"
                         class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl object-cover ring-1 ring-white/15 bg-white/5 shadow-sm">
                @else
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-br from-orange-500 to-orange-600 text-white font-extrabold flex items-center justify-center text-sm sm:text-base shadow-sm group-hover:from-orange-400 group-hover:to-orange-600 transition">
                        {{ mb_strtoupper(mb_substr($business->business_name, 0, 2)) }}
                    </div>
                @endif
                <div class="leading-tight hidden md:block">
                    <div class="font-bold text-sm text-white tracking-tight">{{ $business->business_name }}</div>
                    <div class="text-[11px] font-mono text-stone-400">POS · {{ $business->currency_code }}</div>
                </div>
            </a>

            <nav class="flex items-center gap-1 sm:gap-1.5 overflow-x-auto">
                <a href="{{ route('pos.tables') }}" wire:navigate
                   class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('pos.*') ? 'bg-orange-600 text-white shadow-sm' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                    <span>Mesas / POS</span>
                </a>

                <a href="{{ route('menu.catalog') }}" wire:navigate
                   class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('menu.catalog') ? 'bg-orange-600 text-white shadow-sm' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                    <span>Carta</span>
                </a>

                @if ($canChargeUser)
                    <a href="{{ route('cash.register') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('cash.*') ? 'bg-orange-600 text-white shadow-sm' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                        <span class="w-2 h-2 rounded-full shrink-0 {{ $hasOpenCashShift ? 'bg-emerald-400' : 'bg-amber-400' }}"
                              title="{{ $hasOpenCashShift ? 'Turno abierto' : 'Caja cerrada' }}"></span>
                        <span>Caja</span>
                    </a>
                @endif

                @if ($isAdminUser)
                    <a href="{{ route('inventory.dashboard') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('inventory.*') ? 'bg-orange-600 text-white shadow-sm' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                        <span class="hidden sm:inline">Inventario</span>
                        <livewire:alert-badge />
                    </a>

                    <a href="{{ route('menu.manager') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('menu.manager') ? 'bg-orange-600 text-white shadow-sm' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                        <span class="hidden xl:inline">Menú y Recetas</span>
                        <span class="xl:hidden">Menú</span>
                    </a>

                    <a href="{{ route('users.manager') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('users.*') ? 'bg-orange-600 text-white shadow-sm' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Equipo</span>
                    </a>

                    <a href="{{ route('settings.manager') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('settings.*') ? 'bg-orange-600 text-white shadow-sm' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                        <span>Ajustes</span>
                    </a>
                @endif

                {{-- Toggle Modo Claro / Oscuro --}}
                <button type="button" onclick="window.toggleFastPosTheme()"
                        title="Cambiar modo claro / oscuro"
                        class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/15 border border-white/10 flex items-center justify-center text-sm transition cursor-pointer shrink-0">
                    <span class="dark:hidden">&#127769;</span>
                    <span class="hidden dark:inline">&#9728;&#65039;</span>
                </button>

                @if ($currentUser)
                    <div class="pl-2 ml-0.5 border-l border-white/10 flex items-center gap-2 shrink-0">
                        <div class="hidden sm:flex items-center gap-1.5">
                            <span class="text-xs font-bold text-white">{{ $currentUser->name }}</span>
                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-white/10 text-orange-300">
                                {{ $currentUser->roleLabel() }}
                            </span>
                        </div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit"
                                    title="Bloquear sesión y cambiar usuario"
                                    class="px-2.5 py-1.5 rounded-full bg-rose-600/20 hover:bg-rose-600 text-rose-300 hover:text-white border border-rose-500/30 text-xs font-semibold transition cursor-pointer whitespace-nowrap">
                                Bloquear / Salir
                            </button>
                        </form>
                    </div>
                @endif
            </nav>
        </div>
    </header>

    <main class="pt-20 pb-12 px-4 sm:px-6 max-w-7xl mx-auto">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>

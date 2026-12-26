@php
    $business = \App\Models\BusinessSetting::current();
    $logoUrl = $business->logoUrl();
    $isAdminUser = auth()->user()?->isAdmin() ?? false;
    $canChargeUser = auth()->user()?->canCharge() ?? false;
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
                <div class="leading-tight hidden sm:block">
                    <div class="font-bold text-sm sm:text-base text-white tracking-tight">{{ $business->business_name }}</div>
                    <div class="text-[11px] font-mono text-stone-400">POS · {{ $business->currency_code }}</div>
                </div>
            </a>

            <nav class="flex items-center gap-1 sm:gap-1.5 overflow-x-auto">
                <a href="{{ route('pos.tables') }}" wire:navigate
                   class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('pos.*') ? 'bg-orange-600 text-white shadow-sm' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                    </svg>
                    <span>Mesas / POS</span>
                </a>

                <a href="{{ route('menu.catalog') }}" wire:navigate
                   class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('menu.catalog') ? 'bg-orange-600 text-white shadow-sm' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                    </svg>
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
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4" />
                        </svg>
                        <span class="hidden sm:inline">Inventario</span>
                        <livewire:alert-badge />
                    </a>

                    <a href="{{ route('menu.manager') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('menu.manager') ? 'bg-orange-600 text-white shadow-sm' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        <span class="hidden lg:inline">Menú y Recetas</span>
                        <span class="lg:hidden">Menú</span>
                    </a>

                    <a href="{{ route('settings.manager') }}" wire:navigate
                       class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-2 rounded-full text-xs sm:text-sm font-semibold whitespace-nowrap transition {{ request()->routeIs('settings.*') ? 'bg-orange-600 text-white shadow-sm' : 'text-stone-300 hover:bg-white/10 hover:text-white' }}">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span class="hidden lg:inline">Ajustes</span>
                    </a>
                @endif

                {{-- Toggle Modo Claro / Oscuro --}}
                <button type="button" onclick="window.toggleFastPosTheme()"
                        title="Cambiar modo claro / oscuro"
                        class="w-9 h-9 rounded-full bg-white/10 hover:bg-white/15 border border-white/10 flex items-center justify-center text-sm transition cursor-pointer shrink-0">
                    <span class="dark:hidden">&#127769;</span>
                    <span class="hidden dark:inline">&#9728;&#65039;</span>
                </button>

                <div class="pl-1 ml-0.5 border-l border-white/10 shrink-0">
                    <livewire:user-switcher />
                </div>
            </nav>
        </div>
    </header>

    <main class="pt-20 pb-12 px-4 sm:px-6 max-w-7xl mx-auto">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>

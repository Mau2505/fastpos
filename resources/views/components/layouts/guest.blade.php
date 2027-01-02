@php
    $business = \App\Models\BusinessSetting::current();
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
</head>
<body class="bg-[#F7F5F2] dark:bg-[#0E0D0C] text-stone-900 dark:text-stone-100 font-sans antialiased min-h-screen flex flex-col justify-center items-center p-4 sm:p-6 transition-colors duration-200">
    <div class="fixed top-4 right-4 z-40">
        <button type="button" onclick="window.toggleFastPosTheme()"
                title="Cambiar modo claro / oscuro"
                class="w-10 h-10 rounded-full bg-white dark:bg-[#181614] border border-[#E7E2DC] dark:border-[#292522] shadow-sm hover:shadow-md flex items-center justify-center text-base transition cursor-pointer">
            <span class="dark:hidden">&#127769;</span>
            <span class="hidden dark:inline">&#9728;&#65039;</span>
        </button>
    </div>

    <main class="w-full max-w-2xl">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>

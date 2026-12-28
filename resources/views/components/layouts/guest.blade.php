@php
    $brand = $appBrand ?? [
        'app_name' => (string) config('app.name', 'SIM FTTH'),
        'app_subtitle' => 'NOC Command Center',
        'company_name' => 'ISP FTTH Operations',
        'logo_url' => null,
        'logo_mime' => 'image/png',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#061024">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
        <meta name="apple-mobile-web-app-title" content="{{ $brand['app_name'] }}">
        @php
            $pwaIconQuery = $brand['logo_url'] ? parse_url($brand['logo_url'], PHP_URL_QUERY) : null;
            $appleTouchIconUrl = route('pwa.icon', ['size' => 192]).($pwaIconQuery ? '?'.$pwaIconQuery : '');
        @endphp
        <link rel="manifest" href="{{ route('pwa.manifest') }}">
        <link rel="apple-touch-icon" href="{{ $appleTouchIconUrl }}">
        <title>{{ isset($title) ? $title.' | ' : '' }}{{ $brand['app_name'] }}</title>
        @if ($brand['logo_url'])
            <link rel="icon" type="{{ $brand['logo_mime'] }}" href="{{ $brand['logo_url'] }}">
        @else
            <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('icons/icon-192.png') }}">
        @endif
        <script>
            (function () {
                const stored = localStorage.getItem('simftth-theme');
                const preferDark = stored ? stored === 'dark' : true;
                document.documentElement.classList.toggle('dark', preferDark);
            })();
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body
        x-data="{
            dark: document.documentElement.classList.contains('dark'),
            toggleTheme() {
                this.dark = !this.dark;
                document.documentElement.classList.toggle('dark', this.dark);
                localStorage.setItem('simftth-theme', this.dark ? 'dark' : 'light');
                window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: this.dark ? 'dark' : 'light' } }));
            }
        }"
        class="noc-grid-canvas min-h-screen bg-slate-50 font-sans text-slate-900 antialiased transition-colors dark:bg-[#061024] dark:text-slate-100"
    >
        <div class="fixed top-4 right-4 z-40">
            <button
                type="button"
                @click="toggleTheme()"
                class="inline-flex min-h-9 items-center gap-2 rounded-xl border border-slate-200 bg-white/90 px-3 text-xs font-semibold text-slate-700 shadow-sm backdrop-blur transition hover:border-sky-400 dark:border-slate-700/80 dark:bg-slate-900/90 dark:text-slate-200 dark:hover:border-cyan-400"
                :aria-label="dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
            >
                <span class="h-2 w-2 rounded-full" :class="dark ? 'bg-gradient-to-r from-orange-400 to-yellow-300' : 'bg-gradient-to-r from-blue-600 to-cyan-400'"></span>
                <span x-text="dark ? 'Mode Terang' : 'Mode Gelap'"></span>
            </button>
        </div>

        <main class="flex min-h-screen items-center justify-center px-4 py-12 sm:px-6">
            {{ $slot }}
        </main>
        @livewireScripts
    </body>
</html>

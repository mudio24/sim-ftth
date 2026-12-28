@php
    $user = auth()->user();
    $roleName = $user instanceof \App\Models\User
        ? $user->displayRole()
        : ($user?->getRoleNames()->first() ?? 'Pengguna');
    $initials = collect(explode(' ', trim((string) ($user?->name ?? 'U'))))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'U';
    $currentTitle = $pageTitle ?? $title ?? 'Dashboard';
    $resolvedTabTitle = $tabTitle ?? $currentTitle;
    $routeName = request()->route()?->getName();
    $isSingleTabRoute = $routeName !== null && (
        $routeName === 'dashboard'
        || $routeName === 'profile'
        || $routeName === 'settings.index'
        || str_ends_with($routeName, '.index')
        || str_ends_with($routeName, '.map')
        || str_ends_with($routeName, '.create')
    );
    $defaultTabKey = $routeName === 'dashboard'
        ? 'dashboard'
        : ($isSingleTabRoute ? $routeName : (trim(request()->path(), '/') ?: 'dashboard'));
    $tabKey = $tabKey ?? $defaultTabKey;
    $resolvedTabType = $tabType ?? match (true) {
        $tabKey === 'dashboard' => 'dashboard',
        $routeName === 'odps.map' => 'map',
        $routeName === 'profile' || $routeName === 'settings.index' => 'settings',
        $routeName !== null && str_ends_with($routeName, '.index') => 'list',
        $routeName !== null && str_ends_with($routeName, '.create') => 'create',
        $routeName !== null && (
            str_ends_with($routeName, '.edit')
            || str_ends_with($routeName, '.connection')
            || str_ends_with($routeName, '.reset-password')
            || str_ends_with($routeName, '.ports')
        ) => 'edit',
        default => 'detail',
    };
    $tabPinned = $tabKey === 'dashboard';
    $headerBreadcrumbs = $breadcrumbs ?? [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ...($currentTitle !== 'Dashboard' ? [['label' => $currentTitle]] : []),
    ];
    $alerts = $nocAlerts ?? [
        'total' => 0,
        'full_odps' => 0,
        'near_full_odps' => 0,
        'damaged_ports' => 0,
        'pending_customers' => 0,
        'critical_rx' => 0,
        'near_full_threshold' => 70,
        'rx_critical_threshold' => -27,
    ];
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
            window.__simftthApplyTheme = function () {
                const stored = localStorage.getItem('simftth-theme');
                const preferDark = stored ? stored === 'dark' : true;
                document.documentElement.classList.toggle('dark', preferDark);
                return preferDark;
            };
            window.__simftthApplyTheme();
            if (!window.__simftthThemeListenersAttached) {
                window.__simftthThemeListenersAttached = true;
                document.addEventListener('livewire:navigating', window.__simftthApplyTheme);
                document.addEventListener('livewire:navigated', () => {
                    const isDark = window.__simftthApplyTheme();
                    window.dispatchEvent(new CustomEvent('theme-synced', { detail: { theme: isDark ? 'dark' : 'light' } }));
                });
                window.addEventListener('storage', (event) => {
                    if (event.key === 'simftth-theme') {
                        const isDark = window.__simftthApplyTheme();
                        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: isDark ? 'dark' : 'light' } }));
                    }
                });
            }
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="noc-grid-canvas min-h-screen overflow-x-clip bg-slate-50 font-sans text-slate-900 antialiased transition-colors dark:bg-[#061024] dark:text-slate-100">
        <div
            x-data="{
                mobileMenuOpen: false,
                sidebarOpen: localStorage.getItem('simftth-sidebar-open') !== 'false',
                dark: document.documentElement.classList.contains('dark'),
                clock: '',
                init() {
                    this.syncTheme();
                    if (window.__simftthClockTimer) {
                        clearInterval(window.__simftthClockTimer);
                    }
                    this.tick();
                    window.__simftthClockTimer = setInterval(() => this.tick(), 1000);
                },
                syncTheme() {
                    this.dark = typeof window.__simftthApplyTheme === 'function'
                        ? window.__simftthApplyTheme()
                        : document.documentElement.classList.contains('dark');
                },
                toggleSidebar() {
                    this.sidebarOpen = !this.sidebarOpen;
                    localStorage.setItem('simftth-sidebar-open', this.sidebarOpen ? 'true' : 'false');
                },
                tick() {
                    try {
                        this.clock = new Intl.DateTimeFormat('id-ID', {
                            hour: '2-digit',
                            minute: '2-digit',
                            second: '2-digit',
                            hour12: false,
                            timeZone: 'Asia/Jakarta'
                        }).format(new Date()) + ' WIB';
                    } catch {
                        this.clock = new Date().toLocaleTimeString('id-ID');
                    }
                },
                toggleTheme() {
                    this.dark = !this.dark;
                    document.documentElement.classList.toggle('dark', this.dark);
                    localStorage.setItem('simftth-theme', this.dark ? 'dark' : 'light');
                    window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme: this.dark ? 'dark' : 'light' } }));
                },
                clearWorkspaceTabs(userId) {
                    try {
                        localStorage.removeItem(`simftth-tabs-${userId}`);
                        localStorage.removeItem(`simftth-tabs-${userId}:closed`);
                    } catch {}
                }
            }"
            @keydown.escape.window="mobileMenuOpen = false"
            @theme-synced.window="dark = ($event.detail?.theme === 'dark')"
            @theme-changed.window="dark = ($event.detail?.theme === 'dark')"
            class="min-h-screen overflow-x-clip"
        >
            {{-- Mobile Backdrop --}}
            <div
                x-cloak
                x-show="mobileMenuOpen"
                x-transition.opacity
                class="fixed inset-0 z-40 bg-slate-950/65 backdrop-blur-xs lg:hidden"
                @click="mobileMenuOpen = false"
                aria-hidden="true"
            ></div>

            {{-- Sidebar --}}
            <aside
                class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-slate-200 bg-white/95 backdrop-blur transition-[transform,colors] duration-200 ease-out dark:border-slate-800/90 dark:bg-slate-950/95"
                :class="{
                    'translate-x-0': mobileMenuOpen,
                    '-translate-x-full': !mobileMenuOpen,
                    'lg:translate-x-0': sidebarOpen,
                    'lg:-translate-x-full': !sidebarOpen
                }"
                aria-label="Navigasi utama"
            >
                {{-- Brand Logo --}}
                <div class="relative flex h-16 shrink-0 items-center gap-3 border-b border-slate-200/80 px-5 dark:border-slate-800/90">
                    <div class="noc-stripe-mixed pointer-events-none absolute inset-x-0 top-0 h-0.5"></div>
                    <a href="{{ route('dashboard') }}" wire:navigate class="flex min-w-0 items-center gap-3">
                        @if ($brand['logo_url'])
                            <div class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-white p-1 dark:border-slate-700 dark:bg-slate-900">
                                <img src="{{ $brand['logo_url'] }}" alt="{{ $brand['app_name'] }}" class="h-full w-full object-contain">
                            </div>
                        @else
                            <div class="noc-box-blue flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7" />
                                    <circle cx="5" cy="12" r="2" fill="currentColor" />
                                </svg>
                            </div>
                        @endif
                        <div class="min-w-0">
                            <p class="truncate text-sm font-extrabold tracking-wide text-slate-900 dark:text-white">{{ $brand['app_name'] }}</p>
                            <p class="truncate text-[11px] font-medium text-sky-700 dark:text-cyan-400">{{ $brand['app_subtitle'] }}</p>
                        </div>
                    </a>
                    <button
                        type="button"
                        class="ml-auto inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-700 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white lg:hidden"
                        @click="mobileMenuOpen = false"
                        aria-label="Tutup navigasi"
                    >
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Categorized Navigation --}}
                <nav class="flex-1 space-y-6 overflow-y-auto px-4 py-5" aria-label="Menu aplikasi">
                    {{-- Menu Utama --}}
                    <div>
                        <p class="px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Menu Utama</p>
                        <ul class="mt-2.5 space-y-1">
                            @can('view-dashboard')
                                <li>
                                    <a
                                        href="{{ route('dashboard') }}"
                                        wire:navigate
                                        @click="mobileMenuOpen = false"
                                        @class([
                                            'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                            'noc-box-blue font-semibold' => request()->routeIs('dashboard'),
                                            'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white' => ! request()->routeIs('dashboard'),
                                        ])
                                    >
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm10 8h8V11h-8v10zM3 21h8v-6H3v6zm10-18v6h8V3h-8z" />
                                        </svg>
                                        <span>Dashboard</span>
                                    </a>
                                </li>
                            @endcan
                            @can('customers.view')
                                <li>
                                    <a
                                        href="{{ route('customers.index') }}"
                                        wire:navigate
                                        @click="mobileMenuOpen = false"
                                        class="flex min-h-10 items-center justify-between rounded-xl px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white"
                                    >
                                        <span class="flex items-center gap-3">
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <circle cx="11" cy="11" r="7" />
                                                <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                                            </svg>
                                            <span>Pencarian</span>
                                        </span>
                                        <span class="rounded-md bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold text-slate-500 dark:bg-slate-800 dark:text-cyan-400">Live</span>
                                    </a>
                                </li>
                            @endcan
                        </ul>
                    </div>

                    {{-- Manajemen Jaringan --}}
                    @canany(['areas.view', 'pops.view', 'olts.view', 'pons.view', 'odcs.view', 'odps.view'])
                        <div>
                            <p class="px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Manajemen Jaringan</p>
                            <ul class="mt-2.5 space-y-1">
                                @can('areas.view')
                                    <li>
                                        <a
                                            href="{{ route('areas.index') }}"
                                            wire:navigate
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'noc-box-blue font-semibold' => request()->routeIs('areas.*'),
                                                'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white' => ! request()->routeIs('areas.*'),
                                            ])
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('areas.*') ? 'bg-yellow-300' : 'bg-sky-500/70' }}"></span>
                                            <span>Wilayah</span>
                                        </a>
                                    </li>
                                @endcan
                                @can('pops.view')
                                    <li>
                                        <a
                                            href="{{ route('pops.index') }}"
                                            wire:navigate
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'noc-box-blue font-semibold' => request()->routeIs('pops.*'),
                                                'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white' => ! request()->routeIs('pops.*'),
                                            ])
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('pops.*') ? 'bg-yellow-300' : 'bg-blue-500/70' }}"></span>
                                            <span>POP</span>
                                        </a>
                                    </li>
                                @endcan
                                @can('olts.view')
                                    <li>
                                        <a
                                            href="{{ route('olts.index') }}"
                                            wire:navigate
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'noc-box-blue font-semibold' => request()->routeIs('olts.*'),
                                                'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white' => ! request()->routeIs('olts.*'),
                                            ])
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('olts.*') ? 'bg-yellow-300' : 'bg-sky-500/70' }}"></span>
                                            <span>OLT</span>
                                        </a>
                                    </li>
                                @endcan
                                @can('pons.view')
                                    <li>
                                        <a
                                            href="{{ route('pons.index') }}"
                                            wire:navigate
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'noc-box-blue font-semibold' => request()->routeIs('pons.*'),
                                                'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white' => ! request()->routeIs('pons.*'),
                                            ])
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('pons.*') ? 'bg-yellow-300' : 'bg-cyan-500/70' }}"></span>
                                            <span>PON</span>
                                        </a>
                                    </li>
                                @endcan
                                @can('odcs.view')
                                    <li>
                                        <a
                                            href="{{ route('odcs.index') }}"
                                            wire:navigate
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'noc-box-blue font-semibold' => request()->routeIs('odcs.*'),
                                                'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white' => ! request()->routeIs('odcs.*'),
                                            ])
                                        >
                                            <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('odcs.*') ? 'bg-yellow-300' : 'bg-orange-500/80' }}"></span>
                                            <span>ODC</span>
                                        </a>
                                    </li>
                                @endcan
                                @can('odps.view')
                                    <li>
                                        <a
                                            href="{{ route('odps.index') }}"
                                            wire:navigate
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center justify-between rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'noc-box-blue font-semibold' => request()->routeIs('odps.index', 'odps.create', 'odps.show', 'odps.edit', 'odps.ports'),
                                                'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white' => ! request()->routeIs('odps.index', 'odps.create', 'odps.show', 'odps.edit', 'odps.ports'),
                                            ])
                                        >
                                            <span class="flex items-center gap-3">
                                                <span class="h-1.5 w-1.5 rounded-full {{ request()->routeIs('odps.index', 'odps.create', 'odps.show', 'odps.edit', 'odps.ports') ? 'bg-yellow-300' : 'bg-amber-500/80' }}"></span>
                                                <span>ODP</span>
                                            </span>
                                            @if ($alerts['full_odps'] > 0)
                                                <span class="noc-box-amber rounded-full px-2 py-0.5 font-mono text-[10px] font-bold tabular-nums">{{ $alerts['full_odps'] }}</span>
                                            @endif
                                        </a>
                                    </li>
                                    <li class="flex min-h-9 items-center justify-between rounded-xl px-3 py-2 text-sm text-slate-400 dark:text-slate-500" aria-disabled="true">
                                        <span>Port ODP</span>
                                        <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">Via ODP</span>
                                    </li>
                                @endcan
                            </ul>
                        </div>
                    @endcanany

                    {{-- Pelanggan & Koneksi --}}
                    @canany(['customers.view', 'view-connection-history'])
                        <div>
                            <p class="px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Pelanggan</p>
                            <ul class="mt-2.5 space-y-1">
                                @can('customers.view')
                                    <li>
                                        <a
                                            href="{{ route('customers.index') }}"
                                            wire:navigate
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'noc-box-blue font-semibold' => request()->routeIs('customers.*'),
                                                'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white' => ! request()->routeIs('customers.*'),
                                            ])
                                        >
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 0 0-3-3.87M9 20H4v-2a4 4 0 0 1 3-3.87m6-1.13a4 4 0 1 0-4-4 4 4 0 0 0 4 4zm6-3a3 3 0 1 0-3-3" />
                                            </svg>
                                            <span>Data pelanggan</span>
                                        </a>
                                    </li>
                                @endcan
                                @can('view-connection-history')
                                    <li>
                                        <a
                                            href="{{ route('connection-histories.index') }}"
                                            wire:navigate
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'noc-box-blue font-semibold' => request()->routeIs('connection-histories.*'),
                                                'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white' => ! request()->routeIs('connection-histories.*'),
                                            ])
                                        >
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M7 16V4m0 0L3 8m4-4 4 4m6 0v12m0 0 4-4m-4 4-4-4" />
                                            </svg>
                                            <span>Riwayat koneksi</span>
                                        </a>
                                    </li>
                                @endcan
                            </ul>
                        </div>
                    @endcanany

                    {{-- Monitoring & Lapangan --}}
                    @canany(['view-capacity', 'map.view', 'manage-odp-notes', 'manage-odp-photos'])
                        <div>
                            <p class="px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Monitoring</p>
                            <ul class="mt-2.5 space-y-1">
                                @can('view-capacity')
                                    <li>
                                        <a
                                            href="{{ route('odps.index', ['capacity' => $alerts['full_odps'] > 0 ? 'full' : ($alerts['near_full_odps'] > 0 ? 'near_full' : 'all')]) }}"
                                            wire:navigate
                                            @click="mobileMenuOpen = false"
                                            class="flex min-h-10 items-center justify-between rounded-xl px-3 py-2 text-sm font-medium text-slate-700 transition hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white"
                                        >
                                            <span>Monitoring kapasitas</span>
                                            @if ($alerts['near_full_odps'] + $alerts['full_odps'] > 0)
                                                <span class="rounded-full bg-amber-400 px-2 py-0.5 font-mono text-[10px] font-bold text-slate-950">{{ $alerts['near_full_odps'] + $alerts['full_odps'] }}</span>
                                            @endif
                                        </a>
                                    </li>
                                @endcan
                                @can('map.view')
                                    @php
                                        $activeMapLayer = request()->routeIs('odps.map') ? request()->query('layerFilter', 'all') : null;
                                    @endphp
                                    <li>
                                        <a
                                            href="{{ route('odps.map') }}"
                                            wire:navigate
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'noc-box-blue font-semibold' => $activeMapLayer === 'all',
                                                'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white' => $activeMapLayer !== 'all',
                                            ])
                                        >
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 20l-5.447-2.724A1 1 0 0 1 3 16.382V5.618a1 1 0 0 1 1.447-.894L9 7m0 13 6-3m-6 3V7m6 10 4.553 2.276A1 1 0 0 0 21 18.382V7.618a1 1 0 0 0-.553-.894L15 4m0 13V4m0 0L9 7" />
                                            </svg>
                                            <span>Peta jaringan</span>
                                        </a>
                                        <div class="ml-6 mt-1 space-y-1 border-l border-slate-200 pl-2.5 dark:border-slate-700/80">
                                            <a
                                                href="{{ route('odps.map', ['layerFilter' => 'odps']) }}"
                                                wire:navigate
                                                @click="mobileMenuOpen = false"
                                                @class([
                                                    'flex min-h-8 items-center gap-2 rounded-lg px-2.5 py-1 text-xs font-medium transition',
                                                    'noc-box-blue font-semibold' => $activeMapLayer === 'odps',
                                                    'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/80 dark:hover:text-white' => $activeMapLayer !== 'odps',
                                                ])
                                            >
                                                <span class="h-2 w-2 rounded-full bg-sky-500"></span>
                                                <span>Peta ODP</span>
                                            </a>
                                            @can('viewAny', \App\Models\Customer::class)
                                                <a
                                                    href="{{ route('odps.map', ['layerFilter' => 'customers']) }}"
                                                    wire:navigate
                                                    @click="mobileMenuOpen = false"
                                                    @class([
                                                        'flex min-h-8 items-center gap-2 rounded-lg px-2.5 py-1 text-xs font-medium transition',
                                                        'noc-box-emerald font-semibold' => $activeMapLayer === 'customers',
                                                        'text-slate-600 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-400 dark:hover:bg-slate-800/80 dark:hover:text-white' => $activeMapLayer !== 'customers',
                                                    ])
                                                >
                                                    <span class="h-2 w-2 rounded-sm bg-emerald-500"></span>
                                                    <span>Peta Pelanggan</span>
                                                </a>
                                            @endcan
                                        </div>
                                    </li>
                                @endcan
                                @canany(['manage-odp-notes', 'manage-odp-photos'])
                                    <li class="flex min-h-9 items-center justify-between rounded-xl px-3 py-2 text-sm text-slate-400 dark:text-slate-500" aria-disabled="true">
                                        <span>Catatan &amp; foto ODP</span>
                                        <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500 dark:bg-slate-800/80 dark:text-slate-400">Via ODP</span>
                                    </li>
                                @endcanany
                            </ul>
                        </div>
                    @endcanany

                    {{-- Data & Sistem --}}
                    @canany(['import-export', 'view-activity-logs', 'manage-users', 'manage-settings'])
                        <div>
                            <p class="px-3 text-[10px] font-bold uppercase tracking-widest text-slate-400 dark:text-slate-500">Sistem &amp; Administrasi</p>
                            <ul class="mt-2.5 space-y-1">
                                @can('import-export')
                                    <li>
                                        <a
                                            href="{{ route('import-export.index') }}"
                                            wire:navigate
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'noc-box-blue font-semibold' => request()->routeIs('import-export.*'),
                                                'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white' => ! request()->routeIs('import-export.*'),
                                            ])
                                        >
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2M7 10l5-5m0 0l5 5m-5-5v12" />
                                            </svg>
                                            <span>Import/Export</span>
                                        </a>
                                    </li>
                                @endcan
                                @can('view-activity-logs')
                                    <li>
                                        <a
                                            href="{{ route('activity-logs.index') }}"
                                            wire:navigate
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'noc-box-blue font-semibold' => request()->routeIs('activity-logs.*'),
                                                'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white' => ! request()->routeIs('activity-logs.*'),
                                            ])
                                        >
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 1 1-18 0 9 9 0 0 1 18 0z" />
                                            </svg>
                                            <span>Riwayat aktivitas</span>
                                        </a>
                                    </li>
                                @endcan
                                @can('manage-users')
                                    <li>
                                        <a
                                            href="{{ route('users.index') }}"
                                            wire:navigate
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'noc-box-blue font-semibold' => request()->routeIs('users.*'),
                                                'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white' => ! request()->routeIs('users.*'),
                                            ])
                                        >
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1m18 0v-1a4 4 0 0 0-3-3.87M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0zm6 1a3 3 0 1 1-6 0 3 3 0 0 1 6 0z" />
                                            </svg>
                                            <span>Manajemen pengguna</span>
                                        </a>
                                    </li>
                                @endcan
                                @can('manage-settings')
                                    <li>
                                        <a
                                            href="{{ route('settings.index') }}"
                                            wire:navigate
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'noc-box-blue font-semibold' => request()->routeIs('settings.*'),
                                                'text-slate-700 hover:bg-slate-100 hover:text-slate-900 dark:text-slate-300 dark:hover:bg-slate-800/80 dark:hover:text-white' => ! request()->routeIs('settings.*'),
                                            ])
                                        >
                                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 0 0 2.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 0 0 1.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 0 0-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 0 0-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 0 0-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 0 0-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 0 0 1.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                                <circle cx="12" cy="12" r="3" />
                                            </svg>
                                            <span>Pengaturan</span>
                                        </a>
                                    </li>
                                @endcan
                            </ul>
                        </div>
                    @endcanany
                </nav>

                {{-- Sidebar Footer --}}
                <div class="shrink-0 space-y-2 border-t border-slate-200/80 bg-slate-50/80 px-4 py-3 dark:border-slate-800/90 dark:bg-slate-900/70">
                    <div x-data="simftthPwaBanner" x-show="!installed" x-cloak class="md:hidden">
                        <button
                            type="button"
                            @click="install()"
                            class="noc-box-blue flex min-h-9 w-full items-center justify-center gap-2 rounded-xl px-3 py-1.5 text-xs font-bold transition hover:brightness-110"
                        >
                            <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                            </svg>
                            <span x-text="canInstall ? 'Install Aplikasi Android' : 'Pasang ke Layar Utama'"></span>
                        </button>
                        <p x-show="showManualHint" x-cloak class="mt-1.5 rounded-lg bg-slate-200/80 px-2.5 py-1.5 text-[11px] leading-snug text-slate-700 dark:bg-slate-800 dark:text-slate-300">
                            Ketuk menu browser (<strong>⋮</strong> atau <strong>Share</strong>) lalu pilih <strong>Install app / Add to Home screen</strong>.
                        </p>
                    </div>
                    <div class="flex items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-white px-3 py-2 dark:border-slate-800 dark:bg-slate-950/60">
                        <div>
                            <p class="text-[10px] font-semibold uppercase tracking-wider text-slate-400">Akses aktif</p>
                            <p class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400" x-text="clock || '{{ config('app.timezone') }}'"></p>
                        </div>
                        <span class="noc-box-amber inline-flex items-center rounded-lg px-2.5 py-1 text-[11px] font-extrabold capitalize">
                            {{ $roleName }}
                        </span>
                    </div>
                </div>
            </aside>

            {{-- Main Shell --}}
            <div class="flex min-h-screen flex-col transition-[padding] duration-200 ease-out" :class="sidebarOpen ? 'lg:pl-72' : 'lg:pl-0'">
                {{-- Sticky Top Chrome: header + tab bar tetap di atas saat halaman di-scroll --}}
                <div data-top-chrome class="sticky top-0 z-30">
                {{-- Header Telemetry Bar --}}
                <header class="relative z-30 flex h-12 items-center justify-between gap-2 border-b border-slate-200/90 bg-white/90 px-2.5 backdrop-blur-md transition-colors dark:border-slate-800/90 dark:bg-slate-950/85 sm:px-6 md:h-16 md:gap-3 lg:px-8">
                    <div class="flex min-w-0 items-center gap-2 md:gap-3">
                        {{-- Mobile Drawer Toggle --}}
                        <button
                            type="button"
                            class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700/80 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 lg:hidden"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            aria-label="Buka navigasi"
                        >
                            <svg class="h-4 w-4 md:h-5 md:w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        {{-- Desktop Sidebar Toggle --}}
                        <button
                            type="button"
                            class="hidden min-h-10 min-w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700/80 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800 lg:inline-flex"
                            @click="toggleSidebar()"
                            aria-label="Toggle sidebar"
                            title="Tampilkan / sembunyikan sidebar"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="16" rx="2" />
                                <path stroke-linecap="round" d="M9 4v16" />
                            </svg>
                        </button>

                        {{-- Header Page Info & Breadcrumb --}}
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold text-slate-900 dark:text-white">{{ $currentTitle }}</p>
                            <nav aria-label="Breadcrumb header" class="hidden items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400 sm:flex">
                                @foreach ($headerBreadcrumbs as $crumb)
                                    @if (! $loop->first)
                                        <span aria-hidden="true" class="text-slate-300 dark:text-slate-600">/</span>
                                    @endif
                                    @if (! empty($crumb['url']) && ! $loop->last)
                                        <a href="{{ $crumb['url'] }}" wire:navigate class="truncate hover:text-sky-600 dark:hover:text-cyan-400">{{ $crumb['label'] }}</a>
                                    @else
                                        <span class="truncate {{ $loop->last ? 'text-slate-700 font-medium dark:text-slate-200' : '' }}">{{ $crumb['label'] }}</span>
                                    @endif
                                @endforeach
                            </nav>
                        </div>
                    </div>

                    {{-- Header Right Controls --}}
                    <div class="flex shrink-0 items-center gap-1.5 sm:gap-2.5">
                        {{-- Mobile PWA Install Pill --}}
                        <div x-data="simftthPwaBanner" x-show="canInstall && !installed" x-cloak class="md:hidden">
                            <button
                                type="button"
                                @click="install()"
                                class="noc-box-blue inline-flex h-8 items-center gap-1 rounded-lg px-2 text-[11px] font-bold"
                                title="Install sebagai aplikasi Android"
                            >
                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v11m0 0-4-4m4 4 4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                                </svg>
                                <span>App</span>
                            </button>
                        </div>

                        {{-- Live NOC Pill --}}
                        <div class="hidden items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50/90 px-3 py-1.5 dark:border-emerald-500/30 dark:bg-emerald-500/10 xl:flex">
                            <span class="relative flex h-2 w-2">
                                <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                                <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                            </span>
                            <span class="font-mono text-[11px] font-bold tracking-wider text-emerald-700 dark:text-emerald-300">NOC LIVE</span>
                        </div>

                        {{-- Quick Map Jump --}}
                        @can('view-network')
                            <a
                                href="{{ route('odps.map') }}"
                                wire:navigate
                                class="hidden min-h-10 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3 text-xs font-semibold text-slate-700 transition hover:border-sky-400 hover:text-sky-700 dark:border-slate-700/80 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-cyan-400 dark:hover:text-cyan-300 md:inline-flex"
                                title="Buka peta jaringan"
                            >
                                <svg class="h-4 w-4 text-sky-600 dark:text-cyan-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-4.35-7-11a7 7 0 1 1 14 0c0 6.65-7 11-7 11z" />
                                    <circle cx="12" cy="10" r="2.5" />
                                </svg>
                                <span>Peta</span>
                            </a>
                        @endcan

                        {{-- Theme Switcher (Dark NOC / Minimalist Light) --}}
                        <button
                            type="button"
                            @click="toggleTheme()"
                            class="inline-flex min-h-10 items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-2.5 text-xs font-semibold text-slate-700 transition hover:border-amber-400 dark:border-slate-700/80 dark:bg-slate-900 dark:text-slate-200 dark:hover:border-cyan-400"
                            :aria-label="dark ? 'Aktifkan mode terang' : 'Aktifkan mode gelap'"
                            :title="dark ? 'Ganti ke mode terang minimalis' : 'Ganti ke mode gelap NOC'"
                        >
                            <svg x-show="dark" x-cloak class="h-4 w-4 text-amber-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <circle cx="12" cy="12" r="4" />
                                <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41" />
                            </svg>
                            <svg x-show="!dark" x-cloak class="h-4 w-4 text-blue-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z" />
                            </svg>
                            <span class="hidden sm:inline" x-text="dark ? 'Terang' : 'Gelap'"></span>
                        </button>

                        {{-- Live Alert Notification Dropdown --}}
                        <div x-data="{ open: false }" class="relative">
                            <button
                                type="button"
                                @click="open = !open"
                                @click.outside="open = false"
                                class="relative inline-flex min-h-10 min-w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 transition hover:bg-slate-50 hover:text-slate-900 dark:border-slate-700/80 dark:bg-slate-900 dark:text-slate-300 dark:hover:bg-slate-800"
                                aria-label="Notifikasi"
                                :aria-expanded="open.toString()"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0" />
                                </svg>
                                @if ($alerts['total'] > 0)
                                    <span class="noc-box-orange absolute -top-1 -right-1 flex h-4 min-w-4 items-center justify-center rounded-full px-1 font-mono text-[10px] font-bold">
                                        {{ $alerts['total'] > 99 ? '99+' : $alerts['total'] }}
                                    </span>
                                @endif
                            </button>

                            <div
                                x-cloak
                                x-show="open"
                                x-transition
                                class="absolute right-0 mt-2 w-80 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900"
                            >
                                <div class="flex items-center justify-between border-b border-slate-100 px-4 py-3 dark:border-slate-800">
                                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Alert Operasional NOC</p>
                                    @if ($alerts['total'] > 0)
                                        <span class="noc-box-amber rounded-full px-2 py-0.5 font-mono text-[10px] font-bold">{{ $alerts['total'] }} aktif</span>
                                    @endif
                                </div>
                                @if ($alerts['total'] === 0 && $alerts['pending_customers'] === 0)
                                    <div class="p-4">
                                        <p class="text-sm font-semibold text-emerald-700 dark:text-emerald-400">Semua indikator normal</p>
                                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Tidak ada ODP penuh, port rusak, atau redaman kritis saat ini.</p>
                                    </div>
                                @else
                                    <ul class="divide-y divide-slate-100 text-xs dark:divide-slate-800">
                                        @if ($alerts['full_odps'] > 0)
                                            <li>
                                                <a href="{{ route('odps.index', ['capacity' => 'full']) }}" wire:navigate class="flex items-center justify-between px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/70">
                                                    <span class="font-medium text-slate-700 dark:text-slate-200">ODP penuh (0 port sisa)</span>
                                                    <span class="rounded-full bg-rose-100 px-2 py-0.5 font-mono font-bold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">{{ $alerts['full_odps'] }}</span>
                                                </a>
                                            </li>
                                        @endif
                                        @if ($alerts['near_full_odps'] > 0)
                                            <li>
                                                <a href="{{ route('odps.index', ['capacity' => 'near_full']) }}" wire:navigate class="flex items-center justify-between px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/70">
                                                    <span class="font-medium text-slate-700 dark:text-slate-200">ODP hampir penuh (&ge;{{ $alerts['near_full_threshold'] ?? 70 }}%)</span>
                                                    <span class="noc-box-amber rounded-full px-2 py-0.5 font-mono font-bold">{{ $alerts['near_full_odps'] }}</span>
                                                </a>
                                            </li>
                                        @endif
                                        @if ($alerts['critical_rx'] > 0)
                                            <li>
                                                <a href="{{ route('odps.map', ['layerFilter' => 'customers']) }}" class="flex items-center justify-between px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/70">
                                                    <span class="font-medium text-slate-700 dark:text-slate-200">Pelanggan redaman kritis (&lt; {{ $alerts['rx_critical_threshold'] ?? -27 }} dBm)</span>
                                                    <span class="rounded-full bg-rose-100 px-2 py-0.5 font-mono font-bold text-rose-700 dark:bg-rose-500/20 dark:text-rose-300">{{ $alerts['critical_rx'] }}</span>
                                                </a>
                                            </li>
                                        @endif
                                        @if ($alerts['damaged_ports'] > 0)
                                            <li>
                                                <a href="{{ route('odps.index') }}" class="flex items-center justify-between px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/70">
                                                    <span class="font-medium text-slate-700 dark:text-slate-200">Port ODP berstatus rusak</span>
                                                    <span class="rounded-full bg-orange-100 px-2 py-0.5 font-mono font-bold text-orange-700 dark:bg-orange-500/20 dark:text-orange-300">{{ $alerts['damaged_ports'] }}</span>
                                                </a>
                                            </li>
                                        @endif
                                        @if ($alerts['pending_customers'] > 0)
                                            <li>
                                                <a href="{{ route('customers.index', ['status' => 'pending']) }}" class="flex items-center justify-between px-4 py-2.5 hover:bg-slate-50 dark:hover:bg-slate-800/70">
                                                    <span class="font-medium text-slate-700 dark:text-slate-200">Pelanggan pending belum terhubung</span>
                                                    <span class="rounded-full bg-sky-100 px-2 py-0.5 font-mono font-bold text-sky-700 dark:bg-sky-500/20 dark:text-cyan-300">{{ $alerts['pending_customers'] }}</span>
                                                </a>
                                            </li>
                                        @endif
                                    </ul>
                                @endif
                            </div>
                        </div>

                        {{-- User Profile & Logout Menu --}}
                        <div x-data="{ open: false }" class="relative">
                            <button
                                type="button"
                                @click="open = !open"
                                @click.outside="open = false"
                                class="flex min-h-10 items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-left transition hover:bg-slate-50 dark:border-slate-700/80 dark:bg-slate-900 dark:hover:bg-slate-800"
                                :aria-expanded="open.toString()"
                            >
                                <span class="noc-box-blue flex h-7 w-7 shrink-0 items-center justify-center rounded-lg text-xs font-extrabold">
                                    {{ $initials }}
                                </span>
                                <span class="hidden min-w-0 sm:block">
                                    <span class="block max-w-36 truncate text-xs font-semibold text-slate-800 dark:text-slate-100">{{ $user?->name }}</span>
                                    <span class="block text-[11px] capitalize text-slate-500 dark:text-cyan-400">{{ $roleName }}</span>
                                </span>
                                <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <div
                                x-cloak
                                x-show="open"
                                x-transition
                                class="absolute right-0 mt-2 w-56 rounded-2xl border border-slate-200 bg-white p-2 shadow-2xl dark:border-slate-700 dark:bg-slate-900"
                            >
                                <div class="border-b border-slate-100 px-3 py-2.5 dark:border-slate-800 sm:hidden">
                                    <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $user?->name }}</p>
                                    <p class="text-xs capitalize text-slate-500 dark:text-cyan-400">{{ $roleName }}</p>
                                </div>
                                <a
                                    href="{{ route('profile') }}"
                                    wire:navigate
                                    class="flex min-h-10 items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100 dark:text-slate-200 dark:hover:bg-slate-800"
                                >
                                    Profil
                                </a>
                                <form method="POST" action="{{ route('logout') }}" @submit="clearWorkspaceTabs({{ $user?->id ?? 0 }})">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="flex min-h-10 w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm font-semibold text-rose-700 hover:bg-rose-50 dark:text-rose-400 dark:hover:bg-rose-500/15"
                                    >
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </header>

                {{-- Persistent Workspace Tab Bar (Desktop & Tablet) --}}
                <div class="hidden md:block">
                    @persist('workspace-tabs-v2')
                        <x-workspace-tabs
                            :user-id="$user?->id ?? 0"
                            :dashboard-url="route('dashboard')"
                            :max-tabs="10"
                        />
                    @endpersist
                </div>
                </div>

                {{-- Content Area --}}
                <main
                    data-tab-key="{{ $tabKey }}"
                    data-tab-title="{{ $resolvedTabTitle }}"
                    data-tab-type="{{ $resolvedTabType }}"
                    data-tab-pinned="{{ $tabPinned ? 'true' : 'false' }}"
                    class="mx-auto w-full max-w-[1560px] flex-1 px-2.5 py-3 pb-20 sm:px-6 md:py-8 md:pb-8 lg:px-8"
                >
                    @if (session('status'))
                        <div role="status" class="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-2.5 text-xs font-medium text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300 sm:mb-6 sm:px-4 sm:py-3 sm:text-sm">
                            {{ session('status') }}
                        </div>
                    @endif
                    {{ $slot }}
                </main>

                {{-- Mobile Android-Style Bottom Navigation Bar --}}
                <nav
                    class="fixed inset-x-0 bottom-0 z-30 border-t border-slate-200/90 bg-white/95 pb-[env(safe-area-inset-bottom)] backdrop-blur-md dark:border-slate-800/90 dark:bg-[#071022]/95 md:hidden"
                    aria-label="Navigasi cepat mobile"
                >
                    <div class="grid h-14 grid-cols-5 items-center text-[10px] font-semibold">
                        <a
                            href="{{ route('dashboard') }}"
                            wire:navigate
                            @class([
                                'flex flex-col items-center justify-center gap-0.5 py-1 transition',
                                'text-sky-700 dark:text-cyan-400' => request()->routeIs('dashboard'),
                                'text-slate-500 dark:text-slate-400' => ! request()->routeIs('dashboard'),
                            ])
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm10 8h8V11h-8v10zM3 21h8v-6H3v6zm10-18v6h8V3h-8z" />
                            </svg>
                            <span>Dashboard</span>
                        </a>

                        @can('view-network')
                            <a
                                href="{{ route('customers.index') }}"
                                wire:navigate
                                @class([
                                    'flex flex-col items-center justify-center gap-0.5 py-1 transition',
                                    'text-emerald-600 dark:text-emerald-400' => request()->routeIs('customers.*'),
                                    'text-slate-500 dark:text-slate-400' => ! request()->routeIs('customers.*'),
                                ])
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20v-1a4 4 0 0 0-4-4H7a4 4 0 0 0-4 4v1m18 0v-1a4 4 0 0 0-3-3.87M13 7a4 4 0 1 1-8 0 4 4 0 0 1 8 0z" />
                                </svg>
                                <span>Pelanggan</span>
                            </a>
                            <a
                                href="{{ route('odps.index') }}"
                                wire:navigate
                                @class([
                                    'flex flex-col items-center justify-center gap-0.5 py-1 transition',
                                    'text-sky-700 dark:text-cyan-400' => request()->routeIs('odps.index', 'odps.create', 'odps.show', 'odps.edit', 'odps.ports'),
                                    'text-slate-500 dark:text-slate-400' => ! request()->routeIs('odps.index', 'odps.create', 'odps.show', 'odps.edit', 'odps.ports'),
                                ])
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <rect x="4" y="4" width="16" height="16" rx="2" />
                                    <path stroke-linecap="round" d="M8 9h8M8 15h8" />
                                </svg>
                                <span>ODP</span>
                            </a>
                            <a
                                href="{{ route('odps.map') }}"
                                wire:navigate
                                @class([
                                    'flex flex-col items-center justify-center gap-0.5 py-1 transition',
                                    'text-sky-700 dark:text-cyan-400' => request()->routeIs('odps.map'),
                                    'text-slate-500 dark:text-slate-400' => ! request()->routeIs('odps.map'),
                                ])
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21s-7-4.35-7-11a7 7 0 1 1 14 0c0 6.65-7 11-7 11z" />
                                    <circle cx="12" cy="10" r="2.5" />
                                </svg>
                                <span>Peta</span>
                            </a>
                        @else
                            <div></div>
                            <div></div>
                            <div></div>
                        @endcan

                        <button
                            type="button"
                            @click="mobileMenuOpen = true"
                            class="flex flex-col items-center justify-center gap-0.5 py-1 text-slate-500 transition hover:text-sky-700 dark:text-slate-400 dark:hover:text-cyan-300"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            <span>Menu</span>
                        </button>
                    </div>
                </nav>
            </div>
        </div>

        <x-toast />

        @livewireScripts
    </body>
</html>

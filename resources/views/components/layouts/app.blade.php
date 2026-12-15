@php
    $user = auth()->user();
    $roleName = $user?->getRoleNames()->first() ?? 'Pengguna';
    $initials = collect(explode(' ', trim((string) ($user?->name ?? 'U'))))
        ->filter()
        ->take(2)
        ->map(fn (string $part): string => mb_strtoupper(mb_substr($part, 0, 1)))
        ->implode('') ?: 'U';
    $currentTitle = $pageTitle ?? $title ?? 'Dashboard';
    $headerBreadcrumbs = $breadcrumbs ?? [
        ['label' => 'Dashboard', 'url' => route('dashboard')],
        ...($currentTitle !== 'Dashboard' ? [['label' => $currentTitle]] : []),
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>{{ isset($title) ? $title.' | ' : '' }}{{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="min-h-screen overflow-x-hidden bg-slate-50 font-sans text-slate-900 antialiased">
        <div
            x-data="{ mobileMenuOpen: false, sidebarOpen: true }"
            @keydown.escape.window="mobileMenuOpen = false"
            class="min-h-screen overflow-x-hidden"
        >
            {{-- Mobile Backdrop --}}
            <div
                x-cloak
                x-show="mobileMenuOpen"
                x-transition.opacity
                class="fixed inset-0 z-40 bg-slate-950/50 backdrop-blur-[1px] lg:hidden"
                @click="mobileMenuOpen = false"
                aria-hidden="true"
            ></div>

            {{-- Sidebar --}}
            <aside
                class="fixed inset-y-0 left-0 z-50 flex w-72 flex-col border-r border-slate-200 bg-white transition-transform duration-200 ease-out"
                :class="{
                    'translate-x-0': mobileMenuOpen,
                    '-translate-x-full': !mobileMenuOpen,
                    'lg:translate-x-0': sidebarOpen,
                    'lg:-translate-x-full': !sidebarOpen
                }"
                aria-label="Navigasi utama"
            >
                {{-- Brand Logo --}}
                <div class="flex h-16 shrink-0 items-center gap-3 border-b border-slate-200/80 px-5">
                    <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3">
                        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-sky-700 text-white shadow-sm">
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7" />
                                <circle cx="5" cy="12" r="2" fill="currentColor" />
                            </svg>
                        </div>
                        <div class="min-w-0">
                            <p class="truncate text-sm font-bold tracking-wide text-slate-900">SIM FTTH</p>
                            <p class="truncate text-xs text-slate-500">Manajemen Jaringan</p>
                        </div>
                    </a>
                    <button
                        type="button"
                        class="ml-auto inline-flex min-h-10 min-w-10 items-center justify-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-700 lg:hidden"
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
                        <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Menu Utama</p>
                        <ul class="mt-2.5 space-y-1">
                            @can('view-dashboard')
                                <li>
                                    <a
                                        href="{{ route('dashboard') }}"
                                        @click="mobileMenuOpen = false"
                                        @class([
                                            'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                            'bg-sky-50 font-semibold text-sky-800' => request()->routeIs('dashboard'),
                                            'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! request()->routeIs('dashboard'),
                                        ])
                                    >
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 13h8V3H3v10zm10 8h8V11h-8v10zM3 21h8v-6H3v6zm10-18v6h8V3h-8z" />
                                        </svg>
                                        <span>Dashboard</span>
                                    </a>
                                </li>
                            @endcan
                            @can('view-network')
                                <li class="flex min-h-10 items-center justify-between rounded-xl px-3 py-2 text-sm text-slate-400" aria-disabled="true">
                                    <span class="flex items-center gap-3">
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <circle cx="11" cy="11" r="7" />
                                            <path stroke-linecap="round" d="m20 20-3.5-3.5" />
                                        </svg>
                                        <span>Pencarian</span>
                                    </span>
                                    <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">Tahap 2</span>
                                </li>
                            @endcan
                        </ul>
                    </div>

                    {{-- Manajemen Jaringan --}}
                    @can('view-network')
                        <div>
                            <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Manajemen Jaringan</p>
                            <ul class="mt-2.5 space-y-1">
                                <li>
                                    <a
                                        href="{{ route('areas.index') }}"
                                        @click="mobileMenuOpen = false"
                                        @class([
                                            'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                            'bg-sky-50 font-semibold text-sky-800' => request()->routeIs('areas.*'),
                                            'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! request()->routeIs('areas.*'),
                                        ])
                                    >
                                        <span>Wilayah</span>
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('olts.index') }}"
                                        @click="mobileMenuOpen = false"
                                        @class([
                                            'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                            'bg-sky-50 font-semibold text-sky-800' => request()->routeIs('olts.*'),
                                            'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! request()->routeIs('olts.*'),
                                        ])
                                    >
                                        <span>OLT</span>
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('pons.index') }}"
                                        @click="mobileMenuOpen = false"
                                        @class([
                                            'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                            'bg-sky-50 font-semibold text-sky-800' => request()->routeIs('pons.*'),
                                            'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! request()->routeIs('pons.*'),
                                        ])
                                    >
                                        <span>PON</span>
                                    </a>
                                </li>
                                <li>
                                    <a
                                        href="{{ route('odps.index') }}"
                                        @click="mobileMenuOpen = false"
                                        @class([
                                            'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                            'bg-sky-50 font-semibold text-sky-800' => request()->routeIs('odps.index', 'odps.create', 'odps.show', 'odps.edit', 'odps.ports'),
                                            'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! request()->routeIs('odps.index', 'odps.create', 'odps.show', 'odps.edit', 'odps.ports'),
                                        ])
                                    >
                                        <span>ODP</span>
                                    </a>
                                </li>
                                <li class="flex min-h-9 items-center justify-between rounded-xl px-3 py-2 text-sm text-slate-400" aria-disabled="true">
                                    <span>Port ODP</span>
                                    <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">Via ODP</span>
                                </li>
                            </ul>
                        </div>
                    @endcan

                    {{-- Pelanggan & Koneksi --}}
                    @canany(['manage-customers', 'view-network', 'view-connection-history'])
                        <div>
                            <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Pelanggan</p>
                            <ul class="mt-2.5 space-y-1">
                                @canany(['manage-customers', 'view-network'])
                                    <li>
                                        <a
                                            href="{{ route('customers.index') }}"
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'bg-sky-50 font-semibold text-sky-800' => request()->routeIs('customers.*'),
                                                'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! request()->routeIs('customers.*'),
                                            ])
                                        >
                                            <span>Data pelanggan</span>
                                        </a>
                                    </li>
                                @endcanany
                                @can('view-connection-history')
                                    <li>
                                        <a
                                            href="{{ route('connection-histories.index') }}"
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'bg-sky-50 font-semibold text-sky-800' => request()->routeIs('connection-histories.*'),
                                                'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! request()->routeIs('connection-histories.*'),
                                            ])
                                        >
                                            <span>Riwayat koneksi</span>
                                        </a>
                                    </li>
                                @endcan
                            </ul>
                        </div>
                    @endcanany

                    {{-- Monitoring & Lapangan --}}
                    @canany(['view-capacity', 'view-network', 'manage-odp-notes', 'manage-odp-photos'])
                        <div>
                            <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Monitoring</p>
                            <ul class="mt-2.5 space-y-1">
                                @can('view-capacity')
                                    <li class="flex min-h-9 items-center justify-between rounded-xl px-3 py-2 text-sm text-slate-400" aria-disabled="true">
                                        <span>Monitoring kapasitas</span>
                                        <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">Tahap 4</span>
                                    </li>
                                @endcan
                                @can('view-network')
                                    <li>
                                        <a
                                            href="{{ route('odps.map') }}"
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'bg-sky-50 font-semibold text-sky-800' => request()->routeIs('odps.map'),
                                                'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! request()->routeIs('odps.map'),
                                            ])
                                        >
                                            <span>Peta jaringan</span>
                                        </a>
                                    </li>
                                @endcan
                                @canany(['manage-odp-notes', 'manage-odp-photos'])
                                    <li class="flex min-h-9 items-center justify-between rounded-xl px-3 py-2 text-sm text-slate-400" aria-disabled="true">
                                        <span>Catatan &amp; foto ODP</span>
                                        <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">Tahap 4</span>
                                    </li>
                                @endcanany
                            </ul>
                        </div>
                    @endcanany

                    {{-- Data & Sistem --}}
                    @canany(['import-export', 'view-activity-logs', 'manage-users', 'manage-settings'])
                        <div>
                            <p class="px-3 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Sistem &amp; Administrasi</p>
                            <ul class="mt-2.5 space-y-1">
                                @can('import-export')
                                    <li>
                                        <a
                                            href="{{ route('import-export.index') }}"
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'bg-sky-50 font-semibold text-sky-800' => request()->routeIs('import-export.*'),
                                                'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! request()->routeIs('import-export.*'),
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
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'bg-sky-50 font-semibold text-sky-800' => request()->routeIs('activity-logs.*'),
                                                'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! request()->routeIs('activity-logs.*'),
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
                                            @click="mobileMenuOpen = false"
                                            @class([
                                                'flex min-h-10 items-center gap-3 rounded-xl px-3 py-2 text-sm font-medium transition',
                                                'bg-sky-50 font-semibold text-sky-800' => request()->routeIs('users.*'),
                                                'text-slate-700 hover:bg-slate-100/80 hover:text-slate-900' => ! request()->routeIs('users.*'),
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
                                    <li class="flex min-h-9 items-center justify-between rounded-xl px-3 py-2 text-sm text-slate-400" aria-disabled="true">
                                        <span>Pengaturan</span>
                                        <span class="rounded-md bg-slate-100 px-1.5 py-0.5 text-[10px] font-medium text-slate-500">Tahap 5</span>
                                    </li>
                                @endcan
                            </ul>
                        </div>
                    @endcanany
                </nav>

                {{-- Sidebar Footer --}}
                <div class="shrink-0 border-t border-slate-200/80 bg-slate-50/70 px-5 py-3.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs text-slate-500">Akses aktif</span>
                        <span class="inline-flex items-center rounded-full bg-sky-100 px-2.5 py-0.5 text-[11px] font-semibold capitalize text-sky-800">
                            {{ $roleName }}
                        </span>
                    </div>
                    <p class="mt-1 text-[11px] text-slate-400">Zona waktu: {{ config('app.timezone') }}</p>
                </div>
            </aside>

            {{-- Main Shell --}}
            <div class="flex min-h-screen flex-col transition-[padding] duration-200 ease-out" :class="sidebarOpen ? 'lg:pl-72' : 'lg:pl-0'">
                {{-- Header --}}
                <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        {{-- Mobile Drawer Toggle --}}
                        <button
                            type="button"
                            class="inline-flex min-h-10 min-w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 lg:hidden"
                            @click="mobileMenuOpen = !mobileMenuOpen"
                            aria-label="Buka navigasi"
                        >
                            <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                        </button>

                        {{-- Desktop Sidebar Toggle --}}
                        <button
                            type="button"
                            class="hidden min-h-10 min-w-10 shrink-0 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900 lg:inline-flex"
                            @click="sidebarOpen = !sidebarOpen"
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
                            <p class="truncate text-sm font-semibold text-slate-900">{{ $currentTitle }}</p>
                            <nav aria-label="Breadcrumb header" class="hidden items-center gap-1.5 text-xs text-slate-500 sm:flex">
                                @foreach ($headerBreadcrumbs as $crumb)
                                    @if (! $loop->first)
                                        <span aria-hidden="true" class="text-slate-300">/</span>
                                    @endif
                                    @if (! empty($crumb['url']) && ! $loop->last)
                                        <a href="{{ $crumb['url'] }}" class="truncate hover:text-sky-700">{{ $crumb['label'] }}</a>
                                    @else
                                        <span class="truncate {{ $loop->last ? 'text-slate-700 font-medium' : '' }}">{{ $crumb['label'] }}</span>
                                    @endif
                                @endforeach
                            </nav>
                        </div>
                    </div>

                    {{-- Header Right Controls --}}
                    <div class="flex shrink-0 items-center gap-2 sm:gap-3">
                        {{-- Notification Dropdown (empty placeholder until module available) --}}
                        <div x-data="{ open: false }" class="relative">
                            <button
                                type="button"
                                @click="open = !open"
                                @click.outside="open = false"
                                class="inline-flex min-h-10 min-w-10 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-900"
                                aria-label="Notifikasi"
                                :aria-expanded="open.toString()"
                            >
                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2c0 .5-.2 1-.6 1.4L4 17h5m6 0a3 3 0 1 1-6 0" />
                                </svg>
                            </button>

                            <div
                                x-cloak
                                x-show="open"
                                x-transition
                                class="absolute right-0 mt-2 w-72 rounded-2xl border border-slate-200 bg-white p-4 shadow-lg"
                            >
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Notifikasi</p>
                                <p class="mt-2 text-sm font-medium text-slate-700">Belum ada notifikasi</p>
                                <p class="mt-1 text-xs text-slate-500">Notifikasi operasional akan muncul setelah modul peringatan tersedia.</p>
                            </div>
                        </div>

                        {{-- User Profile & Logout Menu --}}
                        <div x-data="{ open: false }" class="relative">
                            <button
                                type="button"
                                @click="open = !open"
                                @click.outside="open = false"
                                class="flex min-h-10 items-center gap-2.5 rounded-xl border border-slate-200 bg-white px-2.5 py-1.5 text-left hover:bg-slate-50"
                                :aria-expanded="open.toString()"
                            >
                                <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-sky-700 text-xs font-bold text-white">
                                    {{ $initials }}
                                </span>
                                <span class="hidden min-w-0 sm:block">
                                    <span class="block max-w-36 truncate text-xs font-semibold text-slate-800">{{ $user?->name }}</span>
                                    <span class="block text-[11px] capitalize text-slate-500">{{ $roleName }}</span>
                                </span>
                                <svg class="h-4 w-4 text-slate-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                                </svg>
                            </button>

                            <div
                                x-cloak
                                x-show="open"
                                x-transition
                                class="absolute right-0 mt-2 w-56 rounded-2xl border border-slate-200 bg-white p-2 shadow-lg"
                            >
                                <div class="border-b border-slate-100 px-3 py-2.5 sm:hidden">
                                    <p class="truncate text-sm font-semibold text-slate-900">{{ $user?->name }}</p>
                                    <p class="text-xs capitalize text-slate-500">{{ $roleName }}</p>
                                </div>
                                <a
                                    href="{{ route('profile') }}"
                                    class="flex min-h-10 items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-100"
                                >
                                    Profil
                                </a>
                                <form method="POST" action="{{ route('logout') }}">
                                    @csrf
                                    <button
                                        type="submit"
                                        class="flex min-h-10 w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm font-semibold text-rose-700 hover:bg-rose-50"
                                    >
                                        Keluar
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                </header>

                {{-- Content Area --}}
                <main class="mx-auto w-full max-w-7xl flex-1 px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
                    @if (session('status'))
                        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">
                            {{ session('status') }}
                        </div>
                    @endif
                    {{ $slot }}
                </main>
            </div>
        </div>

        <x-toast />

        @livewireScripts
    </body>
</html>

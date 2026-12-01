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
    <body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
        <div x-data="{ mobileMenuOpen: false }" class="min-h-screen">
            <div
                x-cloak
                x-show="mobileMenuOpen"
                x-transition.opacity
                class="fixed inset-0 z-40 bg-slate-950/50 lg:hidden"
                @click="mobileMenuOpen = false"
                @keydown.escape.window="mobileMenuOpen = false"
                aria-hidden="true"
            ></div>

            <aside
                class="fixed inset-y-0 left-0 z-50 flex w-72 -translate-x-full flex-col border-r border-slate-200 bg-white transition-transform duration-200 lg:translate-x-0"
                :class="{ 'translate-x-0': mobileMenuOpen }"
                aria-label="Navigasi utama"
            >
                <div class="flex h-20 items-center gap-3 border-b border-slate-100 px-6">
                    <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-sky-700 text-sm font-bold text-white">FT</div>
                    <div>
                        <p class="text-sm font-bold tracking-wide text-slate-900">SIM FTTH</p>
                        <p class="text-xs text-slate-500">Manajemen jaringan</p>
                    </div>
                    <button
                        type="button"
                        class="ml-auto rounded-lg p-2 text-slate-500 hover:bg-slate-100 lg:hidden"
                        @click="mobileMenuOpen = false"
                        aria-label="Tutup navigasi"
                    >
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>

                <nav class="flex-1 space-y-7 overflow-y-auto px-4 py-6">
                    <div>
                        <p class="px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Menu utama</p>
                        <a
                            href="{{ route('dashboard') }}"
                            @click="mobileMenuOpen = false"
                            @class([
                                'mt-3 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold',
                                'bg-sky-50 text-sky-800' => request()->routeIs('dashboard'),
                                'text-slate-600 hover:bg-slate-50' => ! request()->routeIs('dashboard'),
                            ])
                        >
                            <span class="h-2 w-2 rounded-full bg-current" aria-hidden="true"></span>
                            Dashboard
                        </a>
                        @can('manage-users')
                            <a
                                href="{{ route('users.index') }}"
                                @click="mobileMenuOpen = false"
                                @class([
                                    'mt-1 flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold',
                                    'bg-sky-50 text-sky-800' => request()->routeIs('users.*'),
                                    'text-slate-600 hover:bg-slate-50' => ! request()->routeIs('users.*'),
                                ])
                            >
                                <span class="h-2 w-2 rounded-full bg-current" aria-hidden="true"></span>
                                Manajemen pengguna
                            </a>
                        @endcan
                    </div>

                    <div>
                        <p class="px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Data jaringan</p>
                        <ul class="mt-3 space-y-1">
                            @foreach (['Wilayah', 'OLT', 'PON', 'ODP', 'Pelanggan'] as $item)
                                <li class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm text-slate-400" aria-disabled="true">
                                    <span>{{ $item }}</span>
                                    <span class="text-[11px]">Tahap berikutnya</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>

                    <div>
                        <p class="px-3 text-xs font-semibold uppercase tracking-wider text-slate-400">Operasional</p>
                        <ul class="mt-3 space-y-1">
                            @can('view-activity-logs')
                                <li>
                                    <a
                                        href="{{ route('activity-logs.index') }}"
                                        @click="mobileMenuOpen = false"
                                        @class([
                                            'flex items-center justify-between rounded-xl px-3 py-2.5 text-sm',
                                            'bg-sky-50 font-semibold text-sky-800' => request()->routeIs('activity-logs.*'),
                                            'text-slate-600 hover:bg-slate-50' => ! request()->routeIs('activity-logs.*'),
                                        ])
                                    >
                                        Activity log
                                    </a>
                                </li>
                            @endcan
                            @foreach (['Monitoring kapasitas', 'Peta jaringan', 'Riwayat koneksi'] as $item)
                                <li class="flex items-center justify-between rounded-xl px-3 py-2.5 text-sm text-slate-400" aria-disabled="true">
                                    <span>{{ $item }}</span>
                                    <span class="text-[11px]">Tahap berikutnya</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </nav>

                <div class="border-t border-slate-100 px-6 py-4">
                    <p class="text-xs text-slate-500">Fondasi pengembangan</p>
                    <p class="mt-1 text-xs font-medium text-slate-700">Laravel 12 &middot; Livewire 3</p>
                </div>
            </aside>

            <div class="lg:pl-72">
                <header class="sticky top-0 z-30 flex h-16 items-center justify-between border-b border-slate-200 bg-white/95 px-4 backdrop-blur sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            class="rounded-lg p-2 text-slate-600 hover:bg-slate-100 lg:hidden"
                            @click="mobileMenuOpen = true"
                            aria-label="Buka navigasi"
                        >
                            <span class="text-lg" aria-hidden="true">&#9776;</span>
                        </button>
                        <div>
                            <p class="text-sm font-semibold text-slate-800">{{ auth()->user()->name }}</p>
                            <p class="text-xs text-slate-500">{{ auth()->user()->getRoleNames()->first() ?? 'Pengguna' }}</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <a href="{{ route('profile') }}" class="rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:bg-slate-100">
                            Profil
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                                Keluar
                            </button>
                        </form>
                    </div>
                </header>

                <main class="mx-auto max-w-7xl px-4 py-8 sm:px-6 lg:px-8">
                    @if (session('status'))
                        <div role="status" class="mb-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                            {{ session('status') }}
                        </div>
                    @endif
                    {{ $slot }}
                </main>
            </div>
        </div>

        @livewireScripts
    </body>
</html>

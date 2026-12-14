@php
    $roleMeta = match ($primaryRole) {
        'admin' => [
            'eyebrow' => 'Ringkasan Sistem & Infrastruktur',
            'description' => 'Pantau keseluruhan jaringan FTTH, kapasitas ODP, pelanggan, serta aktivitas pengguna.',
            'bannerTitle' => 'Mode Administrator',
            'bannerText' => 'Menampilkan statistik keseluruhan, monitoring kapasitas jaringan, riwayat aktivitas pengguna, dan akses manajemen pengguna.',
        ],
        'operator' => [
            'eyebrow' => 'Ringkasan Operasional FTTH',
            'description' => 'Pantau statistik operasional jaringan, status pelanggan, dan ketersediaan kapasitas ODP.',
            'bannerTitle' => 'Mode Operator',
            'bannerText' => 'Menampilkan statistik operasional, ringkasan data jaringan, status pelanggan, serta monitoring kapasitas ODP.',
        ],
        'teknisi' => [
            'eyebrow' => 'Ringkasan Lapangan & ODP',
            'description' => 'Pantau kondisi ODP, ketersediaan port fisik, dan kesiapan informasi lapangan.',
            'bannerTitle' => 'Mode Teknisi Lapangan',
            'bannerText' => 'Menampilkan fokus informasi ODP, rincian status port fisik, serta akses informasi lapangan.',
        ],
        default => [
            'eyebrow' => 'Ringkasan',
            'description' => 'Ringkasan infrastruktur dan operasional SIM FTTH.',
            'bannerTitle' => 'Ringkasan Aplikasi',
            'bannerText' => 'Menampilkan data jaringan dan pelanggan sesuai hak akses akun Anda.',
        ],
    };

    $statCards = [
        ['label' => 'Total wilayah', 'value' => $stats['totalAreas'], 'hint' => 'Wilayah layanan terdaftar', 'tone' => 'slate'],
        ['label' => 'Total OLT', 'value' => $stats['totalOlts'], 'hint' => 'Perangkat OLT terdaftar', 'tone' => 'sky'],
        ['label' => 'Total PON', 'value' => $stats['totalPons'], 'hint' => 'Port PON aktif & terdaftar', 'tone' => 'sky'],
        ['label' => 'Total ODP', 'value' => $stats['totalOdps'], 'hint' => 'Titik distribusi ODP', 'tone' => 'sky'],
        ['label' => 'Total pelanggan', 'value' => $stats['totalCustomers'], 'hint' => 'Semua status koneksi', 'tone' => 'slate'],
        ['label' => 'Pelanggan aktif', 'value' => $stats['activeCustomers'], 'hint' => 'Koneksi status aktif', 'tone' => 'emerald'],
        ['label' => 'ODP penuh', 'value' => $stats['fullOdps'], 'hint' => '0 port available tersisa', 'tone' => 'rose'],
        ['label' => 'ODP hampir penuh', 'value' => $stats['nearFullOdps'], 'hint' => 'Pemakaian ≥ 70%', 'tone' => 'amber'],
    ];

    $customerChartConfig = [
        'type' => 'doughnut',
        'data' => [
            'labels' => ['Aktif', 'Terisolir', 'Nonaktif', 'Pending'],
            'datasets' => [[
                'data' => [
                    $customerBreakdown['active'],
                    $customerBreakdown['isolated'],
                    $customerBreakdown['inactive'],
                    $customerBreakdown['pending'],
                ],
                'backgroundColor' => ['#059669', '#d97706', '#64748b', '#0284c7'],
                'borderWidth' => 0,
            ]],
        ],
    ];

    $odpCapacityChartConfig = [
        'type' => 'doughnut',
        'data' => [
            'labels' => ['Tersedia', 'Hampir penuh', 'Penuh', 'Maintenance'],
            'datasets' => [[
                'data' => [
                    $capacitySummary['available'],
                    $capacitySummary['near_full'],
                    $capacitySummary['full'],
                    $capacitySummary['maintenance'],
                ],
                'backgroundColor' => ['#059669', '#d97706', '#e11d48', '#475569'],
                'borderWidth' => 0,
            ]],
        ],
    ];

    $installationChartConfig = [
        'type' => 'bar',
        'data' => [
            'labels' => $installationTrend['labels'],
            'datasets' => [[
                'label' => 'Instalasi',
                'data' => $installationTrend['counts'],
                'backgroundColor' => '#0369a1',
                'borderRadius' => 6,
                'maxBarThickness' => 36,
            ]],
        ],
        'options' => [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => [
                'y' => [
                    'beginAtZero' => true,
                    'ticks' => ['precision' => 0],
                ],
            ],
        ],
    ];
@endphp

<section class="space-y-6">
    <x-page-header
        :eyebrow="$roleMeta['eyebrow']"
        title="Dashboard"
        :description="$roleMeta['description']"
        :breadcrumbs="[['label' => 'Dashboard']]"
    >
        <x-slot:actions>
            <span class="text-xs text-slate-500">Diperbarui: {{ $lastRefreshedAt }}</span>
            <button
                type="button"
                wire:click="refreshDashboard"
                wire:loading.attr="disabled"
                class="inline-flex min-h-10 items-center gap-2 rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 shadow-xs transition hover:bg-slate-50 disabled:opacity-60"
            >
                <svg class="h-4 w-4" wire:loading.class="animate-spin" wire:target="refreshDashboard" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h5M20 20v-5h-5M5.6 18.4A9 9 0 0 0 20 12M18.4 5.6A9 9 0 0 0 4 12" />
                </svg>
                <span>Muat ulang</span>
            </button>
        </x-slot:actions>
    </x-page-header>

    {{-- Error State --}}
    @if ($loadError)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm text-rose-800">
            <p class="font-semibold">Terjadi kendala saat memuat data</p>
            <p class="mt-1">{{ $loadError }}</p>
        </div>
    @endif

    {{-- Loading Skeleton Indicator --}}
    <div wire:loading.delay wire:target="refreshDashboard" class="rounded-2xl border border-sky-200 bg-sky-50/70 px-4 py-3 text-sm text-sky-800">
        Memperbarui ringkasan data dari database...
    </div>

    {{-- Role Context Banner --}}
    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <span class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold capitalize text-sky-800">
                    {{ $primaryRole }}
                </span>
                <h2 class="text-sm font-semibold text-slate-900">{{ $roleMeta['bannerTitle'] }}</h2>
            </div>
            <p class="mt-1.5 text-sm text-slate-600">{{ $roleMeta['bannerText'] }}</p>
        </div>
        @if ($capabilities['manageUsers'] && $userSummary !== null)
            <div class="flex shrink-0 items-center gap-3 rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5">
                <div>
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Pengguna aktif</p>
                    <p class="text-lg font-bold text-slate-900">{{ $userSummary['active'] }} <span class="text-xs font-medium text-slate-500">/ {{ $userSummary['total'] }}</span></p>
                </div>
                <a href="{{ route('users.index') }}" class="inline-flex min-h-9 items-center rounded-lg bg-sky-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-800">
                    Kelola pengguna
                </a>
            </div>
        @endif
    </div>

    {{-- Empty Database Notice --}}
    @if (! $hasInfrastructureData)
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-5">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Belum ada data jaringan maupun pelanggan</h2>
                    <p class="mt-1 text-sm text-slate-600">
                        Seluruh metrik saat ini menampilkan angka <span class="font-semibold text-slate-900">0</span> karena belum ada data infrastruktur atau pelanggan di database.
                    </p>
                </div>
                <span class="inline-flex w-fit rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">Database kosong</span>
            </div>
        </div>
    @endif

    {{-- 8 Core Statistics Cards --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($statCards as $card)
            @php
                $badgeClasses = match ($card['tone']) {
                    'emerald' => 'bg-emerald-50 text-emerald-700',
                    'rose' => 'bg-rose-50 text-rose-700',
                    'amber' => 'bg-amber-50 text-amber-700',
                    'sky' => 'bg-sky-50 text-sky-700',
                    default => 'bg-slate-100 text-slate-600',
                };
            @endphp
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
                <div class="flex items-start justify-between gap-2">
                    <p class="text-sm font-medium text-slate-600">{{ $card['label'] }}</p>
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $badgeClasses }}">
                        {{ $card['value'] > 0 ? 'Tercatat' : 'Kosong' }}
                    </span>
                </div>
                <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900">{{ number_format($card['value'], 0, ',', '.') }}</p>
                <p class="mt-1.5 text-xs text-slate-500">{{ $card['hint'] }}</p>
            </article>
        @endforeach
    </div>

    {{-- Capacity Monitoring & Quick Actions --}}
    <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
        {{-- ODP Capacity Monitoring Summary --}}
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs xl:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Ringkasan kapasitas ODP</h2>
                    <p class="mt-1 text-sm text-slate-500">Klasifikasi kondisi ODP berdasarkan status ODP dan ketersediaan port fisik.</p>
                </div>
                <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-800">
                    Integrasi sementara
                </span>
            </div>

            @if ($stats['totalOdps'] === 0)
                <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada data ODP</p>
                    <p class="mt-1 text-sm text-slate-500">Ringkasan kapasitas tersedia, hampir penuh, penuh, dan maintenance akan muncul setelah data ODP dan port tersedia.</p>
                </div>
            @else
                <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50/60 p-4">
                        <p class="text-xs font-semibold text-emerald-800">ODP tersedia</p>
                        <p class="mt-2 text-2xl font-bold text-emerald-950">{{ $capacitySummary['available'] }}</p>
                        <p class="mt-1 text-[11px] text-emerald-700">Pemakaian &lt; 70%</p>
                    </div>
                    <div class="rounded-xl border border-amber-200 bg-amber-50/60 p-4">
                        <p class="text-xs font-semibold text-amber-800">ODP hampir penuh</p>
                        <p class="mt-2 text-2xl font-bold text-amber-950">{{ $capacitySummary['near_full'] }}</p>
                        <p class="mt-1 text-[11px] text-amber-700">Pemakaian ≥ 70%</p>
                    </div>
                    <div class="rounded-xl border border-rose-200 bg-rose-50/60 p-4">
                        <p class="text-xs font-semibold text-rose-800">ODP penuh</p>
                        <p class="mt-2 text-2xl font-bold text-rose-950">{{ $capacitySummary['full'] }}</p>
                        <p class="mt-1 text-[11px] text-rose-700">0 port available</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold text-slate-700">ODP maintenance</p>
                        <p class="mt-2 text-2xl font-bold text-slate-900">{{ $capacitySummary['maintenance'] }}</p>
                        <p class="mt-1 text-[11px] text-slate-500">Status maintenance</p>
                    </div>
                </div>

                @if ($capacitySummary['inactive'] > 0 || $capacitySummary['unconfigured'] > 0)
                    <div class="mt-3 flex flex-wrap gap-2 text-xs text-slate-600">
                        @if ($capacitySummary['inactive'] > 0)
                            <span class="rounded-full bg-slate-100 px-2.5 py-1">ODP nonaktif: <strong>{{ $capacitySummary['inactive'] }}</strong></span>
                        @endif
                        @if ($capacitySummary['unconfigured'] > 0)
                            <span class="rounded-full bg-slate-100 px-2.5 py-1">Belum memiliki port: <strong>{{ $capacitySummary['unconfigured'] }}</strong></span>
                        @endif
                    </div>
                @endif
            @endif

            {{-- Physical Port Summary --}}
            <div class="mt-5 border-t border-slate-100 pt-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status Port ODP ({{ $portSummary['total'] }} total port)</p>
                    <p class="text-xs text-slate-500">Port reserved &amp; damaged tidak dihitung sebagai port tersedia</p>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                    <div class="rounded-lg bg-slate-50 px-3 py-2">
                        <span class="text-xs text-slate-500">Available</span>
                        <p class="mt-0.5 text-sm font-bold text-emerald-700">{{ $portSummary['available'] }}</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 px-3 py-2">
                        <span class="text-xs text-slate-500">Occupied</span>
                        <p class="mt-0.5 text-sm font-bold text-sky-700">{{ $portSummary['occupied'] }}</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 px-3 py-2">
                        <span class="text-xs text-slate-500">Reserved</span>
                        <p class="mt-0.5 text-sm font-bold text-amber-700">{{ $portSummary['reserved'] }}</p>
                    </div>
                    <div class="rounded-lg bg-slate-50 px-3 py-2">
                        <span class="text-xs text-slate-500">Damaged</span>
                        <p class="mt-0.5 text-sm font-bold text-rose-700">{{ $portSummary['damaged'] }}</p>
                    </div>
                </div>
            </div>

            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-xs leading-5 text-slate-600">
                <strong class="font-semibold text-slate-800">Catatan Service Kapasitas:</strong>
                Perhitungan di atas menggunakan status port ODP (`available`, `occupied`, `reserved`, `damaged`). Ambang kapasitas terkonfigurasi, deteksi anomali pelanggan vs port, dan snapshot kapasitas historis akan disambungkan ke modul Service Kapasitas pada tahap berikutnya.
            </div>
        </article>

        {{-- Quick Actions --}}
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Akses cepat</h2>
            <p class="mt-1 text-sm text-slate-500">Pintasan sesuai peran dan modul yang sudah tersedia.</p>

            <div class="mt-5 space-y-2.5">
                @if ($capabilities['viewNetwork'])
                    <a href="{{ route('areas.index') }}" class="flex min-h-11 items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-slate-800 transition hover:border-sky-300 hover:bg-sky-50/60 hover:text-sky-900">
                        <span>Data wilayah</span>
                        <span class="text-xs font-medium text-sky-700">Buka &rarr;</span>
                    </a>
                    <a href="{{ route('olts.index') }}" class="flex min-h-11 items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-slate-800 transition hover:border-sky-300 hover:bg-sky-50/60 hover:text-sky-900">
                        <span>Data OLT</span>
                        <span class="text-xs font-medium text-sky-700">Buka &rarr;</span>
                    </a>
                    <a href="{{ route('pons.index') }}" class="flex min-h-11 items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-slate-800 transition hover:border-sky-300 hover:bg-sky-50/60 hover:text-sky-900">
                        <span>Data PON</span>
                        <span class="text-xs font-medium text-sky-700">Buka &rarr;</span>
                    </a>
                @endif

                @if ($capabilities['manageUsers'])
                    <a href="{{ route('users.index') }}" class="flex min-h-11 items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-slate-800 transition hover:border-sky-300 hover:bg-sky-50/60 hover:text-sky-900">
                        <span>Manajemen pengguna</span>
                        <span class="text-xs font-medium text-sky-700">Buka &rarr;</span>
                    </a>
                @endif

                @if ($capabilities['viewActivityLogs'])
                    <a href="{{ route('activity-logs.index') }}" class="flex min-h-11 items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-slate-800 transition hover:border-sky-300 hover:bg-sky-50/60 hover:text-sky-900">
                        <span>Riwayat aktivitas</span>
                        <span class="text-xs font-medium text-sky-700">Buka &rarr;</span>
                    </a>
                @endif

                <a href="{{ route('profile') }}" class="flex min-h-11 items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-semibold text-slate-800 transition hover:border-sky-300 hover:bg-sky-50/60 hover:text-sky-900">
                    <span>Profil &amp; keamanan akun</span>
                    <span class="text-xs font-medium text-sky-700">Buka &rarr;</span>
                </a>

                {{-- Planned Modules (No broken links) --}}
                <div class="pt-2">
                    <p class="mb-2 text-[11px] font-semibold uppercase tracking-wider text-slate-400">Modul tahap berikutnya</p>
                    <div class="space-y-2">
                        <div class="flex min-h-10 items-center justify-between rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-500" aria-disabled="true">
                            <span>Cari pelanggan</span>
                            <span class="rounded-md bg-slate-200/70 px-2 py-0.5 text-[11px] font-medium text-slate-600">Tahap 2</span>
                        </div>
                        <div class="flex min-h-10 items-center justify-between rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-500" aria-disabled="true">
                            <span>Cari ODP</span>
                            <span class="rounded-md bg-slate-200/70 px-2 py-0.5 text-[11px] font-medium text-slate-600">Tahap 2</span>
                        </div>
                        @if ($capabilities['viewNetwork'])
                            <div class="flex min-h-10 items-center justify-between rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-500" aria-disabled="true">
                                <span>Lihat peta jaringan</span>
                                <span class="rounded-md bg-slate-200/70 px-2 py-0.5 text-[11px] font-medium text-slate-600">Tahap 4</span>
                            </div>
                        @endif
                        @if ($capabilities['viewCapacity'])
                            <div class="flex min-h-10 items-center justify-between rounded-xl border border-dashed border-slate-200 bg-slate-50/70 px-3.5 py-2 text-sm text-slate-500" aria-disabled="true">
                                <span>Lihat ODP penuh</span>
                                <span class="rounded-md bg-slate-200/70 px-2 py-0.5 text-[11px] font-medium text-slate-600">Tahap 4</span>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </article>
    </div>

    {{-- Charts Section --}}
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        {{-- Customer Status Distribution --}}
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Distribusi status pelanggan</h2>
            <p class="mt-1 text-sm text-slate-500">Proporsi pelanggan aktif, terisolir, nonaktif, dan pending.</p>

            @if ($stats['totalCustomers'] === 0)
                <div class="mt-6 flex h-56 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada data pelanggan</p>
                    <p class="mt-1 text-xs text-slate-500">Grafik akan tampil otomatis setelah data pelanggan tersedia.</p>
                </div>
            @else
                <div class="mt-4 h-60" wire:key="chart-customers-{{ md5(json_encode($customerChartConfig)) }}">
                    <canvas
                        aria-label="Grafik distribusi status pelanggan"
                        data-chart-config='@json($customerChartConfig)'
                    ></canvas>
                </div>
            @endif
        </article>

        {{-- ODP Capacity Distribution --}}
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Distribusi kapasitas ODP</h2>
            <p class="mt-1 text-sm text-slate-500">Sebaran ODP tersedia, hampir penuh, penuh, dan maintenance.</p>

            @if ($stats['totalOdps'] === 0)
                <div class="mt-6 flex h-56 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada data ODP</p>
                    <p class="mt-1 text-xs text-slate-500">Grafik kondisi kapasitas akan tampil saat data ODP tersedia.</p>
                </div>
            @else
                <div class="mt-4 h-60" wire:key="chart-odp-{{ md5(json_encode($odpCapacityChartConfig)) }}">
                    <canvas
                        aria-label="Grafik distribusi kapasitas ODP"
                        data-chart-config='@json($odpCapacityChartConfig)'
                    ></canvas>
                </div>
            @endif
        </article>

        {{-- Customer Installation History --}}
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Statistik instalasi pelanggan</h2>
            <p class="mt-1 text-sm text-slate-500">Jumlah instalasi pelanggan berdasarkan tanggal pasang 6 bulan terakhir.</p>

            @if (! $installationTrend['hasData'])
                <div class="mt-6 flex h-56 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada data historis instalasi</p>
                    <p class="mt-1 text-xs text-slate-500">Statistik bulanan muncul jika data tanggal instalasi pelanggan tercatat.</p>
                </div>
            @else
                <div class="mt-4 h-60" wire:key="chart-installations-{{ md5(json_encode($installationChartConfig)) }}">
                    <canvas
                        aria-label="Grafik statistik instalasi pelanggan"
                        data-chart-config='@json($installationChartConfig)'
                    ></canvas>
                </div>
            @endif
        </article>
    </div>

    {{-- Role-Specific Panels --}}
    @if ($capabilities['viewActivityLogs'])
        {{-- Admin: Recent Activity Logs --}}
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Aktivitas terbaru</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Ringkasan {{ $recentActivities->count() }} aktivitas terakhir yang tercatat pada sistem.</p>
                </div>
                <a href="{{ route('activity-logs.index') }}" class="text-sm font-semibold text-sky-700 hover:text-sky-900">
                    Lihat semua &rarr;
                </a>
            </div>

            @if ($recentActivities->isEmpty())
                <div class="px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada aktivitas tercatat</p>
                    <p class="mt-1 text-sm text-slate-500">Log aktivitas login, perubahan profil, dan administrasi akan muncul di sini.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-6 py-3 font-semibold">Pengguna</th>
                                <th class="px-6 py-3 font-semibold">Aktivitas</th>
                                <th class="px-6 py-3 font-semibold">Modul</th>
                                <th class="px-6 py-3 font-semibold">Waktu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($recentActivities as $item)
                                <tr>
                                    <td class="whitespace-nowrap px-6 py-3.5 font-medium text-slate-900">{{ $item['user_name'] }}</td>
                                    <td class="px-6 py-3.5 text-slate-700">{{ $item['activity'] }}</td>
                                    <td class="whitespace-nowrap px-6 py-3.5">
                                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-700">{{ $item['module'] }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-3.5 text-slate-600">
                                        <span>{{ $item['time'] }}</span>
                                        <span class="ml-1.5 text-xs text-slate-400">({{ $item['relative_time'] }})</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </article>
    @elseif ($primaryRole === 'operator')
        {{-- Operator: Operational Network & Customer Summary --}}
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Ringkasan data jaringan &amp; pelanggan</h2>
            <p class="mt-1 text-sm text-slate-500">Rekap status layanan pelanggan dan kesiapan jaringan untuk operasional harian.</p>

            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                <div class="rounded-xl border border-slate-200 p-4">
                    <p class="text-xs font-medium text-slate-500">Pelanggan aktif</p>
                    <p class="mt-1.5 text-xl font-bold text-emerald-700">{{ $customerBreakdown['active'] }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 p-4">
                    <p class="text-xs font-medium text-slate-500">Pelanggan terisolir</p>
                    <p class="mt-1.5 text-xl font-bold text-amber-700">{{ $customerBreakdown['isolated'] }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 p-4">
                    <p class="text-xs font-medium text-slate-500">Pelanggan pending</p>
                    <p class="mt-1.5 text-xl font-bold text-sky-700">{{ $customerBreakdown['pending'] }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 p-4">
                    <p class="text-xs font-medium text-slate-500">Pelanggan nonaktif</p>
                    <p class="mt-1.5 text-xl font-bold text-slate-700">{{ $customerBreakdown['inactive'] }}</p>
                </div>
            </div>
        </article>
    @elseif ($primaryRole === 'teknisi' && $fieldSummary !== null)
        {{-- Technician: Field & Port Readiness --}}
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Informasi lapangan &amp; port ODP</h2>
            <p class="mt-1 text-sm text-slate-500">Ringkasan kesiapan lokasi ODP, catatan teknis, dan dokumentasi foto lapangan.</p>

            <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                <div class="rounded-xl border border-slate-200 p-4">
                    <p class="text-xs font-medium text-slate-500">ODP belum memiliki koordinat GPS</p>
                    <p class="mt-1.5 text-xl font-bold text-slate-900">{{ $fieldSummary['odpsWithoutCoordinates'] }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 p-4">
                    <p class="text-xs font-medium text-slate-500">Catatan kondisi ODP</p>
                    <p class="mt-1.5 text-xl font-bold text-slate-900">{{ $fieldSummary['odpNotesCount'] }}</p>
                </div>
                <div class="rounded-xl border border-slate-200 p-4">
                    <p class="text-xs font-medium text-slate-500">Foto dokumentasi ODP</p>
                    <p class="mt-1.5 text-xl font-bold text-slate-900">{{ $fieldSummary['odpPhotosCount'] }}</p>
                </div>
            </div>
        </article>
    @endif
</section>

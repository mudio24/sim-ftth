@php
    $roleMeta = match ($primaryRole) {
        'admin' => [
            'eyebrow' => 'NOC Command Center · Infrastruktur & Sistem',
            'description' => 'Pantau keseluruhan jaringan FTTH, kesehatan optik, kapasitas ODP, pelanggan, dan aktivitas pengguna secara terpadu.',
            'bannerTitle' => 'Mode Administrator',
            'bannerText' => 'Menampilkan statistik keseluruhan, monitoring kapasitas jaringan, riwayat aktivitas pengguna, dan akses manajemen pengguna.',
        ],
        'operator' => [
            'eyebrow' => 'NOC Operasional · FTTH Network',
            'description' => 'Pantau statistik operasional jaringan, status pelanggan, redaman, dan ketersediaan kapasitas ODP.',
            'bannerTitle' => 'Mode Operator',
            'bannerText' => 'Menampilkan statistik operasional, ringkasan data jaringan, status pelanggan, serta monitoring kapasitas ODP.',
        ],
        'teknisi' => [
            'eyebrow' => 'NOC Lapangan · ODP & Port',
            'description' => 'Pantau kondisi ODP, ketersediaan port fisik, koordinat GPS, dan kesiapan informasi lapangan.',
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

    $totalPorts = max(0, (int) $portSummary['total']);
    $usedPct = $totalPorts > 0 ? round(($portSummary['occupied'] / $totalPorts) * 100, 1) : 0;
    $reservedPct = $totalPorts > 0 ? round(($portSummary['reserved'] / $totalPorts) * 100, 1) : 0;
    $damagedPct = $totalPorts > 0 ? round(($portSummary['damaged'] / $totalPorts) * 100, 1) : 0;
    $availablePct = $totalPorts > 0 ? max(0, round(100 - $usedPct - $reservedPct - $damagedPct, 1)) : 0;

    $statCards = [
        [
            'label' => 'Total wilayah',
            'value' => $stats['totalAreas'],
            'hint' => 'Wilayah layanan terdaftar',
            'style' => 'stripe-blue',
            'url' => $capabilities['viewNetwork'] ? route('areas.index') : null,
            'tag' => $stats['totalAreas'] > 0 ? 'NOMINAL' : 'KOSONG',
        ],
        [
            'label' => 'Total OLT',
            'value' => $stats['totalOlts'],
            'hint' => 'Perangkat OLT terdaftar',
            'style' => 'stripe-blue',
            'url' => $capabilities['viewNetwork'] ? route('olts.index') : null,
            'tag' => $stats['totalOlts'] > 0 ? 'AKTIF' : 'KOSONG',
        ],
        [
            'label' => 'Total PON',
            'value' => $stats['totalPons'],
            'hint' => 'Port PON aktif & terdaftar',
            'style' => 'stripe-blue',
            'url' => $capabilities['viewNetwork'] ? route('pons.index') : null,
            'tag' => $stats['totalPons'] > 0 ? 'ONLINE' : 'KOSONG',
        ],
        [
            'label' => 'Total ODP',
            'value' => $stats['totalOdps'],
            'hint' => $splitterOdpsCount > 0 ? "{$splitterOdpsCount} memakai splitter tambahan" : 'Titik distribusi ODP',
            'style' => 'stripe-blue',
            'url' => $capabilities['viewNetwork'] ? route('odps.index') : null,
            'tag' => $stats['totalOdps'] > 0 ? 'TERPETA' : 'KOSONG',
        ],
        [
            'label' => 'Total pelanggan',
            'value' => $stats['totalCustomers'],
            'hint' => 'Semua status koneksi',
            'style' => 'stripe-mixed',
            'url' => $capabilities['viewNetwork'] ? route('customers.index') : null,
            'tag' => $stats['totalCustomers'] > 0 ? 'TERDATA' : 'KOSONG',
        ],
        [
            'label' => 'Pelanggan aktif',
            'value' => $stats['activeCustomers'],
            'hint' => 'Koneksi status aktif',
            'style' => 'solid-blue',
            'url' => $capabilities['viewNetwork'] ? route('customers.index', ['status' => 'active']) : null,
            'tag' => $stats['activeCustomers'] > 0 ? 'CONNECTED' : 'KOSONG',
        ],
        [
            'label' => 'ODP penuh',
            'value' => $stats['fullOdps'],
            'hint' => '0 port available tersisa',
            'style' => $stats['fullOdps'] > 0 ? 'solid-amber' : 'stripe-amber',
            'url' => $capabilities['viewNetwork'] ? route('odps.index', ['capacity' => 'full']) : null,
            'tag' => $stats['fullOdps'] > 0 ? 'KRITIS' : 'AMAN',
        ],
        [
            'label' => 'ODP hampir penuh',
            'value' => $stats['nearFullOdps'],
            'hint' => 'Pemakaian ≥ '.($nearFullThreshold ?? 70).'%',
            'style' => 'stripe-amber',
            'url' => $capabilities['viewNetwork'] ? route('odps.index', ['capacity' => 'near_full']) : null,
            'tag' => $stats['nearFullOdps'] > 0 ? 'WARNING' : 'AMAN',
        ],
    ];

    $customerChartConfig = [
        'type' => 'doughnut',
        'centerValue' => number_format($stats['totalCustomers'], 0, ',', '.'),
        'centerLabel' => 'Pelanggan',
        'data' => [
            'labels' => ['Aktif', 'Terisolir', 'Nonaktif', 'Pending'],
            'datasets' => [[
                'data' => [
                    $customerBreakdown['active'],
                    $customerBreakdown['isolated'],
                    $customerBreakdown['inactive'],
                    $customerBreakdown['pending'],
                ],
                'backgroundColor' => ['#0ea5e9', '#f59e0b', '#64748b', '#2563eb'],
                'borderWidth' => 0,
                'hoverOffset' => 6,
            ]],
        ],
        'options' => [
            'cutout' => '68%',
        ],
    ];

    $odpCapacityChartConfig = [
        'type' => 'doughnut',
        'centerValue' => number_format($stats['totalOdps'], 0, ',', '.'),
        'centerLabel' => 'Titik ODP',
        'data' => [
            'labels' => ['Tersedia', 'Hampir penuh', 'Penuh', 'Maintenance'],
            'datasets' => [[
                'data' => [
                    $capacitySummary['available'],
                    $capacitySummary['near_full'],
                    $capacitySummary['full'],
                    $capacitySummary['maintenance'],
                ],
                'backgroundColor' => ['#06b6d4', '#facc15', '#f97316', '#64748b'],
                'borderWidth' => 0,
                'hoverOffset' => 6,
            ]],
        ],
        'options' => [
            'cutout' => '68%',
        ],
    ];

    $areaChartConfig = [
        'type' => 'bar',
        'gradient' => 'blue',
        'data' => [
            'labels' => array_column($areaDistribution, 'label'),
            'datasets' => [[
                'label' => 'Pelanggan',
                'data' => array_column($areaDistribution, 'count'),
                'borderRadius' => 8,
                'maxBarThickness' => 38,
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

    $installationChartConfig = [
        'type' => 'bar',
        'gradient' => 'amber',
        'data' => [
            'labels' => $installationTrend['labels'],
            'datasets' => [[
                'label' => 'Instalasi',
                'data' => $installationTrend['counts'],
                'borderRadius' => 8,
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

    $optMeasured = max(0, (int) $opticalHealth['measured_total']);
    $optOkPct = $optMeasured > 0 ? round(($opticalHealth['optimal'] / $optMeasured) * 100, 1) : 0;
    $optWarnPct = $optMeasured > 0 ? round(($opticalHealth['warning'] / $optMeasured) * 100, 1) : 0;
    $optCritPct = $optMeasured > 0 ? round(($opticalHealth['critical'] / $optMeasured) * 100, 1) : 0;
    $rxOptMinLabel = $rxOptimalMin ?? -24;
    $rxCritLabel = $rxCriticalThreshold ?? -27;
    $pollSeconds = max(30, (int) ($refreshSeconds ?? 60));
@endphp

<section class="space-y-6" @if ($autoRefresh) wire:poll.{{ $pollSeconds }}s="refreshDashboard" @endif>
    <x-page-header
        :eyebrow="$roleMeta['eyebrow']"
        title="Dashboard"
        :description="$roleMeta['description']"
        :breadcrumbs="[['label' => 'Dashboard']]"
    >
        <x-slot:actions>
            <button
                type="button"
                wire:click="toggleAutoRefresh"
                class="inline-flex min-h-10 items-center gap-2 rounded-xl border px-3 py-2 text-xs font-bold transition {{ $autoRefresh ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300' : 'border-slate-300 bg-white text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400' }}"
                title="Aktifkan atau jeda pembaruan otomatis tiap {{ $pollSeconds }} detik"
            >
                <span class="h-2 w-2 rounded-full {{ $autoRefresh ? 'bg-emerald-500 animate-pulse' : 'bg-slate-400' }}"></span>
                <span>{{ $autoRefresh ? "Auto-Live {$pollSeconds}d" : 'Jeda Live' }}</span>
            </button>
            <span class="hidden font-mono text-[11px] tabular-nums text-slate-500 dark:text-slate-400 sm:inline">
                Sync: {{ $lastRefreshedAt }}
            </span>
            <button
                type="button"
                wire:click="refreshDashboard"
                wire:loading.attr="disabled"
                class="noc-box-blue inline-flex min-h-10 items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition hover:brightness-110 disabled:opacity-60"
            >
                <svg class="h-4 w-4" wire:loading.class="animate-spin" wire:target="refreshDashboard" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h5M20 20v-5h-5M5.6 18.4A9 9 0 0 0 20 12M18.4 5.6A9 9 0 0 0 4 12" />
                </svg>
                <span>Muat ulang</span>
            </button>
        </x-slot:actions>
    </x-page-header>

    {{-- Error State --}}
    @if ($loadError)
        <div role="alert" class="rounded-2xl border border-rose-300 bg-rose-50 px-5 py-4 text-sm text-rose-800 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-200">
            <p class="font-semibold">Terjadi kendala saat memuat data</p>
            <p class="mt-1">{{ $loadError }}</p>
        </div>
    @endif

    {{-- Loading Indicator --}}
    <div wire:loading.delay wire:target="refreshDashboard" class="noc-box-blue rounded-2xl px-4 py-3 text-xs font-semibold">
        Memperbarui telemetri dashboard dari database...
    </div>

    {{-- Hero Role Context Banner --}}
    <div class="noc-card relative overflow-hidden p-5 sm:p-6">
        <div class="noc-stripe-mixed pointer-events-none absolute inset-x-0 top-0 h-1"></div>
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="noc-box-amber inline-flex items-center rounded-full px-3 py-0.5 text-[11px] font-extrabold uppercase tracking-wide">
                        {{ $primaryRole }}
                    </span>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $roleMeta['bannerTitle'] }}</h2>
                </div>
                <p class="mt-1.5 max-w-3xl text-sm text-slate-600 dark:text-slate-300">{{ $roleMeta['bannerText'] }}</p>
            </div>
            @if ($capabilities['manageUsers'] && $userSummary !== null)
                <div class="noc-box-blue flex shrink-0 items-center gap-4 rounded-2xl px-4 py-3">
                    <div>
                        <p class="text-[10px] font-bold uppercase tracking-wider text-sky-100">Pengguna aktif</p>
                        <p class="mt-0.5 font-mono text-xl font-extrabold tabular-nums">
                            {{ $userSummary['active'] }}<span class="text-xs font-semibold text-sky-100"> / {{ $userSummary['total'] }}</span>
                        </p>
                    </div>
                    <a href="{{ route('users.index') }}" class="inline-flex min-h-9 items-center rounded-xl bg-white/20 px-3 py-1.5 text-xs font-bold text-white backdrop-blur transition hover:bg-white/30">
                        Kelola pengguna
                    </a>
                </div>
            @elseif ($capabilities['viewNetwork'])
                <a href="{{ route('odps.map') }}" class="noc-box-blue inline-flex min-h-10 shrink-0 items-center justify-center gap-2 rounded-xl px-4 py-2 text-xs font-bold transition hover:brightness-110">
                    <span>Buka Peta NOC</span>
                    <span>&rarr;</span>
                </a>
            @endif
        </div>
    </div>

    {{-- Empty Database Notice --}}
    @if (! $hasInfrastructureData)
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-5 dark:border-slate-700 dark:bg-slate-900/60">
            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-white">Belum ada data jaringan maupun pelanggan</h2>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                        Seluruh metrik saat ini menampilkan angka <span class="font-semibold text-slate-900 dark:text-white">0</span> karena belum ada data infrastruktur atau pelanggan di database.
                    </p>
                </div>
                <span class="inline-flex w-fit rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-300">Database kosong</span>
            </div>
        </div>
    @endif

    {{-- 8 Core NOC Statistics Cards (Blue-Cyan & Orange-Yellow Gradient Combination) --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ($statCards as $card)
            @php
                $isSolid = in_array($card['style'], ['solid-blue', 'solid-amber'], true);
                $cardClasses = match ($card['style']) {
                    'solid-blue' => 'noc-box-blue rounded-2xl transition hover:-translate-y-0.5 hover:brightness-105',
                    'solid-amber' => 'noc-box-amber rounded-2xl transition hover:-translate-y-0.5 hover:brightness-105',
                    default => 'noc-card overflow-hidden transition hover:-translate-y-0.5 hover:border-sky-400/70 dark:hover:border-cyan-500/50',
                };
                $stripeClass = match ($card['style']) {
                    'stripe-amber' => 'noc-stripe-amber',
                    'stripe-mixed' => 'noc-stripe-mixed',
                    default => 'noc-stripe-blue',
                };
                $badgeClasses = match ($card['style']) {
                    'solid-blue' => 'bg-white/20 text-white',
                    'solid-amber' => 'bg-slate-950/15 text-slate-950',
                    'stripe-amber' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/20 dark:text-amber-300',
                    default => 'bg-sky-50 text-sky-700 dark:bg-sky-500/15 dark:text-cyan-300',
                };
            @endphp
            @if ($card['url'])
                <a href="{{ $card['url'] }}" class="group block {{ $cardClasses }}">
            @else
                <article class="{{ $cardClasses }}">
            @endif
                @if (! $isSolid)
                    <div class="{{ $stripeClass }} h-1 w-full"></div>
                @endif
                <div class="p-5">
                    <div class="flex items-start justify-between gap-2">
                        <p class="text-xs font-bold uppercase tracking-wider {{ $card['style'] === 'solid-blue' ? 'text-sky-100' : ($card['style'] === 'solid-amber' ? 'text-slate-900/80' : 'text-slate-500 dark:text-slate-400') }}">
                            {{ $card['label'] }}
                        </p>
                        <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold tracking-wider {{ $badgeClasses }}">
                            {{ $card['tag'] }}
                        </span>
                    </div>
                    <p class="mt-3 font-mono text-3xl font-extrabold tracking-tight tabular-nums {{ $card['style'] === 'solid-blue' ? 'text-white' : ($card['style'] === 'solid-amber' ? 'text-slate-950' : 'text-slate-900 dark:text-white') }}">
                        {{ number_format($card['value'], 0, ',', '.') }}
                    </p>
                    <p class="mt-1.5 text-xs {{ $card['style'] === 'solid-blue' ? 'text-sky-100/90' : ($card['style'] === 'solid-amber' ? 'text-slate-900/75 font-medium' : 'text-slate-500 dark:text-slate-400') }}">
                        {{ $card['hint'] }}
                    </p>
                </div>
            @if ($card['url'])
                </a>
            @else
                </article>
            @endif
        @endforeach
    </div>

    {{-- Capacity Monitoring, Optical Health & Quick Actions --}}
    <div class="grid grid-cols-1 items-start gap-6 xl:grid-cols-3">
        {{-- ODP Capacity & Optical Health Panel --}}
        <article class="noc-card overflow-hidden xl:col-span-2">
            <div class="noc-stripe-mixed h-1 w-full"></div>
            <div class="p-6">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Ringkasan kapasitas ODP</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Klasifikasi kondisi ODP berdasarkan status ODP, port fisik, dan ambang batas beban.</p>
                    </div>
                    <span class="noc-box-blue rounded-full px-3 py-1 font-mono text-[11px] font-bold">
                        OdpCapacityService
                    </span>
                </div>

                @if ($stats['totalOdps'] === 0)
                    <div class="mt-6 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center dark:border-slate-700 dark:bg-slate-950/40">
                        <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Belum ada data ODP</p>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Ringkasan kapasitas tersedia, hampir penuh, penuh, dan maintenance akan muncul setelah data ODP dan port tersedia.</p>
                    </div>
                @else
                    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <a href="{{ route('odps.index', ['capacity' => 'available']) }}" wire:navigate class="rounded-2xl border border-cyan-200 bg-gradient-to-br from-blue-50 to-cyan-50 p-4 transition hover:border-cyan-400 dark:border-cyan-500/30 dark:from-blue-600/20 dark:to-cyan-500/15">
                            <p class="text-xs font-bold text-blue-800 dark:text-cyan-300">ODP tersedia</p>
                            <p class="mt-2 font-mono text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white">{{ $capacitySummary['available'] }}</p>
                            <p class="mt-1 text-[11px] text-blue-700/80 dark:text-cyan-200/75">Pemakaian &lt; {{ $nearFullThreshold ?? 70 }}%</p>
                        </a>
                        <a href="{{ route('odps.index', ['capacity' => 'near_full']) }}" wire:navigate class="rounded-2xl border border-amber-300 bg-gradient-to-br from-orange-50 to-yellow-50 p-4 transition hover:border-orange-400 dark:border-amber-400/35 dark:from-orange-500/20 dark:to-yellow-400/15">
                            <p class="text-xs font-bold text-orange-800 dark:text-amber-300">ODP hampir penuh</p>
                            <p class="mt-2 font-mono text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white">{{ $capacitySummary['near_full'] }}</p>
                            <p class="mt-1 text-[11px] text-orange-700/80 dark:text-amber-200/75">Pemakaian ≥ {{ $nearFullThreshold ?? 70 }}%</p>
                        </a>
                        <a href="{{ route('odps.index', ['capacity' => 'full']) }}" wire:navigate class="noc-box-amber rounded-2xl p-4 transition hover:brightness-105">
                            <p class="text-xs font-extrabold text-slate-950">ODP penuh</p>
                            <p class="mt-2 font-mono text-2xl font-extrabold tabular-nums text-slate-950">{{ $capacitySummary['full'] }}</p>
                            <p class="mt-1 text-[11px] font-semibold text-slate-900/80">0 port available</p>
                        </a>
                        <a href="{{ route('odps.index', ['capacity' => 'maintenance']) }}" wire:navigate class="rounded-2xl border border-slate-200 bg-slate-50 p-4 transition hover:border-slate-400 dark:border-slate-700 dark:bg-slate-800/70">
                            <p class="text-xs font-bold text-slate-700 dark:text-slate-300">ODP maintenance</p>
                            <p class="mt-2 font-mono text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white">{{ $capacitySummary['maintenance'] }}</p>
                            <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">Status maintenance</p>
                        </a>
                    </div>

                    @if ($capacitySummary['inactive'] > 0 || $capacitySummary['unconfigured'] > 0 || $splitterOdpsCount > 0)
                        <div class="mt-3 flex flex-wrap gap-2 text-xs text-slate-600 dark:text-slate-300">
                            @if ($splitterOdpsCount > 0)
                                <span class="noc-box-orange rounded-full px-3 py-1 font-semibold">Splitter tambahan: <strong class="font-mono">{{ $splitterOdpsCount }}</strong> ODP</span>
                            @endif
                            @if ($capacitySummary['inactive'] > 0)
                                <span class="rounded-full bg-slate-100 px-3 py-1 dark:bg-slate-800">ODP nonaktif: <strong class="font-mono">{{ $capacitySummary['inactive'] }}</strong></span>
                            @endif
                            @if ($capacitySummary['unconfigured'] > 0)
                                <span class="rounded-full bg-slate-100 px-3 py-1 dark:bg-slate-800">Belum memiliki port: <strong class="font-mono">{{ $capacitySummary['unconfigured'] }}</strong></span>
                            @endif
                        </div>
                    @endif
                @endif

                {{-- Multi-segment Physical Port Utilization Bar --}}
                <div class="mt-6 border-t border-slate-100 pt-5 dark:border-slate-800">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                            Utilitas Port ODP (<span class="font-mono">{{ number_format($portSummary['total'], 0, ',', '.') }}</span> total port)
                        </p>
                        <p class="font-mono text-xs font-bold text-sky-700 dark:text-cyan-400">{{ $usedPct }}% terpakai</p>
                    </div>
                    <div class="mt-2.5 flex h-3 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                        @if ($totalPorts > 0)
                            <div class="bg-gradient-to-r from-blue-600 to-cyan-400 transition-all" style="width: {{ $usedPct }}%" title="Terpakai: {{ $portSummary['occupied'] }} ({{ $usedPct }}%)"></div>
                            <div class="bg-gradient-to-r from-orange-500 to-yellow-400 transition-all" style="width: {{ $reservedPct }}%" title="Cadangan: {{ $portSummary['reserved'] }} ({{ $reservedPct }}%)"></div>
                            <div class="bg-rose-500 transition-all" style="width: {{ $damagedPct }}%" title="Rusak: {{ $portSummary['damaged'] }} ({{ $damagedPct }}%)"></div>
                            <div class="bg-emerald-400/70 dark:bg-emerald-500/40 transition-all" style="width: {{ $availablePct }}%" title="Tersedia: {{ $portSummary['available'] }} ({{ $availablePct }}%)"></div>
                        @endif
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-950/60">
                            <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Tersedia</span>
                            <p class="mt-0.5 font-mono text-sm font-bold tabular-nums text-emerald-700 dark:text-emerald-400">{{ number_format($portSummary['available'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-950/60">
                            <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Terpakai</span>
                            <p class="mt-0.5 font-mono text-sm font-bold tabular-nums text-blue-700 dark:text-cyan-400">{{ number_format($portSummary['occupied'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-950/60">
                            <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Cadangan</span>
                            <p class="mt-0.5 font-mono text-sm font-bold tabular-nums text-orange-600 dark:text-amber-400">{{ number_format($portSummary['reserved'], 0, ',', '.') }}</p>
                        </div>
                        <div class="rounded-xl bg-slate-50 px-3 py-2 dark:bg-slate-950/60">
                            <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400">Rusak</span>
                            <p class="mt-0.5 font-mono text-sm font-bold tabular-nums text-rose-600 dark:text-rose-400">{{ number_format($portSummary['damaged'], 0, ',', '.') }}</p>
                        </div>
                    </div>
                </div>

                {{-- Optical Signal Health Strip --}}
                <div class="mt-5 border-t border-slate-100 pt-5 dark:border-slate-800">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Kesehatan Redaman Optik (RX ONU)</p>
                        <p class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ number_format($opticalHealth['measured_total'], 0, ',', '.') }} terukur</p>
                    </div>
                    <div class="mt-3 grid grid-cols-2 gap-2.5 sm:grid-cols-4">
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2.5 dark:border-emerald-500/30 dark:bg-emerald-500/10">
                            <p class="text-[11px] font-semibold text-emerald-800 dark:text-emerald-300">Optimal (&ge; {{ $rxOptMinLabel }})</p>
                            <p class="mt-0.5 font-mono text-base font-extrabold tabular-nums text-emerald-900 dark:text-emerald-200">{{ number_format($opticalHealth['optimal'], 0, ',', '.') }}</p>
                            @if ($optMeasured > 0)
                                <p class="font-mono text-[10px] text-emerald-700/80 dark:text-emerald-300/70">{{ $optOkPct }}%</p>
                            @endif
                        </div>
                        <div class="rounded-xl border border-amber-300 bg-amber-50/80 px-3 py-2.5 dark:border-amber-400/35 dark:bg-amber-500/10">
                            <p class="text-[11px] font-semibold text-amber-800 dark:text-amber-300">Warning ({{ $rxOptMinLabel }}..{{ $rxCritLabel }})</p>
                            <p class="mt-0.5 font-mono text-base font-extrabold tabular-nums text-amber-900 dark:text-amber-200">{{ number_format($opticalHealth['warning'], 0, ',', '.') }}</p>
                            @if ($optMeasured > 0)
                                <p class="font-mono text-[10px] text-amber-700/80 dark:text-amber-300/70">{{ $optWarnPct }}%</p>
                            @endif
                        </div>
                        <div class="rounded-xl border border-rose-200 bg-rose-50/80 px-3 py-2.5 dark:border-rose-500/35 dark:bg-rose-500/10">
                            <p class="text-[11px] font-semibold text-rose-800 dark:text-rose-300">Kritis (&lt; {{ $rxCritLabel }} dBm)</p>
                            <p class="mt-0.5 font-mono text-base font-extrabold tabular-nums text-rose-900 dark:text-rose-200">{{ number_format($opticalHealth['critical'], 0, ',', '.') }}</p>
                            @if ($optMeasured > 0)
                                <p class="font-mono text-[10px] text-rose-700/80 dark:text-rose-300/70">{{ $optCritPct }}%</p>
                            @endif
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2.5 dark:border-slate-700 dark:bg-slate-950/60">
                            <p class="text-[11px] font-semibold text-slate-600 dark:text-slate-400">Belum terukur</p>
                            <p class="mt-0.5 font-mono text-base font-extrabold tabular-nums text-slate-800 dark:text-slate-200">{{ number_format($opticalHealth['unmeasured'], 0, ',', '.') }}</p>
                            <p class="font-mono text-[10px] text-slate-500">dBm kosong</p>
                        </div>
                    </div>
                </div>
            </div>
        </article>

        {{-- Quick Actions --}}
        <article class="noc-card overflow-hidden">
            <div class="noc-stripe-amber h-1 w-full"></div>
            <div class="p-6">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Akses cepat</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Pintasan operasional sesuai hak akses akun.</p>

                <div class="mt-5 space-y-2.5">
                    @if ($capabilities['viewNetwork'])
                        <a href="{{ route('odps.map') }}" class="noc-box-blue flex min-h-11 items-center justify-between rounded-xl px-4 py-2.5 text-sm font-bold transition hover:brightness-110">
                            <span>Lihat peta jaringan</span>
                            <span class="text-xs">&rarr;</span>
                        </a>
                        <a href="{{ route('customers.index') }}" class="noc-box-amber flex min-h-11 items-center justify-between rounded-xl px-4 py-2.5 text-sm font-extrabold transition hover:brightness-105">
                            <span>Cari pelanggan</span>
                            <span class="text-xs">&rarr;</span>
                        </a>
                        <div class="grid grid-cols-2 gap-2 pt-1">
                            <a href="{{ route('areas.index') }}" class="flex min-h-10 items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-800 transition hover:border-sky-400 hover:bg-sky-50 dark:border-slate-700/80 dark:bg-slate-950/60 dark:text-slate-200 dark:hover:border-cyan-400/60">
                                <span>Data wilayah</span>
                                <span class="text-sky-600 dark:text-cyan-400">&rarr;</span>
                            </a>
                            <a href="{{ route('olts.index') }}" class="flex min-h-10 items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-800 transition hover:border-sky-400 hover:bg-sky-50 dark:border-slate-700/80 dark:bg-slate-950/60 dark:text-slate-200 dark:hover:border-cyan-400/60">
                                <span>Data OLT</span>
                                <span class="text-sky-600 dark:text-cyan-400">&rarr;</span>
                            </a>
                            <a href="{{ route('pons.index') }}" class="flex min-h-10 items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-800 transition hover:border-sky-400 hover:bg-sky-50 dark:border-slate-700/80 dark:bg-slate-950/60 dark:text-slate-200 dark:hover:border-cyan-400/60">
                                <span>Data PON</span>
                                <span class="text-sky-600 dark:text-cyan-400">&rarr;</span>
                            </a>
                            <a href="{{ route('odps.index') }}" class="flex min-h-10 items-center justify-between rounded-xl border border-slate-200 bg-slate-50 px-3 text-xs font-semibold text-slate-800 transition hover:border-amber-400 hover:bg-amber-50 dark:border-slate-700/80 dark:bg-slate-950/60 dark:text-slate-200 dark:hover:border-amber-400/60">
                                <span>Data ODP</span>
                                <span class="text-orange-600 dark:text-amber-400">&rarr;</span>
                            </a>
                        </div>
                    @endif

                    @if ($capabilities['manageUsers'])
                        <a href="{{ route('users.index') }}" class="flex min-h-10 items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold text-slate-800 transition hover:border-sky-400 hover:bg-sky-50/60 dark:border-slate-700/80 dark:text-slate-200 dark:hover:bg-slate-800/70">
                            <span>Manajemen pengguna</span>
                            <span class="text-xs text-sky-600 dark:text-cyan-400">Buka &rarr;</span>
                        </a>
                    @endif

                    @if ($capabilities['viewActivityLogs'])
                        <a href="{{ route('activity-logs.index') }}" class="flex min-h-10 items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold text-slate-800 transition hover:border-sky-400 hover:bg-sky-50/60 dark:border-slate-700/80 dark:text-slate-200 dark:hover:bg-slate-800/70">
                            <span>Riwayat aktivitas</span>
                            <span class="text-xs text-sky-600 dark:text-cyan-400">Buka &rarr;</span>
                        </a>
                    @endif

                    <a href="{{ route('profile') }}" class="flex min-h-10 items-center justify-between rounded-xl border border-slate-200 px-3.5 py-2 text-sm font-semibold text-slate-800 transition hover:border-sky-400 hover:bg-sky-50/60 dark:border-slate-700/80 dark:text-slate-200 dark:hover:bg-slate-800/70">
                        <span>Profil &amp; keamanan akun</span>
                        <span class="text-xs text-sky-600 dark:text-cyan-400">Buka &rarr;</span>
                    </a>

                    @if ($capabilities['viewCapacity'])
                        <a href="{{ route('odps.index', ['capacity' => 'full']) }}" wire:navigate class="flex min-h-10 items-center justify-between rounded-xl border border-amber-300/80 bg-amber-50/70 px-3.5 py-2 text-sm font-semibold text-orange-800 transition hover:bg-amber-100 dark:border-amber-500/35 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20">
                            <span>Lihat ODP penuh</span>
                            <span class="font-mono text-xs font-bold">{{ $stats['fullOdps'] }}</span>
                        </a>
                    @endif
                </div>
            </div>
        </article>
    </div>

    {{-- Priority ODP Watchlist (Full & Nearly Full) --}}
    @if ($priorityOdps->isNotEmpty())
        <article class="noc-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200/80 px-6 py-4 dark:border-slate-800">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Watchlist ODP prioritas tinggi</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">ODP penuh &amp; hampir penuh yang perlu evaluasi slot atau penambahan splitter.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 text-xs font-bold">
                    <a href="{{ route('odps.index', ['capacity' => 'full']) }}" wire:navigate class="text-sky-700 hover:underline">
                        Lihat daftar penuh &rarr;
                    </a>
                    <a href="{{ route('odps.map', ['capacityFilter' => 'full']) }}" wire:navigate class="text-orange-600 hover:text-orange-700 dark:text-amber-400">
                        Lihat di peta &rarr;
                    </a>
                </div>
            </div>
            <div class="grid grid-cols-1 gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($priorityOdps as $item)
                    <a href="{{ $item['ports_url'] }}" class="group rounded-2xl border border-slate-200 bg-slate-50/70 p-4 transition hover:border-orange-400 dark:border-slate-800 dark:bg-slate-950/60 dark:hover:border-amber-400/60">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-slate-900 group-hover:text-sky-700 dark:text-white dark:group-hover:text-cyan-400">{{ $item['name'] }}</p>
                                <p class="mt-0.5 font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $item['code'] }} · {{ $item['area_code'] }}</p>
                            </div>
                            <span class="shrink-0 rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $item['classification'] === 'full' ? 'noc-box-orange' : 'noc-box-amber' }}">
                                {{ $item['utilization'] }}%
                            </span>
                        </div>
                        <div class="mt-3 h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-800">
                            <div class="h-full rounded-full {{ $item['classification'] === 'full' ? 'bg-gradient-to-r from-orange-600 to-rose-500' : 'bg-gradient-to-r from-orange-500 to-yellow-400' }}" style="width: {{ min(100, $item['utilization']) }}%"></div>
                        </div>
                        <div class="mt-2.5 flex items-center justify-between gap-2 text-[11px] text-slate-600 dark:text-slate-400">
                            <span class="font-mono">Sisa: <strong>{{ $item['available_ports'] }}</strong>/{{ $item['total_ports'] }} port</span>
                            @if ($item['has_splitter'])
                                <span class="rounded bg-amber-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-amber-800 dark:bg-amber-500/20 dark:text-amber-300">Splitter {{ $item['splitter_ratio'] ?? '' }}</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            </div>
        </article>
    @endif

    {{-- Charts Grid --}}
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2 xl:grid-cols-4">
        {{-- Customer Status Distribution --}}
        <article class="noc-card p-5">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Distribusi status pelanggan</h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Proporsi aktif, terisolir, nonaktif, dan pending.</p>

            @if ($stats['totalCustomers'] === 0)
                <div class="mt-5 flex h-56 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 text-center dark:border-slate-700 dark:bg-slate-950/40">
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Belum ada data pelanggan</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Grafik akan tampil otomatis setelah data pelanggan tersedia.</p>
                </div>
            @else
                <div class="mt-4 h-56" wire:key="chart-customers-{{ md5(json_encode($customerChartConfig)) }}">
                    <canvas aria-label="Grafik distribusi status pelanggan" data-chart-config='@json($customerChartConfig)'></canvas>
                </div>
            @endif
        </article>

        {{-- ODP Capacity Distribution --}}
        <article class="noc-card p-5">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Distribusi kapasitas ODP</h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Sebaran tersedia, hampir penuh, penuh, dan maintenance.</p>

            @if ($stats['totalOdps'] === 0)
                <div class="mt-5 flex h-56 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 text-center dark:border-slate-700 dark:bg-slate-950/40">
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Belum ada data ODP</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Grafik kondisi kapasitas akan tampil saat data ODP tersedia.</p>
                </div>
            @else
                <div class="mt-4 h-56" wire:key="chart-odp-{{ md5(json_encode($odpCapacityChartConfig)) }}">
                    <canvas aria-label="Grafik distribusi kapasitas ODP" data-chart-config='@json($odpCapacityChartConfig)'></canvas>
                </div>
            @endif
        </article>

        {{-- Customer Count by Area --}}
        <article class="noc-card p-5">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Sebaran pelanggan per wilayah</h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Distribusi pelanggan aktif &amp; terdaftar berdasarkan wilayah.</p>

            @if (count($areaDistribution) === 0)
                <div class="mt-5 flex h-56 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 text-center dark:border-slate-700 dark:bg-slate-950/40">
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Belum ada sebaran wilayah</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Grafik tampil setelah pelanggan terhubung ke wilayah.</p>
                </div>
            @else
                <div class="mt-4 h-56" wire:key="chart-areas-{{ md5(json_encode($areaChartConfig)) }}">
                    <canvas aria-label="Grafik sebaran pelanggan per wilayah" data-chart-config='@json($areaChartConfig)'></canvas>
                </div>
            @endif
        </article>

        {{-- Customer Installation History --}}
        <article class="noc-card p-5">
            <h2 class="text-sm font-bold text-slate-900 dark:text-white">Statistik instalasi pelanggan</h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Instalasi berdasarkan tanggal pasang 6 bulan terakhir.</p>

            @if (! $installationTrend['hasData'])
                <div class="mt-5 flex h-56 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 text-center dark:border-slate-700 dark:bg-slate-950/40">
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Belum ada data historis instalasi</p>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Statistik bulanan muncul jika data tanggal instalasi pelanggan tercatat.</p>
                </div>
            @else
                <div class="mt-4 h-56" wire:key="chart-installations-{{ md5(json_encode($installationChartConfig)) }}">
                    <canvas aria-label="Grafik statistik instalasi pelanggan" data-chart-config='@json($installationChartConfig)'></canvas>
                </div>
            @endif
        </article>
    </div>

    {{-- Role-Specific Panels --}}
    @if ($capabilities['viewActivityLogs'])
        <article class="noc-card overflow-hidden">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4 dark:border-slate-800">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Aktivitas terbaru</h2>
                    <p class="mt-0.5 text-sm text-slate-500 dark:text-slate-400">Ringkasan {{ $recentActivities->count() }} aktivitas terakhir yang tercatat pada sistem.</p>
                </div>
                <a href="{{ route('activity-logs.index') }}" class="text-sm font-semibold text-sky-700 hover:text-sky-900 dark:text-cyan-400 dark:hover:text-cyan-300">
                    Lihat semua &rarr;
                </a>
            </div>

            @if ($recentActivities->isEmpty())
                <div class="px-6 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-700 dark:text-slate-200">Belum ada aktivitas tercatat</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Log aktivitas login, perubahan profil, dan administrasi akan muncul di sini.</p>
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                        <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                            <tr>
                                <th class="px-6 py-3 font-semibold">Pengguna</th>
                                <th class="px-6 py-3 font-semibold">Aktivitas</th>
                                <th class="px-6 py-3 font-semibold">Modul</th>
                                <th class="px-6 py-3 font-semibold">Waktu</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                            @foreach ($recentActivities as $item)
                                <tr class="transition hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                                    <td class="whitespace-nowrap px-6 py-3.5 font-semibold text-slate-900 dark:text-white">{{ $item['user_name'] }}</td>
                                    <td class="px-6 py-3.5 text-slate-700 dark:text-slate-300">{{ $item['activity'] }}</td>
                                    <td class="whitespace-nowrap px-6 py-3.5">
                                        <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-semibold text-sky-700 dark:bg-cyan-500/15 dark:text-cyan-300">{{ $item['module'] }}</span>
                                    </td>
                                    <td class="whitespace-nowrap px-6 py-3.5 font-mono text-xs text-slate-600 dark:text-slate-400">
                                        <span>{{ $item['time'] }}</span>
                                        <span class="ml-1.5 text-slate-400 dark:text-slate-500">({{ $item['relative_time'] }})</span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </article>
    @elseif ($primaryRole === 'operator')
        <article class="noc-card overflow-hidden">
            <div class="noc-stripe-blue h-1 w-full"></div>
            <div class="p-6">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Ringkasan data jaringan &amp; pelanggan</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Rekap status layanan pelanggan dan kesiapan jaringan untuk operasional harian.</p>

                <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <div class="noc-box-blue rounded-xl p-4">
                        <p class="text-xs font-semibold text-sky-100">Pelanggan aktif</p>
                        <p class="mt-1.5 font-mono text-xl font-extrabold tabular-nums">{{ $customerBreakdown['active'] }}</p>
                    </div>
                    <div class="noc-box-amber rounded-xl p-4">
                        <p class="text-xs font-bold text-slate-900">Pelanggan terisolir</p>
                        <p class="mt-1.5 font-mono text-xl font-extrabold tabular-nums text-slate-950">{{ $customerBreakdown['isolated'] }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-950/60">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Pelanggan pending</p>
                        <p class="mt-1.5 font-mono text-xl font-extrabold tabular-nums text-sky-700 dark:text-cyan-400">{{ $customerBreakdown['pending'] }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-950/60">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Pelanggan nonaktif</p>
                        <p class="mt-1.5 font-mono text-xl font-extrabold tabular-nums text-slate-700 dark:text-slate-300">{{ $customerBreakdown['inactive'] }}</p>
                    </div>
                </div>
            </div>
        </article>
    @elseif ($primaryRole === 'teknisi' && $fieldSummary !== null)
        <article class="noc-card overflow-hidden">
            <div class="noc-stripe-amber h-1 w-full"></div>
            <div class="p-6">
                <h2 class="text-base font-bold text-slate-900 dark:text-white">Informasi lapangan &amp; port ODP</h2>
                <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Ringkasan kesiapan lokasi ODP, catatan teknis, dan dokumentasi foto lapangan.</p>

                <div class="mt-5 grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="noc-box-amber rounded-xl p-4">
                        <p class="text-xs font-bold text-slate-900">ODP belum memiliki koordinat GPS</p>
                        <p class="mt-1.5 font-mono text-2xl font-extrabold tabular-nums text-slate-950">{{ $fieldSummary['odpsWithoutCoordinates'] }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-950/60">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Catatan kondisi ODP</p>
                        <p class="mt-1.5 font-mono text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white">{{ $fieldSummary['odpNotesCount'] }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-slate-700 dark:bg-slate-950/60">
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Foto dokumentasi ODP</p>
                        <p class="mt-1.5 font-mono text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white">{{ $fieldSummary['odpPhotosCount'] }}</p>
                    </div>
                </div>
            </div>
        </article>
    @endif
</section>

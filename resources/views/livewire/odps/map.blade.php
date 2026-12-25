<section class="space-y-3 sm:space-y-6">
    <x-page-header
        eyebrow="NOC GIS · Pemetaan Infrastruktur"
        title="Peta jaringan ODP &amp; pelanggan"
        description="Visualisasi lokasi ODP, kabel drop pelanggan, status kapasitas, dan redaman optik berdasarkan koordinat GPS aktual."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Peta Jaringan'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('odps.index') }}" class="inline-flex min-h-8 items-center rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800 sm:min-h-10 sm:px-4 sm:py-2 sm:text-sm">Daftar ODP</a>
            <a href="{{ route('customers.index') }}" class="noc-box-emerald inline-flex min-h-8 items-center rounded-xl px-3 py-1.5 text-xs font-bold transition hover:brightness-110 sm:min-h-10 sm:px-4 sm:py-2 sm:text-sm">Daftar pelanggan</a>
        </x-slot:actions>
    </x-page-header>

    {{-- Mode Tampilan Terpisah & Filter Kontekstual --}}
    <div x-data="{ filterOpen: false }" class="noc-card space-y-3 overflow-hidden sm:space-y-4">
        <div class="noc-stripe-mixed h-1 w-full"></div>
        <div class="space-y-3 px-3 pb-3 sm:space-y-4 sm:px-4 sm:pb-4">
            {{-- 3 Pilihan Mode Tampilan yang Jelas & Terpisah --}}
            <div>
                <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">
                        Pilih Tampilan Peta
                    </p>
                    @if ($layerFilter !== 'all' || $search !== '' || $areaId !== '' || $oltId !== '' || $ponId !== '' || $capacityFilter !== 'all' || $customerStatusFilter !== 'all' || $onlyWithSplitter || $onlyCriticalRx)
                        <button
                            type="button"
                            wire:click="resetFilters"
                            class="inline-flex min-h-8 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                        >
                            Reset tampilan &amp; filter
                        </button>
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-3" role="group" aria-label="Pilih layer peta">
                    <button
                        type="button"
                        wire:click="$set('layerFilter', 'odps')"
                        @class([
                            'flex items-center gap-3 rounded-xl border px-3.5 py-2.5 text-left transition',
                            'noc-box-blue border-transparent' => $layerFilter === 'odps',
                            'border-slate-200 bg-slate-50/80 text-slate-700 hover:border-sky-300 hover:bg-sky-50/60 dark:border-slate-700/80 dark:bg-slate-900/60 dark:text-slate-200 dark:hover:border-sky-500/50' => $layerFilter !== 'odps',
                        ])
                    >
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $layerFilter === 'odps' ? 'bg-white/20' : 'bg-sky-100 dark:bg-sky-500/20' }}">
                            <span class="h-3.5 w-3.5 rounded-full border-2 border-white bg-sky-600 ring-1 ring-sky-700"></span>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-xs font-bold">Peta Khusus ODP</span>
                            <span class="block truncate text-[11px] {{ $layerFilter === 'odps' ? 'text-sky-100' : 'text-slate-500 dark:text-slate-400' }}">Hanya titik infrastruktur ODP</span>
                        </span>
                    </button>

                    <button
                        type="button"
                        wire:click="$set('layerFilter', 'customers')"
                        @class([
                            'flex items-center gap-3 rounded-xl border px-3.5 py-2.5 text-left transition',
                            'noc-box-emerald border-transparent' => $layerFilter === 'customers',
                            'border-slate-200 bg-slate-50/80 text-slate-700 hover:border-emerald-300 hover:bg-emerald-50/60 dark:border-slate-700/80 dark:bg-slate-900/60 dark:text-slate-200 dark:hover:border-emerald-500/50' => $layerFilter !== 'customers',
                        ])
                    >
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg {{ $layerFilter === 'customers' ? 'bg-white/20' : 'bg-emerald-100 dark:bg-emerald-500/20' }}">
                            <span class="h-3.5 w-3.5 rounded-sm border-2 border-white bg-emerald-500 ring-1 ring-emerald-700"></span>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-xs font-bold">Peta Khusus Pelanggan</span>
                            <span class="block truncate text-[11px] {{ $layerFilter === 'customers' ? 'text-emerald-100' : 'text-slate-500 dark:text-slate-400' }}">Hanya titik lokasi pelanggan</span>
                        </span>
                    </button>

                    <button
                        type="button"
                        wire:click="$set('layerFilter', 'all')"
                        @class([
                            'flex items-center gap-3 rounded-xl border px-3.5 py-2.5 text-left transition',
                            'border-slate-800 bg-slate-800 text-white shadow-xs dark:border-slate-500 dark:bg-slate-700' => $layerFilter === 'all',
                            'border-slate-200 bg-slate-50/80 text-slate-700 hover:border-slate-400 dark:border-slate-700/80 dark:bg-slate-900/60 dark:text-slate-200' => $layerFilter !== 'all',
                        ])
                    >
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center gap-0.5 rounded-lg {{ $layerFilter === 'all' ? 'bg-white/15' : 'bg-slate-200/80 dark:bg-slate-800' }}">
                            <span class="h-2.5 w-2.5 rounded-full border border-white bg-sky-600"></span>
                            <span class="h-2.5 w-2.5 rounded-sm border border-white bg-emerald-500"></span>
                        </span>
                        <span class="min-w-0">
                            <span class="block text-xs font-bold">Gabungan (ODP + Pelanggan)</span>
                            <span class="block truncate text-[11px] {{ $layerFilter === 'all' ? 'text-slate-200' : 'text-slate-500 dark:text-slate-400' }}">Tampilkan semua &amp; kabel drop</span>
                        </span>
                    </button>
                </div>
            </div>

            {{-- Filter Spesifik Sesuai Mode --}}
            <div class="flex items-center justify-between gap-2 border-t border-slate-100 pt-2.5 dark:border-slate-800/80 md:hidden">
                <span class="text-[11px] font-semibold text-slate-500 dark:text-slate-400">Filter Pencarian &amp; Wilayah</span>
                <button
                    type="button"
                    @click="filterOpen = !filterOpen"
                    class="inline-flex min-h-8 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-2.5 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200"
                >
                    <span x-text="filterOpen ? 'Tutup Filter' : 'Buka Filter'"></span>
                    <svg class="h-3.5 w-3.5 transition-transform" :class="filterOpen ? 'rotate-180' : ''" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
                    </svg>
                </button>
            </div>
            <div :class="filterOpen ? 'grid' : 'hidden md:grid'" class="grid-cols-1 gap-2.5 md:border-t md:border-slate-100 md:pt-3 dark:md:border-slate-800/80 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                <div>
                    <label for="map-search" class="block text-xs font-semibold text-slate-500 dark:text-slate-400">
                        {{ $layerFilter === 'odps' ? 'Cari ODP' : ($layerFilter === 'customers' ? 'Cari Pelanggan' : 'Cari ODP / Pelanggan') }}
                    </label>
                    <input
                        id="map-search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="{{ $layerFilter === 'odps' ? 'Nama / kode ODP...' : ($layerFilter === 'customers' ? 'Nama / alamat pelanggan...' : 'Nama, kode ODP, alamat...') }}"
                        class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-sky-500 focus:outline-none"
                    >
                </div>
                <div>
                    <label for="map-area-filter" class="block text-xs font-semibold text-slate-500 dark:text-slate-400">Wilayah</label>
                    <select id="map-area-filter" wire:model.live="areaId" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua wilayah</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}">{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="map-olt-filter" class="block text-xs font-semibold text-slate-500 dark:text-slate-400">OLT</label>
                    <select id="map-olt-filter" wire:model.live="oltId" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua OLT</option>
                        @foreach ($olts as $olt)
                            <option value="{{ $olt->id }}">{{ $olt->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="map-pon-filter" class="block text-xs font-semibold text-slate-500 dark:text-slate-400">PON</label>
                    <select id="map-pon-filter" wire:model.live="ponId" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua PON</option>
                        @foreach ($pons as $pon)
                            <option value="{{ $pon->id }}">{{ $pon->olt?->name ? $pon->olt->name.' — ' : '' }}PON {{ $pon->pon_number }}</option>
                        @endforeach
                    </select>
                </div>

                @if ($showOdps)
                    <div>
                        <label for="map-capacity-filter" class="block text-xs font-semibold text-sky-700 dark:text-sky-400">Kondisi kapasitas ODP</label>
                        <select
                            id="map-capacity-filter"
                            wire:model.live="capacityFilter"
                            class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"
                        >
                            <option value="all">Semua kondisi ODP</option>
                            <option value="available">Tersedia</option>
                            <option value="near_full">Hampir penuh</option>
                            <option value="full">Penuh</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                @endif

                @if ($showCustomers)
                    <div>
                        <label for="map-customer-status-filter" class="block text-xs font-semibold text-emerald-700 dark:text-emerald-400">Status pelanggan</label>
                        <select
                            id="map-customer-status-filter"
                            wire:model.live="customerStatusFilter"
                            class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"
                        >
                            <option value="all">Semua status pelanggan</option>
                            <option value="active">Aktif</option>
                            <option value="pending">Pending</option>
                            <option value="isolated">Terisolir</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                @endif
            </div>

            {{-- Quick Chips Kontekstual --}}
            @if ($showOdps || $showCustomers)
                <div class="flex flex-wrap items-center gap-2">
                    @if ($showOdps)
                        <label class="inline-flex min-h-8 cursor-pointer items-center gap-2 rounded-lg border px-3 text-xs font-semibold transition {{ $onlyWithSplitter ? 'noc-box-amber border-transparent' : 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-300' }}">
                            <input type="checkbox" wire:model.live="onlyWithSplitter" class="sr-only">
                            <span>Filter: ODP Splitter Tambahan</span>
                        </label>
                    @endif
                    @if ($showCustomers)
                        <label class="inline-flex min-h-8 cursor-pointer items-center gap-2 rounded-lg border px-3 text-xs font-semibold transition {{ $onlyCriticalRx ? 'bg-rose-600 text-white border-transparent' : 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-300' }}">
                            <input type="checkbox" wire:model.live="onlyCriticalRx" class="sr-only">
                            <span>Filter: RX Pelanggan Kritis (&lt; {{ $rxCriticalThreshold ?? -27 }} dBm)</span>
                        </label>
                    @endif
                </div>
            @endif
        </div>
    </div>

    {{-- Map Canvas dengan Kartu Keterangan Indikator Warna Terpisah --}}
    <article class="noc-card space-y-4 overflow-hidden p-4">
        {{-- Kartu Keterangan Warna yang Terpisah & Mudah Dibaca --}}
        <div class="grid grid-cols-1 gap-3 {{ $showOdps && $showCustomers ? 'lg:grid-cols-2' : '' }}">
            @if ($showOdps)
                @php $fullCountOnMap = collect($markers)->where('classification', 'full')->count(); @endphp
                <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-3 dark:border-sky-500/30 dark:bg-sky-950/25">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="noc-box-blue inline-flex items-center rounded-lg px-2.5 py-0.5 font-mono text-[11px] font-bold">
                                {{ count($markers) }} ODP
                            </span>
                            @if ($fullCountOnMap > 0)
                                <span class="noc-box-orange inline-flex items-center gap-1.5 rounded-lg px-2 py-0.5 font-mono text-[11px] font-bold">
                                    <span class="h-1.5 w-1.5 animate-ping rounded-full bg-yellow-200"></span>
                                    {{ $fullCountOnMap }} Penuh
                                </span>
                            @endif
                        </div>
                        <span class="text-[11px] font-bold text-sky-800 dark:text-sky-300">Bentuk Pin: Lingkaran (●)</span>
                    </div>
                    <div class="mt-2.5 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <div class="flex items-center gap-2 rounded-lg bg-white/90 px-2.5 py-1.5 dark:bg-slate-900/80">
                            <span class="h-3.5 w-3.5 shrink-0 rounded-full border-2 border-white bg-sky-600 ring-1 ring-sky-700"></span>
                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-bold text-slate-900 dark:text-white">Tersedia</p>
                                <p class="truncate text-[10px] text-slate-500 dark:text-slate-400">Ada port kosong</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 rounded-lg bg-white/90 px-2.5 py-1.5 dark:bg-slate-900/80">
                            <span class="h-3.5 w-3.5 shrink-0 rounded-full border-2 border-white bg-yellow-400 ring-1 ring-yellow-500"></span>
                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-bold text-slate-900 dark:text-white">Hampir penuh</p>
                                <p class="truncate text-[10px] text-slate-500 dark:text-slate-400">Terpakai ≥ {{ $nearFullThreshold ?? 70 }}%</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 rounded-lg bg-white/90 px-2.5 py-1.5 dark:bg-slate-900/80">
                            <span class="h-3.5 w-3.5 shrink-0 rounded-full border-2 border-white bg-red-600 ring-1 ring-red-700"></span>
                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-bold text-slate-900 dark:text-white">Penuh</p>
                                <p class="truncate text-[10px] text-slate-500 dark:text-slate-400">0 port sisa</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 rounded-lg bg-white/90 px-2.5 py-1.5 dark:bg-slate-900/80">
                            <span class="h-3.5 w-3.5 shrink-0 rounded-full border-2 border-white bg-slate-500 ring-1 ring-slate-600"></span>
                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-bold text-slate-900 dark:text-white">Maint. / Off</p>
                                <p class="truncate text-[10px] text-slate-500 dark:text-slate-400">Perawatan/off</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            @if ($showCustomers)
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 p-3 dark:border-emerald-500/30 dark:bg-emerald-950/25">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="noc-box-emerald inline-flex items-center rounded-lg px-2.5 py-0.5 font-mono text-[11px] font-bold">
                                {{ count($customerMarkers) }} Pelanggan
                            </span>
                            @if ($showOdps)
                                <span class="inline-flex items-center gap-1.5 text-[11px] text-emerald-800 dark:text-emerald-300">
                                    <span class="inline-block w-4 border-t-2 border-dashed border-emerald-500"></span>
                                    Kabel drop ke ODP
                                </span>
                            @endif
                        </div>
                        <span class="text-[11px] font-bold text-emerald-800 dark:text-emerald-300">Bentuk Pin: Kotak (■)</span>
                    </div>
                    <div class="mt-2.5 grid grid-cols-2 gap-2 sm:grid-cols-4">
                        <div class="flex items-center gap-2 rounded-lg bg-white/90 px-2.5 py-1.5 dark:bg-slate-900/80">
                            <span class="h-3.5 w-3.5 shrink-0 rounded-sm border-2 border-white bg-emerald-500 ring-1 ring-emerald-700"></span>
                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-bold text-slate-900 dark:text-white">Aktif</p>
                                <p class="truncate text-[10px] text-slate-500 dark:text-slate-400">Online normal</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 rounded-lg bg-white/90 px-2.5 py-1.5 dark:bg-slate-900/80">
                            <span class="h-3.5 w-3.5 shrink-0 rounded-sm border-2 border-white bg-violet-500 ring-1 ring-violet-700"></span>
                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-bold text-slate-900 dark:text-white">Pending</p>
                                <p class="truncate text-[10px] text-slate-500 dark:text-slate-400">Menunggu pasang</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 rounded-lg bg-white/90 px-2.5 py-1.5 dark:bg-slate-900/80">
                            <span class="h-3.5 w-3.5 shrink-0 rounded-sm border-2 border-white bg-pink-500 ring-1 ring-pink-700"></span>
                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-bold text-slate-900 dark:text-white">Terisolir</p>
                                <p class="truncate text-[10px] text-slate-500 dark:text-slate-400">Layanan disuspend</p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 rounded-lg bg-white/90 px-2.5 py-1.5 dark:bg-slate-900/80">
                            <span class="h-3.5 w-3.5 shrink-0 rounded-sm border-2 border-slate-700 bg-slate-300 ring-1 ring-slate-500"></span>
                            <div class="min-w-0">
                                <p class="truncate text-[11px] font-bold text-slate-900 dark:text-white">Nonaktif</p>
                                <p class="truncate text-[10px] text-slate-500 dark:text-slate-400">Berhenti / off</p>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <div class="relative" wire:key="network-map-{{ md5(json_encode([$markers, $customerMarkers, $mapDefaults])) }}">
            <div
                data-odp-network-map
                data-markers='@json($markers)'
                data-customer-markers='@json($customerMarkers)'
                data-basemap="{{ $mapDefaults['basemap'] ?? 'satellite' }}"
                data-default-lat="{{ $mapDefaults['lat'] ?? -6.5 }}"
                data-default-lng="{{ $mapDefaults['lng'] ?? 107.6 }}"
                data-default-zoom="{{ $mapDefaults['zoom'] ?? 8 }}"
                data-rx-critical-threshold="{{ $rxCriticalThreshold ?? -27 }}"
                class="h-[340px] w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100 dark:border-slate-700/80 dark:bg-slate-950 sm:h-[580px]"
            ></div>
        </div>

        @if (count($markers) === 0 && count($customerMarkers) === 0)
            <p class="mt-3 text-center text-xs text-slate-500 dark:text-slate-400">
                Tidak ada ODP maupun pelanggan dengan koordinat GPS yang sesuai filter saat ini.
            </p>
        @endif
    </article>

    {{-- Customers Without Coordinates Summary --}}
    @if ($showCustomers && $customersWithoutCoordinatesCount > 0)
        <article class="noc-card flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-sm font-bold text-slate-900 dark:text-white">Pelanggan belum memiliki koordinat GPS (<span class="font-mono">{{ number_format($customersWithoutCoordinatesCount) }}</span>)</h2>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Pelanggan tanpa koordinat latitude/longitude belum ditampilkan di peta. Lengkapi koordinat dari halaman edit pelanggan.</p>
            </div>
            <a href="{{ route('customers.index') }}" class="noc-box-emerald inline-flex min-h-9 shrink-0 items-center justify-center rounded-xl px-4 py-2 text-xs font-bold transition hover:brightness-110">
                Kelola data pelanggan &rarr;
            </a>
        </article>
    @endif

    {{-- ODPs Without Coordinates --}}
    @if ($showOdps && $odpsWithoutCoordinates->isNotEmpty())
        <article class="noc-card p-6">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">ODP belum memiliki koordinat GPS ({{ $odpsWithoutCoordinates->count() }})</h2>
            <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">ODP berikut belum tampil sebagai marker karena koordinat latitude/longitude belum ditentukan.</p>
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($odpsWithoutCoordinates as $odp)
                    <a href="{{ route('odps.show', $odp) }}" class="rounded-xl border border-slate-200 p-3.5 transition hover:border-sky-400 hover:bg-sky-50/40 dark:border-slate-800 dark:bg-slate-950/60 dark:hover:border-cyan-400/60">
                        <p class="text-sm font-semibold text-slate-900 dark:text-white">{{ $odp->name }}</p>
                        <p class="mt-0.5 font-mono text-xs text-slate-500 dark:text-slate-400">{{ $odp->code }}</p>
                    </a>
                @endforeach
            </div>
        </article>
    @endif
</section>

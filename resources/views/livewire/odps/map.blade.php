<section class="space-y-6">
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
            <a href="{{ route('odps.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">Daftar ODP</a>
            <a href="{{ route('customers.index') }}" class="noc-box-blue inline-flex min-h-10 items-center rounded-xl px-4 py-2 text-sm font-bold transition hover:brightness-110">Daftar pelanggan</a>
        </x-slot:actions>
    </x-page-header>

    {{-- Layer Toggle & Filters --}}
    <div class="noc-card space-y-4 overflow-hidden">
        <div class="noc-stripe-mixed h-1 w-full"></div>
        <div class="space-y-4 px-4 pb-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="flex flex-wrap items-center gap-2.5">
                    <div class="inline-flex flex-wrap rounded-xl bg-slate-100 p-1 dark:bg-slate-950/70" role="group" aria-label="Pilih layer peta">
                        <button
                            type="button"
                            wire:click="$set('layerFilter', 'all')"
                            @class([
                                'min-h-9 rounded-lg px-3.5 text-xs font-bold transition',
                                'noc-box-blue' => $layerFilter === 'all',
                                'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' => $layerFilter !== 'all',
                            ])
                        >
                            ODP &amp; Pelanggan
                        </button>
                        <button
                            type="button"
                            wire:click="$set('layerFilter', 'odps')"
                            @class([
                                'min-h-9 rounded-lg px-3.5 text-xs font-bold transition',
                                'noc-box-blue' => $layerFilter === 'odps',
                                'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' => $layerFilter !== 'odps',
                            ])
                        >
                            Hanya ODP
                        </button>
                        <button
                            type="button"
                            wire:click="$set('layerFilter', 'customers')"
                            @class([
                                'min-h-9 rounded-lg px-3.5 text-xs font-bold transition',
                                'noc-box-blue' => $layerFilter === 'customers',
                                'text-slate-600 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white' => $layerFilter !== 'customers',
                            ])
                        >
                            Hanya Pelanggan
                        </button>
                    </div>

                    {{-- Quick NOC chips --}}
                    <label class="inline-flex min-h-9 cursor-pointer items-center gap-2 rounded-xl border px-3 text-xs font-semibold transition {{ $onlyWithSplitter ? 'noc-box-amber border-transparent' : 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-300' }}">
                        <input type="checkbox" wire:model.live="onlyWithSplitter" class="sr-only">
                        <span>ODP Splitter</span>
                    </label>
                    <label class="inline-flex min-h-9 cursor-pointer items-center gap-2 rounded-xl border px-3 text-xs font-semibold transition {{ $onlyCriticalRx ? 'bg-gradient-to-r from-orange-600 to-rose-600 text-white border-transparent' : 'border-slate-200 bg-slate-50 text-slate-700 dark:border-slate-700 dark:bg-slate-950/60 dark:text-slate-300' }}">
                        <input type="checkbox" wire:model.live="onlyCriticalRx" class="sr-only">
                        <span>RX Kritis (&lt; {{ $rxCriticalThreshold ?? -27 }} dBm)</span>
                    </label>
                </div>

                @if ($layerFilter !== 'all' || $search !== '' || $areaId !== '' || $oltId !== '' || $ponId !== '' || $capacityFilter !== 'all' || $customerStatusFilter !== 'all' || $onlyWithSplitter || $onlyCriticalRx)
                    <button
                        type="button"
                        wire:click="resetFilters"
                        class="inline-flex min-h-9 items-center rounded-lg border border-slate-300 bg-white px-3 text-xs font-semibold text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300"
                    >
                        Reset filter
                    </button>
                @endif
            </div>

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6">
                <div>
                    <label for="map-search" class="block text-xs font-semibold text-slate-500 dark:text-slate-400">Cari ODP / Pelanggan</label>
                    <input
                        id="map-search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Nama, kode ODP, alamat..."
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
                <div>
                    <label for="map-capacity-filter" class="block text-xs font-semibold text-slate-500 dark:text-slate-400">Kondisi kapasitas ODP</label>
                    <select
                        id="map-capacity-filter"
                        wire:model.live="capacityFilter"
                        @disabled(! $showOdps)
                        class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm disabled:opacity-50"
                    >
                        <option value="all">Semua kondisi</option>
                        <option value="available">Tersedia</option>
                        <option value="near_full">Hampir penuh</option>
                        <option value="full">Penuh</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>
                <div>
                    <label for="map-customer-status-filter" class="block text-xs font-semibold text-slate-500 dark:text-slate-400">Status pelanggan</label>
                    <select
                        id="map-customer-status-filter"
                        wire:model.live="customerStatusFilter"
                        @disabled(! $showCustomers)
                        class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm disabled:opacity-50"
                    >
                        <option value="all">Semua status</option>
                        <option value="active">Aktif</option>
                        <option value="pending">Pending</option>
                        <option value="isolated">Terisolir</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>
            </div>
        </div>
    </div>

    {{-- Map Canvas with Floating HUD --}}
    <article class="noc-card overflow-hidden p-4">
        <div class="mb-3 flex flex-col gap-2 text-xs text-slate-600 dark:text-slate-300 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap items-center gap-2">
                @if ($showOdps)
                    <span class="noc-box-blue inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 font-mono text-[11px] font-bold">
                        {{ count($markers) }} ODP
                    </span>
                @endif
                @if ($showCustomers)
                    <span class="noc-box-amber inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 font-mono text-[11px] font-bold">
                        {{ count($customerMarkers) }} Pelanggan
                    </span>
                @endif
                @if ($showOdps)
                    @php $fullCountOnMap = collect($markers)->where('classification', 'full')->count(); @endphp
                    @if ($fullCountOnMap > 0)
                        <span class="noc-box-orange inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1 font-mono text-[11px] font-bold">
                            <span class="h-1.5 w-1.5 animate-ping rounded-full bg-yellow-200"></span>
                            {{ $fullCountOnMap }} ODP Penuh
                        </span>
                    @endif
                @endif
            </div>

            <div class="flex flex-wrap items-center gap-x-4 gap-y-1.5">
                @if ($showOdps)
                    <span class="font-bold text-slate-500 dark:text-slate-400">ODP:</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full border-2 border-white bg-cyan-500 ring-1 ring-cyan-600"></span> Tersedia</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full border-2 border-white bg-amber-400 ring-1 ring-amber-500"></span> Hampir penuh</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full border-2 border-white bg-orange-600 ring-1 ring-rose-500"></span> Penuh</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-3 w-3 rounded-full border-2 border-white bg-slate-500 ring-1 ring-slate-600"></span> Maint./Nonaktif</span>
                @endif
                @if ($showCustomers)
                    <span class="font-bold text-slate-500 dark:text-slate-400">Pelanggan:</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-sky-500 ring-1 ring-sky-800"></span> Aktif</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-violet-500 ring-1 ring-violet-800"></span> Pending</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-orange-500 ring-1 ring-orange-800"></span> Terisolir</span>
                    <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-sm bg-slate-400 ring-1 ring-slate-600"></span> Nonaktif</span>
                @endif
            </div>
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
                class="h-[480px] w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100 dark:border-slate-700/80 dark:bg-slate-950 sm:h-[580px]"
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
            <a href="{{ route('customers.index') }}" class="noc-box-blue inline-flex min-h-9 shrink-0 items-center justify-center rounded-xl px-4 py-2 text-xs font-bold transition hover:brightness-110">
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

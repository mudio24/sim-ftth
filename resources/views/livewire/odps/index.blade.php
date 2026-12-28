<section class="space-y-3 sm:space-y-6">
    <x-page-header
        eyebrow="Manajemen Jaringan"
        title="Manajemen ODP"
        description="Kelola Optical Distribution Point beserta kapasitas port, lokasi GPS, dan pemetaan jaringan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'ODP'],
        ]"
    >
        <x-slot:actions>
            @can('map.view')
                <a href="{{ route('odps.map') }}" class="inline-flex min-h-8 items-center justify-center rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 sm:min-h-10 sm:px-4 sm:py-2 sm:text-sm">
                    Peta ODP
                </a>
            @endcan
            @can('odps.create')
                <a href="{{ route('odps.create') }}" class="noc-box-blue inline-flex min-h-8 items-center justify-center rounded-xl px-3 py-1.5 text-xs font-bold transition hover:brightness-110 sm:min-h-10 sm:px-4 sm:py-2 sm:text-sm">
                    + Tambah ODP
                </a>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    <x-window-panel
        title="Manajemen ODP"
        code="odps.tbl"
        :paginator="$odps"
        unit="ODP"
    >
        <x-slot:toolbar>
            @php
                $activeOdpFilterCount = collect([$areaId, $oltId, $ponId, $odcId])
                    ->filter(fn ($v) => $v !== '')
                    ->count() + ($status !== 'all' ? 1 : 0);
            @endphp
            <div x-data="{ filterOpen: false }" class="space-y-2.5 sm:space-y-3">
                @php
                    $totalCapacityCount = array_sum($capacitySummary);
                    $capacityChips = [
                        ['key' => 'all', 'label' => 'Semua', 'count' => $totalCapacityCount, 'activeClass' => 'noc-box-blue'],
                        ['key' => 'full', 'label' => 'Penuh', 'count' => $capacitySummary['full'], 'activeClass' => 'noc-box-orange'],
                        ['key' => 'near_full', 'label' => 'Hampir penuh', 'count' => $capacitySummary['near_full'], 'activeClass' => 'noc-box-amber'],
                        ['key' => 'available', 'label' => 'Tersedia', 'count' => $capacitySummary['available'], 'activeClass' => 'bg-emerald-600 text-white border-transparent'],
                        ['key' => 'maintenance', 'label' => 'Maintenance', 'count' => $capacitySummary['maintenance'], 'activeClass' => 'bg-slate-700 text-white border-transparent'],
                    ];
                    if ($capacitySummary['inactive'] > 0 || $capacity === 'inactive') {
                        $capacityChips[] = ['key' => 'inactive', 'label' => 'Nonaktif', 'count' => $capacitySummary['inactive'], 'activeClass' => 'bg-slate-700 text-white border-transparent'];
                    }
                    if ($capacitySummary['unconfigured'] > 0 || $capacity === 'unconfigured') {
                        $capacityChips[] = ['key' => 'unconfigured', 'label' => 'Tanpa port', 'count' => $capacitySummary['unconfigured'], 'activeClass' => 'bg-slate-700 text-white border-transparent'];
                    }
                @endphp

                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div class="flex w-full flex-nowrap items-center gap-1.5 overflow-x-auto pb-0.5 sm:w-auto sm:flex-wrap sm:overflow-visible sm:pb-0" role="group" aria-label="Filter kondisi kapasitas ODP">
                        @foreach ($capacityChips as $chip)
                            <button
                                type="button"
                                wire:click="setCapacity('{{ $chip['key'] }}')"
                                @class([
                                    'inline-flex min-h-8 shrink-0 items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold transition sm:px-3',
                                    $chip['activeClass'].' border-transparent' => $capacity === $chip['key'],
                                    'border-slate-200 bg-white text-slate-700 hover:border-sky-300 hover:text-sky-700' => $capacity !== $chip['key'],
                                ])
                            >
                                <span>{{ $chip['label'] }}</span>
                                <span class="font-mono text-[11px] opacity-85">{{ $chip['count'] }}</span>
                            </button>
                        @endforeach
                    </div>

                    @if ($capacity !== 'all')
                        @can('map.view')
                            <a
                                href="{{ route('odps.map', ['layerFilter' => 'odps', 'capacityFilter' => $capacity]) }}"
                                wire:navigate
                                class="inline-flex min-h-8 items-center text-xs font-semibold text-sky-700 hover:underline"
                            >
                                Lihat di Peta &rarr;
                            </a>
                        @endcan
                    @endif
                </div>

                <div class="grid grid-cols-1 gap-2 sm:gap-3 md:grid-cols-6">
                    <div class="flex items-center gap-2 md:block">
                        <label for="odp-search" class="sr-only">Cari ODP</label>
                        <input
                            id="odp-search"
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari kode, nama, ODC, desa, alamat..."
                            class="block min-h-9 w-full flex-1 rounded-xl border border-slate-300 px-3 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:px-3.5 sm:py-2 sm:text-sm"
                        >
                        <button
                            type="button"
                            @click="filterOpen = !filterOpen"
                            class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-xl border px-3 text-xs font-semibold transition md:hidden {{ $activeOdpFilterCount > 0 ? 'border-sky-400 bg-sky-50 text-sky-800 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-300' : 'border-slate-300 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200' }}"
                        >
                            <span>Filter</span>
                            @if ($activeOdpFilterCount > 0)
                                <span class="noc-box-blue rounded-full px-1.5 py-0.5 font-mono text-[10px]">{{ $activeOdpFilterCount }}</span>
                            @endif
                        </button>
                    </div>
                    <div :class="filterOpen ? 'grid' : 'hidden md:contents'" class="grid-cols-2 gap-2 md:contents">
                    <div>
                        <label for="odp-area-filter" class="sr-only">Filter wilayah</label>
                        <select id="odp-area-filter" wire:model.live="areaId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:px-3 sm:py-2 sm:text-sm">
                            <option value="">Semua wilayah</option>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}">{{ $area->name }} ({{ $area->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="odp-olt-filter" class="sr-only">Filter OLT</label>
                        <select id="odp-olt-filter" wire:model.live="oltId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:px-3 sm:py-2 sm:text-sm">
                            <option value="">Semua OLT</option>
                            @foreach ($olts as $olt)
                                <option value="{{ $olt->id }}">{{ $olt->name }} ({{ $olt->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="odp-pon-filter" class="sr-only">Filter PON</label>
                        <select id="odp-pon-filter" wire:model.live="ponId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:px-3 sm:py-2 sm:text-sm">
                            <option value="">Semua PON</option>
                            @foreach ($pons as $pon)
                                <option value="{{ $pon->id }}">{{ $pon->olt?->name ? $pon->olt->name.' — ' : '' }}PON {{ $pon->pon_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="odp-odc-filter" class="sr-only">Filter ODC</label>
                        <select id="odp-odc-filter" wire:model.live="odcId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:px-3 sm:py-2 sm:text-sm">
                            <option value="">Semua ODC</option>
                            @foreach ($odcs as $odc)
                                <option value="{{ $odc->id }}">{{ $odc->name }} ({{ $odc->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="odp-status-filter" class="sr-only">Filter status</label>
                        <select id="odp-status-filter" wire:model.live="status" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:px-3 sm:py-2 sm:text-sm">
                            <option value="all">Semua status</option>
                            <option value="active">Active</option>
                            <option value="maintenance">Maintenance</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                    </div>
                </div>
                <div wire:loading.delay class="text-xs font-medium text-sky-700">Memuat data ODP...</div>
            </div>
        </x-slot:toolbar>

        <x-slot:table>
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="sticky top-0 z-10 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 shadow-[0_1px_0_0_rgba(148,163,184,0.2)]">
                    <tr class="divide-x divide-slate-200/70">
                        <th class="px-4 py-3 font-semibold">ODP</th>
                        <th class="px-4 py-3 font-semibold">Jalur PON / OLT / Wilayah</th>
                        <th class="px-4 py-3 font-semibold">Kapasitas Port</th>
                        <th class="px-4 py-3 font-semibold">Status &amp; Kondisi</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($odps as $odp)
                        @php
                            $cap = $capacities[$odp->id] ?? ['total_ports' => 0, 'available_ports' => 0, 'utilization_percentage' => 0, 'classification' => 'unconfigured', 'label' => 'Belum ada port'];
                            $capTone = match ($cap['classification']) {
                                'available' => 'bg-emerald-50 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
                                'near_full' => 'noc-box-amber',
                                'full' => 'noc-box-orange',
                                'maintenance' => 'bg-slate-200 text-slate-800 dark:bg-slate-700 dark:text-slate-200',
                                default => 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-400',
                            };
                        @endphp
                        <tr wire:key="odp-row-{{ $odp->id }}" class="divide-x divide-slate-100 hover:bg-slate-50/70">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('odps.show', $odp) }}" class="font-semibold text-slate-900 hover:text-sky-700">{{ $odp->name }}</a>
                                <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $odp->code }}</p>
                                @if ($odp->address)
                                    <p class="mt-0.5 line-clamp-1 max-w-xs text-xs text-slate-500">{{ $odp->address }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600">
                                <p class="font-semibold text-slate-800">
                                    PON {{ $odp->pon?->pon_number ?? '—' }}
                                    @if ($odp->odc)
                                        &rarr; <a href="{{ route('odcs.show', $odp->odc) }}" class="text-amber-700 hover:underline dark:text-amber-300">{{ $odp->odc->name }}</a>
                                    @endif
                                </p>
                                <p class="mt-0.5">
                                    @if ($odp->pon?->olt?->pop)
                                        <a href="{{ route('pops.show', $odp->pon->olt->pop) }}" class="hover:text-sky-700">{{ $odp->pon->olt->pop->name }}</a> &rarr;
                                    @endif
                                    {{ $odp->pon?->olt?->name ?? '—' }}
                                </p>
                                <p class="mt-0.5 text-slate-500">
                                    {{ $odp->pon?->olt?->area?->name ?? '—' }}
                                    @if ($odp->village)
                                        &middot; Desa {{ $odp->village->name }}
                                    @endif
                                </p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                <p class="font-mono font-semibold text-slate-900">{{ $cap['available_ports'] }} / {{ $cap['total_ports'] }} tersedia</p>
                                <p class="mt-0.5 text-slate-500">Pemakaian {{ $cap['utilization_percentage'] }}%</p>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    @if ($odp->has_additional_splitter)
                                        <span class="noc-box-amber inline-flex rounded-full px-2 py-0.5 font-mono text-[10px] font-bold">
                                            Splitter {{ $odp->additional_splitter_ratio ?: 'Tambahan' }}
                                        </span>
                                    @endif
                                    @if ($odp->out_power_dbm !== null)
                                        <x-optical-badge :value="$odp->out_power_dbm" label="Out ODP" />
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $capTone }}">
                                    {{ $cap['label'] }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <x-map-action-button
                                        :latitude="$odp->latitude"
                                        :longitude="$odp->longitude"
                                        title="Buka lokasi ODP di Google Maps"
                                    />
                                    <x-action-dropdown width="w-52">
                                        <a href="{{ route('odps.show', $odp) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail ODP</a>
                                        @if ($odp->latitude !== null && $odp->longitude !== null)
                                            @can('map.view')
                                                <a href="{{ route('odps.map', ['layerFilter' => 'odps', 'search' => $odp->code]) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-sky-700 hover:bg-sky-50">Lihat di Peta Jaringan</a>
                                            @endcan
                                        @endif
                                        <a href="{{ route('odps.ports', $odp) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Manajemen port</a>
                                        @can('odps.edit')
                                            <a href="{{ route('odps.edit', $odp) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit ODP</a>
                                            <button type="button" wire:click="toggleActive({{ $odp->id }})" class="block w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 hover:bg-slate-100">
                                                {{ $odp->status === \App\Enums\OdpStatus::Active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        @endcan
                                        @can('odps.delete')
                                            <button type="button" wire:click="confirmDelete({{ $odp->id }})" class="block w-full rounded-lg px-3 py-2 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                                Hapus
                                            </button>
                                        @endcan
                                    </x-action-dropdown>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center">
                                <p class="text-sm font-semibold text-slate-700">
                                    {{ $capacity === 'full' ? 'Tidak ada ODP penuh saat ini' : 'Belum ada data ODP' }}
                                </p>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $capacity !== 'all' ? 'Coba pilih kategori kapasitas lain atau sesuaikan filter pencarian.' : 'Tambahkan ODP baru atau sesuaikan filter pencarian.' }}
                                </p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-slot:table>

        <x-slot:grid>
            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($odps as $odp)
                    @php
                        $cap = $capacities[$odp->id] ?? ['total_ports' => 0, 'available_ports' => 0, 'utilization_percentage' => 0, 'classification' => 'unconfigured', 'label' => 'Belum ada port'];
                        $capTone = match ($cap['classification']) {
                            'available' => 'bg-emerald-50 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300',
                            'near_full' => 'noc-box-amber',
                            'full' => 'noc-box-orange',
                            default => 'bg-slate-100 text-slate-700',
                        };
                        $topBar = in_array($cap['classification'], ['full', 'near_full'], true) ? 'noc-stripe-amber' : 'noc-stripe-blue';
                    @endphp
                    <article wire:key="odp-card-{{ $odp->id }}" class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/70 transition hover:border-sky-400">
                        <div class="{{ $topBar }} h-1 w-full"></div>
                        <div class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <a href="{{ route('odps.show', $odp) }}" class="block truncate text-sm font-bold text-slate-900 hover:text-sky-700">{{ $odp->name }}</a>
                                    <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $odp->code }}</p>
                                </div>
                                <span class="shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $capTone }}">{{ $cap['label'] }}</span>
                            </div>
                            <div class="text-xs text-slate-600">
                                <p>PON {{ $odp->pon?->pon_number ?? '—' }} &middot; {{ $odp->pon?->olt?->name ?? '—' }} &middot; {{ $odp->pon?->olt?->area?->name ?? '—' }}</p>
                                @if ($odp->odc || $odp->village)
                                    <p class="mt-0.5 text-[11px] text-slate-500">
                                        @if ($odp->odc) ODC: <a href="{{ route('odcs.show', $odp->odc) }}" class="font-semibold text-amber-700 hover:underline dark:text-amber-300">{{ $odp->odc->name }}</a>@endif
                                        @if ($odp->odc && $odp->village) &middot; @endif
                                        @if ($odp->village) Desa {{ $odp->village->name }}@endif
                                    </p>
                                @endif
                                <p class="mt-0.5 font-mono font-medium text-slate-800">{{ $cap['available_ports'] }} / {{ $cap['total_ports'] }} port tersedia ({{ $cap['utilization_percentage'] }}%)</p>
                            </div>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <a href="{{ route('odps.show', $odp) }}" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">Detail</a>
                                <x-map-action-button
                                    :latitude="$odp->latitude"
                                    :longitude="$odp->longitude"
                                    title="Buka lokasi ODP di Google Maps"
                                    :compact="true"
                                />
                                <a href="{{ route('odps.ports', $odp) }}" class="inline-flex min-h-8 items-center rounded-lg border border-sky-200 bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-800">Port</a>
                                @can('odps.edit')
                                    <a href="{{ route('odps.edit', $odp) }}" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">Edit</a>
                                @endcan
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full px-4 py-10 text-center">
                        <p class="text-sm font-semibold text-slate-700">Belum ada data ODP</p>
                        <p class="mt-1 text-xs text-slate-500">Data ODP akan muncul setelah ditambahkan.</p>
                    </div>
                @endforelse
            </div>
        </x-slot:grid>
    </x-window-panel>

    <x-confirm-modal
        :open="$confirmingDeleteId !== null"
        title="Hapus ODP"
        :message="'Yakin ingin menghapus ODP '.$confirmingDeleteName.'?'"
        :deletePlan="$deletePlan"
        :selectedOptions="$deleteOptions"
        :modalError="$deleteModalError"
    />
</section>

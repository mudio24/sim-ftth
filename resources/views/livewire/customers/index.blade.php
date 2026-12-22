<section class="space-y-6">
    <x-page-header
        eyebrow="Manajemen Pelanggan"
        title="Manajemen pelanggan"
        description="Kelola data pelanggan FTTH, pencarian terpusat, koneksi port ODP, dan status layanan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pelanggan'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('odps.map', ['layerFilter' => 'customers']) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">
                Peta pelanggan
            </a>
            @if ($canManage)
                <a href="{{ route('customers.create') }}" class="noc-box-blue inline-flex min-h-10 items-center justify-center rounded-xl px-4 py-2 text-sm font-bold transition hover:brightness-110">
                    + Tambah pelanggan
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        {{-- Search & Cascading Filters --}}
        <div class="space-y-3 border-b border-slate-200 p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-4">
                <div class="sm:col-span-3">
                    <label for="customer-search" class="sr-only">Cari pelanggan</label>
                    <input
                        id="customer-search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama, HP, alamat, desa, POP, OLT, PON, ODC, ODP, port..."
                        class="block min-h-10 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"
                    >
                </div>
                <div>
                    <label for="customer-status-filter" class="sr-only">Filter status</label>
                    <select id="customer-status-filter" wire:model.live="status" class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="all">Semua status</option>
                        @foreach ($statuses as $customerStatus)
                            <option value="{{ $customerStatus->value }}">{{ $customerStatus->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-3 lg:grid-cols-7">
                <div>
                    <label for="customer-area-filter" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">1. Wilayah</label>
                    <select id="customer-area-filter" wire:model.live="areaId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="">Semua wilayah</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}">{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="customer-village-filter" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">2. Desa</label>
                    <select id="customer-village-filter" wire:model.live="villageId" @disabled($areaId === '') class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs disabled:opacity-50 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="">{{ $areaId === '' ? 'Pilih wilayah dulu' : 'Semua desa' }}</option>
                        @foreach ($villages as $village)
                            <option value="{{ $village->id }}">{{ $village->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="customer-pop-filter" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">3. POP</label>
                    <select id="customer-pop-filter" wire:model.live="popId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="">Semua POP</option>
                        @foreach ($pops as $pop)
                            <option value="{{ $pop->id }}">{{ $pop->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="customer-olt-filter" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">4. OLT</label>
                    <select id="customer-olt-filter" wire:model.live="oltId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="">Semua OLT</option>
                        @foreach ($olts as $olt)
                            <option value="{{ $olt->id }}">{{ $olt->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="customer-pon-filter" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">5. PON</label>
                    <select id="customer-pon-filter" wire:model.live="ponId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="">Semua PON</option>
                        @foreach ($pons as $pon)
                            <option value="{{ $pon->id }}">{{ $pon->olt?->name ? $pon->olt->name.' — ' : '' }}P{{ $pon->pon_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="customer-odc-filter" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">6. ODC</label>
                    <select id="customer-odc-filter" wire:model.live="odcId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="">Semua ODC</option>
                        @foreach ($odcs as $odc)
                            <option value="{{ $odc->id }}">{{ $odc->name }} ({{ $odc->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="customer-odp-filter" class="mb-1 block text-[11px] font-semibold uppercase tracking-wide text-slate-500">7. ODP</label>
                    <select id="customer-odp-filter" wire:model.live="odpId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="">Semua ODP</option>
                        @foreach ($odps as $odp)
                            <option value="{{ $odp->id }}">{{ $odp->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                <span>Urutan filter: Wilayah &rarr; Desa &rarr; POP &rarr; OLT &rarr; PON &rarr; ODC &rarr; ODP</span>
                <span wire:loading.delay class="font-medium text-sky-700">Memuat data pelanggan...</span>
            </div>
        </div>

        {{-- Desktop Table --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Pelanggan</th>
                        <th class="px-5 py-3 font-semibold">Kontak &amp; Alamat</th>
                        <th class="px-5 py-3 font-semibold">Jalur Jaringan</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($customers as $customer)
                        @php
                            $statusTone = match ($customer->status) {
                                \App\Enums\CustomerStatus::Active => 'bg-emerald-50 text-emerald-800',
                                \App\Enums\CustomerStatus::Isolated => 'bg-amber-50 text-amber-800',
                                \App\Enums\CustomerStatus::Pending => 'bg-sky-50 text-sky-800',
                                \App\Enums\CustomerStatus::Inactive => 'bg-slate-100 text-slate-600',
                            };
                            $connectedOdp = $customer->odpPort?->odp;
                            $hasCustomerCoords = $customer->latitude !== null && $customer->longitude !== null;
                            $hasOdpCoords = ! $hasCustomerCoords && $connectedOdp && $connectedOdp->latitude !== null && $connectedOdp->longitude !== null;
                            $mapLat = $hasCustomerCoords ? $customer->latitude : ($hasOdpCoords ? $connectedOdp->latitude : null);
                            $mapLng = $hasCustomerCoords ? $customer->longitude : ($hasOdpCoords ? $connectedOdp->longitude : null);
                            $mapLabel = $hasOdpCoords ? 'Peta ODP' : 'Peta';
                            $mapTitle = $hasCustomerCoords
                                ? 'Buka lokasi pelanggan di Google Maps'
                                : ($hasOdpCoords ? 'GPS pelanggan belum diisi — buka lokasi ODP di Google Maps' : null);
                            $internalMapUrl = $hasCustomerCoords
                                ? route('odps.map', ['layerFilter' => 'customers', 'search' => $customer->name])
                                : ($hasOdpCoords ? route('odps.map', ['layerFilter' => 'odps', 'search' => $connectedOdp->code]) : null);
                        @endphp
                        <tr wire:key="customer-row-{{ $customer->id }}" class="hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <a href="{{ route('customers.show', $customer) }}" class="font-semibold text-slate-900 hover:text-sky-700">{{ $customer->name }}</a>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600">
                                <p class="font-medium text-slate-800">{{ $customer->phone ?: '—' }}</p>
                                @if ($customer->address)
                                    <p class="mt-0.5 line-clamp-1 max-w-xs text-slate-500">{{ $customer->address }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600">
                                @if ($customer->odpPort && $customer->odpPort->odp)
                                    <p class="font-semibold text-slate-900">{{ $customer->odpPort->odp->name }} &middot; Port {{ $customer->odpPort->port_number }}</p>
                                    <p class="mt-0.5 text-[11px] text-slate-500">
                                        {{ $customer->area?->code ?? '—' }}@if ($customer->village) / {{ $customer->village->name }}@endif
                                        @if ($customer->odpPort->odp->pon?->olt?->pop) &rarr; {{ $customer->odpPort->odp->pon->olt->pop->name }}@endif
                                        &rarr; {{ $customer->odpPort->odp->pon?->olt?->name ?? '—' }} P{{ $customer->odpPort->odp->pon?->pon_number ?? '—' }}
                                        @if ($customer->odpPort->odp->odc) &rarr; <span class="font-semibold text-amber-700 dark:text-amber-300">{{ $customer->odpPort->odp->odc->name }}</span>@endif
                                    </p>
                                @else
                                    <span class="text-slate-400">Belum terhubung ke port</span>
                                    <p class="mt-0.5 text-slate-500">{{ $customer->area?->name ?? '—' }}@if ($customer->village) &middot; Desa {{ $customer->village->name }}@endif</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="flex flex-col items-start gap-1.5">
                                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusTone }}">
                                        {{ $customer->status->label() }}
                                    </span>
                                    @if ($customer->rx_power_dbm !== null)
                                        <x-optical-badge :value="$customer->rx_power_dbm" label="RX ONU" />
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <x-map-action-button
                                        :latitude="$mapLat"
                                        :longitude="$mapLng"
                                        :label="$mapLabel"
                                        :title="$mapTitle"
                                    />
                                    <x-action-dropdown width="w-52" buttonClass="inline-flex min-h-9 items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        <a href="{{ route('customers.show', $customer) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        @if ($internalMapUrl)
                                            <a href="{{ $internalMapUrl }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-sky-700 hover:bg-sky-50">
                                                {{ $hasOdpCoords ? 'Lihat ODP di Peta Jaringan' : 'Lihat di Peta Jaringan' }}
                                            </a>
                                        @endif
                                        @if ($canManage)
                                            <a href="{{ route('customers.connection', $customer) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-sky-700 hover:bg-sky-50">Kelola koneksi</a>
                                            <a href="{{ route('customers.edit', $customer) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit</a>
                                            @if ($customer->status !== \App\Enums\CustomerStatus::Inactive)
                                                <button type="button" wire:click="confirmDeactivate({{ $customer->id }})" class="block w-full rounded-lg px-3 py-2 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                                    Nonaktifkan
                                                </button>
                                            @endif
                                        @endif
                                    </x-action-dropdown>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center">
                                <p class="text-sm font-semibold text-slate-700">Belum ada data pelanggan</p>
                                <p class="mt-1 text-xs text-slate-500">Tambahkan pelanggan baru atau sesuaikan kata kunci pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Card List --}}
        <div class="divide-y divide-slate-100 md:hidden">
            @forelse ($customers as $customer)
                @php
                    $cardOdp = $customer->odpPort?->odp;
                    $cardHasCustomerCoords = $customer->latitude !== null && $customer->longitude !== null;
                    $cardHasOdpCoords = ! $cardHasCustomerCoords && $cardOdp && $cardOdp->latitude !== null && $cardOdp->longitude !== null;
                    $cardMapLat = $cardHasCustomerCoords ? $customer->latitude : ($cardHasOdpCoords ? $cardOdp->latitude : null);
                    $cardMapLng = $cardHasCustomerCoords ? $customer->longitude : ($cardHasOdpCoords ? $cardOdp->longitude : null);
                    $cardMapLabel = $cardHasOdpCoords ? 'Peta ODP' : 'Peta';
                    $cardMapTitle = $cardHasCustomerCoords
                        ? 'Buka lokasi pelanggan di Google Maps'
                        : ($cardHasOdpCoords ? 'GPS pelanggan belum diisi — buka lokasi ODP di Google Maps' : null);
                @endphp
                <article wire:key="customer-card-{{ $customer->id }}" class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('customers.show', $customer) }}" class="block truncate text-sm font-bold text-slate-900 hover:text-sky-700">{{ $customer->name }}</a>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $customer->status->label() }}</span>
                    </div>
                    <div class="text-xs text-slate-600">
                        <p>{{ $customer->phone ?: 'Tanpa nomor HP' }} &middot; {{ $customer->area?->name ?? '—' }}</p>
                        @if ($customer->odpPort && $customer->odpPort->odp)
                            <p class="mt-0.5 font-medium text-slate-800">{{ $customer->odpPort->odp->name }} · Port {{ $customer->odpPort->port_number }}</p>
                        @else
                            <p class="mt-0.5 text-slate-400">Belum terhubung port ODP</p>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <a href="{{ route('customers.show', $customer) }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">Detail</a>
                        <x-map-action-button
                            :latitude="$cardMapLat"
                            :longitude="$cardMapLng"
                            :label="$cardMapLabel"
                            :title="$cardMapTitle"
                        />
                        @if ($canManage)
                            <a href="{{ route('customers.connection', $customer) }}" class="inline-flex min-h-9 items-center rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-800">Koneksi</a>
                            <a href="{{ route('customers.edit', $customer) }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">Edit</a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="px-4 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada data pelanggan</p>
                    <p class="mt-1 text-xs text-slate-500">Data pelanggan akan tampil setelah ditambahkan.</p>
                </div>
            @endforelse
        </div>

        @if ($customers->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">{{ $customers->links() }}</div>
        @endif
    </div>

    <x-confirm-modal
        :open="$confirmingDeactivateId !== null"
        title="Nonaktifkan pelanggan"
        :message="'Yakin ingin menonaktifkan '.$confirmingDeactivateName.'? Port ODP yang sedang ditempati akan dilepas menjadi tersedia.'"
        confirmAction="deactivateConfirmed"
        cancelAction="cancelDeactivate"
        confirmLabel="Ya, nonaktifkan"
    />
</section>

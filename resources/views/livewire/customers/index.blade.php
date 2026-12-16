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
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-6">
                <div class="sm:col-span-2">
                    <label for="customer-search" class="sr-only">Cari pelanggan</label>
                    <input
                        id="customer-search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama, HP, alamat, ODP, OLT, PON, port..."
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
                <div>
                    <label for="customer-area-filter" class="sr-only">Filter wilayah</label>
                    <select id="customer-area-filter" wire:model.live="areaId" class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="">Semua wilayah</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}">{{ $area->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="customer-olt-filter" class="sr-only">Filter OLT</label>
                    <select id="customer-olt-filter" wire:model.live="oltId" class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="">Semua OLT</option>
                        @foreach ($olts as $olt)
                            <option value="{{ $olt->id }}">{{ $olt->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label for="customer-pon-filter" class="sr-only">Filter PON</label>
                        <select id="customer-pon-filter" wire:model.live="ponId" class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                            <option value="">PON</option>
                            @foreach ($pons as $pon)
                                <option value="{{ $pon->id }}">{{ $pon->olt?->name ? $pon->olt->name.' ' : '' }}P{{ $pon->pon_number }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="customer-odp-filter" class="sr-only">Filter ODP</label>
                        <select id="customer-odp-filter" wire:model.live="odpId" class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                            <option value="">ODP</option>
                            @foreach ($odps as $odp)
                                <option value="{{ $odp->id }}">{{ $odp->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>
            <div wire:loading.delay class="text-xs font-medium text-sky-700">Memuat data pelanggan...</div>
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
                                    <p class="mt-0.5 text-slate-500">{{ $customer->odpPort->odp->pon?->olt?->name ?? '—' }} &middot; PON {{ $customer->odpPort->odp->pon?->pon_number ?? '—' }}</p>
                                @else
                                    <span class="text-slate-400">Belum terhubung ke port</span>
                                    <p class="mt-0.5 text-slate-500">{{ $customer->area?->name ?? '—' }}</p>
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
                                <div x-data="{ open: false }" class="relative inline-block text-left">
                                    <button type="button" @click="open = !open" @click.outside="open = false" class="inline-flex min-h-9 items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        Aksi <span aria-hidden="true">&#9662;</span>
                                    </button>
                                    <div x-cloak x-show="open" x-transition class="absolute right-0 z-20 mt-1.5 w-48 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-lg">
                                        <a href="{{ route('customers.show', $customer) }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        @if ($canManage)
                                            <a href="{{ route('customers.connection', $customer) }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-sky-700 hover:bg-sky-50">Kelola koneksi</a>
                                            <a href="{{ route('customers.edit', $customer) }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit</a>
                                            @if ($customer->status !== \App\Enums\CustomerStatus::Inactive)
                                                <button type="button" wire:click="confirmDeactivate({{ $customer->id }})" @click="open = false" class="block w-full rounded-lg px-3 py-2 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                                    Nonaktifkan
                                                </button>
                                            @endif
                                        @endif
                                    </div>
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

<section class="space-y-6">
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
            <a href="{{ route('odps.map') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                Peta ODP
            </a>
            @if ($canManage)
                <a href="{{ route('odps.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-sky-700 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-sky-800">
                    + Tambah ODP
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
        {{-- Search & Filters --}}
        <div class="space-y-3 border-b border-slate-200 p-4">
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-5">
                <div>
                    <label for="odp-search" class="sr-only">Cari ODP</label>
                    <input
                        id="odp-search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari kode, nama, alamat..."
                        class="block min-h-10 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"
                    >
                </div>
                <div>
                    <label for="odp-area-filter" class="sr-only">Filter wilayah</label>
                    <select id="odp-area-filter" wire:model.live="areaId" class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="">Semua wilayah</option>
                        @foreach ($areas as $area)
                            <option value="{{ $area->id }}">{{ $area->name }} ({{ $area->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="odp-olt-filter" class="sr-only">Filter OLT</label>
                    <select id="odp-olt-filter" wire:model.live="oltId" class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="">Semua OLT</option>
                        @foreach ($olts as $olt)
                            <option value="{{ $olt->id }}">{{ $olt->name }} ({{ $olt->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="odp-pon-filter" class="sr-only">Filter PON</label>
                    <select id="odp-pon-filter" wire:model.live="ponId" class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="">Semua PON</option>
                        @foreach ($pons as $pon)
                            <option value="{{ $pon->id }}">{{ $pon->olt?->name ? $pon->olt->name.' — ' : '' }}PON {{ $pon->pon_number }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="odp-status-filter" class="sr-only">Filter status</label>
                    <select id="odp-status-filter" wire:model.live="status" class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                        <option value="all">Semua status</option>
                        <option value="active">Active</option>
                        <option value="maintenance">Maintenance</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
            </div>
            <div wire:loading.delay class="text-xs font-medium text-sky-700">Memuat data ODP...</div>
        </div>

        {{-- Desktop Table --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">ODP</th>
                        <th class="px-5 py-3 font-semibold">Jalur PON / OLT / Wilayah</th>
                        <th class="px-5 py-3 font-semibold">Kapasitas Port</th>
                        <th class="px-5 py-3 font-semibold">Status &amp; Kondisi</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($odps as $odp)
                        @php
                            $cap = $capacities[$odp->id] ?? ['total_ports' => 0, 'available_ports' => 0, 'utilization_percentage' => 0, 'classification' => 'unconfigured', 'label' => 'Belum ada port'];
                            $capTone = match ($cap['classification']) {
                                'available' => 'bg-emerald-50 text-emerald-800',
                                'near_full' => 'bg-amber-50 text-amber-800',
                                'full' => 'bg-rose-50 text-rose-800',
                                'maintenance' => 'bg-slate-200 text-slate-800',
                                default => 'bg-slate-100 text-slate-600',
                            };
                        @endphp
                        <tr wire:key="odp-row-{{ $odp->id }}" class="hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <a href="{{ route('odps.show', $odp) }}" class="font-semibold text-slate-900 hover:text-sky-700">{{ $odp->name }}</a>
                                <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $odp->code }}</p>
                                @if ($odp->address)
                                    <p class="mt-0.5 line-clamp-1 max-w-xs text-xs text-slate-500">{{ $odp->address }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600">
                                <p class="font-semibold text-slate-800">PON {{ $odp->pon?->pon_number ?? '—' }}</p>
                                <p class="mt-0.5">{{ $odp->pon?->olt?->name ?? '—' }}</p>
                                <p class="mt-0.5 text-slate-500">{{ $odp->pon?->olt?->area?->name ?? '—' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-xs">
                                <p class="font-semibold text-slate-900">{{ $cap['available_ports'] }} / {{ $cap['total_ports'] }} tersedia</p>
                                <p class="mt-0.5 text-slate-500">Pemakaian {{ $cap['utilization_percentage'] }}%</p>
                                @if ($odp->has_additional_splitter)
                                    <span class="mt-1 inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 ring-1 ring-amber-200 ring-inset">
                                        Splitter {{ $odp->additional_splitter_ratio ?: 'Tambahan' }}
                                    </span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $capTone }}">
                                    {{ $cap['label'] }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <div x-data="{ open: false }" class="relative inline-block text-left">
                                    <button type="button" @click="open = !open" @click.outside="open = false" class="inline-flex min-h-9 items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                                        Aksi <span aria-hidden="true">&#9662;</span>
                                    </button>
                                    <div x-cloak x-show="open" x-transition class="absolute right-0 z-20 mt-1.5 w-48 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-lg">
                                        <a href="{{ route('odps.show', $odp) }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail ODP</a>
                                        <a href="{{ route('odps.ports', $odp) }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Manajemen port</a>
                                        @if ($canManage)
                                            <a href="{{ route('odps.edit', $odp) }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit ODP</a>
                                            <button type="button" wire:click="toggleActive({{ $odp->id }})" @click="open = false" class="block w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 hover:bg-slate-100">
                                                {{ $odp->status === \App\Enums\OdpStatus::Active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                            <button type="button" wire:click="confirmDelete({{ $odp->id }})" @click="open = false" class="block w-full rounded-lg px-3 py-2 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50">
                                                Hapus
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-12 text-center">
                                <p class="text-sm font-semibold text-slate-700">Belum ada data ODP</p>
                                <p class="mt-1 text-xs text-slate-500">Tambahkan ODP baru atau sesuaikan filter pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Card List --}}
        <div class="divide-y divide-slate-100 md:hidden">
            @forelse ($odps as $odp)
                @php
                    $cap = $capacities[$odp->id] ?? ['total_ports' => 0, 'available_ports' => 0, 'utilization_percentage' => 0, 'classification' => 'unconfigured', 'label' => 'Belum ada port'];
                @endphp
                <article wire:key="odp-card-{{ $odp->id }}" class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('odps.show', $odp) }}" class="block truncate text-sm font-bold text-slate-900 hover:text-sky-700">{{ $odp->name }}</a>
                            <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $odp->code }}</p>
                        </div>
                        <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-700">{{ $cap['label'] }}</span>
                    </div>
                    <div class="text-xs text-slate-600">
                        <p>PON {{ $odp->pon?->pon_number ?? '—' }} &middot; {{ $odp->pon?->olt?->name ?? '—' }} &middot; {{ $odp->pon?->olt?->area?->name ?? '—' }}</p>
                        <p class="mt-0.5 font-medium text-slate-800">{{ $cap['available_ports'] }} / {{ $cap['total_ports'] }} port tersedia ({{ $cap['utilization_percentage'] }}%)</p>
                    </div>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <a href="{{ route('odps.show', $odp) }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">Detail</a>
                        <a href="{{ route('odps.ports', $odp) }}" class="inline-flex min-h-9 items-center rounded-lg border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-800">Port</a>
                        @if ($canManage)
                            <a href="{{ route('odps.edit', $odp) }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">Edit</a>
                        @endif
                    </div>
                </article>
            @empty
                <div class="px-4 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada data ODP</p>
                    <p class="mt-1 text-xs text-slate-500">Data ODP akan muncul setelah ditambahkan.</p>
                </div>
            @endforelse
        </div>

        @if ($odps->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">{{ $odps->links() }}</div>
        @endif
    </div>

    <x-confirm-modal
        :open="$confirmingDeleteId !== null"
        title="Hapus ODP"
        :message="'Yakin ingin menghapus ODP '.$confirmingDeleteName.'? ODP yang memiliki port atau riwayat tidak dapat dihapus.'"
    />
</section>

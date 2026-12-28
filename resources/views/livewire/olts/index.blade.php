<section class="space-y-3 sm:space-y-6">
    <x-page-header
        eyebrow="Manajemen Jaringan"
        title="Manajemen OLT"
        description="Kelola perangkat Optical Line Terminal beserta wilayah layanan dan daftar PON."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'OLT'],
        ]"
    >
        @can('olts.create')
            <x-slot:actions>
                <a href="{{ route('olts.create') }}" class="noc-box-blue inline-flex min-h-8 items-center justify-center rounded-xl px-3 py-1.5 text-xs font-bold transition hover:brightness-110 sm:min-h-10 sm:px-4 sm:py-2 sm:text-sm">
                    + Tambah OLT
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    <x-window-panel
        title="Manajemen OLT"
        code="olts.tbl"
        :paginator="$olts"
        unit="OLT"
    >
        <x-slot:toolbar>
            @php
                $activeOltFilters = collect([$areaId, $popId])->filter(fn ($v) => $v !== '')->count() + ($status !== 'all' ? 1 : 0);
            @endphp
            <div x-data="{ filterOpen: false }" class="flex flex-col gap-2 sm:gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-1 flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:gap-3">
                    <div class="flex w-full items-center gap-2 sm:max-w-xs">
                        <label for="olt-search" class="sr-only">Cari OLT</label>
                        <input
                            id="olt-search"
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari nama, kode, wilayah, POP, alamat..."
                            class="block min-h-9 w-full flex-1 rounded-xl border border-slate-300 px-3 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:px-3.5 sm:py-2 sm:text-sm"
                        >
                        <button
                            type="button"
                            @click="filterOpen = !filterOpen"
                            class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-xl border px-3 text-xs font-semibold transition sm:hidden {{ $activeOltFilters > 0 ? 'border-sky-400 bg-sky-50 text-sky-800 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-300' : 'border-slate-300 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200' }}"
                        >
                            <span>Filter</span>
                            @if ($activeOltFilters > 0)
                                <span class="noc-box-blue rounded-full px-1.5 py-0.5 font-mono text-[10px]">{{ $activeOltFilters }}</span>
                            @endif
                        </button>
                    </div>
                    <div :class="filterOpen ? 'flex flex-col gap-2' : 'hidden sm:contents'" class="sm:contents">
                    <div class="w-full sm:w-52">
                        <label for="olt-area-filter" class="sr-only">Filter wilayah</label>
                        <select
                            id="olt-area-filter"
                            wire:model.live="areaId"
                            class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:py-2 sm:text-sm"
                        >
                            <option value="">Semua wilayah</option>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}">{{ $area->name }} ({{ $area->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full sm:w-48">
                        <label for="olt-pop-filter" class="sr-only">Filter POP</label>
                        <select
                            id="olt-pop-filter"
                            wire:model.live="popId"
                            class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:py-2 sm:text-sm"
                        >
                            <option value="">Semua POP</option>
                            @foreach ($pops as $pop)
                                <option value="{{ $pop->id }}">{{ $pop->name }} ({{ $pop->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full sm:w-40">
                        <label for="olt-status-filter" class="sr-only">Filter status</label>
                        <select
                            id="olt-status-filter"
                            wire:model.live="status"
                            class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:py-2 sm:text-sm"
                        >
                            <option value="all">Semua status</option>
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                    </div>
                </div>
                <div wire:loading.delay class="text-xs font-medium text-sky-700">Memuat data...</div>
            </div>
        </x-slot:toolbar>

        <x-slot:table>
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="sticky top-0 z-10 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 shadow-[0_1px_0_0_rgba(148,163,184,0.2)]">
                    <tr class="divide-x divide-slate-200/70">
                        <th class="px-4 py-3 font-semibold">OLT</th>
                        <th class="px-4 py-3 font-semibold">Wilayah &amp; POP</th>
                        <th class="px-4 py-3 font-semibold">Perangkat / IP</th>
                        <th class="px-4 py-3 font-semibold">Jumlah PON</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($olts as $olt)
                        <tr wire:key="olt-row-{{ $olt->id }}" class="divide-x divide-slate-100 hover:bg-slate-50/70">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('olts.show', $olt) }}" class="font-semibold text-slate-900 hover:text-sky-700">{{ $olt->name }}</a>
                                <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $olt->code }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-slate-700">
                                @if ($olt->area)
                                    <a href="{{ route('areas.show', $olt->area) }}" class="font-medium hover:text-sky-700">{{ $olt->area->name }}</a>
                                @else
                                    —
                                @endif
                                @if ($olt->pop)
                                    <p class="mt-0.5 text-xs text-slate-500">
                                        POP: <a href="{{ route('pops.show', $olt->pop) }}" class="font-medium text-sky-700 hover:underline">{{ $olt->pop->name }}</a>
                                    </p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600">
                                <p class="font-medium text-slate-800">{{ trim(($olt->brand ?? '').' '.($olt->model ?? '')) ?: '—' }}</p>
                                @if ($olt->ip_address)
                                    <p class="mt-0.5 font-mono text-slate-500">{{ $olt->ip_address }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono font-semibold text-slate-900">{{ $olt->pons_count }} PON</td>
                            <td class="whitespace-nowrap px-4 py-3.5"><x-status-badge :active="$olt->is_active" /></td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <x-map-action-button
                                        :latitude="$olt->latitude"
                                        :longitude="$olt->longitude"
                                        title="Buka lokasi OLT di Google Maps"
                                    />
                                    <x-action-dropdown>
                                        <a href="{{ route('olts.show', $olt) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        @can('olts.edit')
                                            <a href="{{ route('olts.edit', $olt) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit</a>
                                            <button
                                                type="button"
                                                wire:click="toggleStatus({{ $olt->id }})"
                                                class="block w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 hover:bg-slate-100"
                                            >
                                                {{ $olt->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        @endcan
                                        @can('olts.delete')
                                            <button
                                                type="button"
                                                wire:click="confirmDelete({{ $olt->id }})"
                                                class="block w-full rounded-lg px-3 py-2 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50"
                                            >
                                                Hapus
                                            </button>
                                        @endcan
                                    </x-action-dropdown>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <p class="text-sm font-semibold text-slate-700">Belum ada data OLT</p>
                                <p class="mt-1 text-xs text-slate-500">Tambahkan perangkat OLT baru atau sesuaikan filter pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-slot:table>

        <x-slot:grid>
            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($olts as $olt)
                    <article wire:key="olt-card-{{ $olt->id }}" class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/70 transition hover:border-sky-400">
                        <div class="noc-stripe-blue h-1 w-full"></div>
                        <div class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('olts.show', $olt) }}" class="block truncate text-sm font-bold text-slate-900 hover:text-sky-700">{{ $olt->name }}</a>
                                    <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $olt->code }}</p>
                                </div>
                                <x-status-badge :active="$olt->is_active" />
                            </div>
                            <div class="text-xs text-slate-600">
                                <p>Wilayah: <span class="font-semibold text-slate-800">{{ $olt->area?->name ?? '—' }}</span></p>
                                @if ($olt->pop)
                                    <p class="mt-0.5">POP: <a href="{{ route('pops.show', $olt->pop) }}" class="font-semibold text-sky-700 hover:underline">{{ $olt->pop->name }}</a></p>
                                @endif
                                <p class="mt-0.5 font-mono">{{ $olt->pons_count }} PON @if ($olt->ip_address) &middot; IP {{ $olt->ip_address }} @endif</p>
                            </div>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <a href="{{ route('olts.show', $olt) }}" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">Detail</a>
                                <x-map-action-button
                                    :latitude="$olt->latitude"
                                    :longitude="$olt->longitude"
                                    title="Buka lokasi OLT di Google Maps"
                                    :compact="true"
                                />
                                @can('olts.edit')
                                    <a href="{{ route('olts.edit', $olt) }}" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">Edit</a>
                                    <button type="button" wire:click="toggleStatus({{ $olt->id }})" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">
                                        {{ $olt->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                @endcan
                                @can('olts.delete')
                                    <button type="button" wire:click="confirmDelete({{ $olt->id }})" class="inline-flex min-h-8 items-center rounded-lg border border-rose-200 bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700">
                                        Hapus
                                    </button>
                                @endcan
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full px-4 py-10 text-center">
                        <p class="text-sm font-semibold text-slate-700">Belum ada data OLT</p>
                        <p class="mt-1 text-xs text-slate-500">Data perangkat OLT akan tampil di sini.</p>
                    </div>
                @endforelse
            </div>
        </x-slot:grid>
    </x-window-panel>

    <x-confirm-modal
        :open="$confirmingDeleteId !== null"
        title="Hapus OLT"
        :message="'Yakin ingin menghapus OLT '.$confirmingDeleteName.'?'"
        :deletePlan="$deletePlan"
        :selectedOptions="$deleteOptions"
        :modalError="$deleteModalError"
    />
</section>

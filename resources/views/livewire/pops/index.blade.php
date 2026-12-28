<section class="space-y-3 sm:space-y-6">
    <x-page-header
        eyebrow="Manajemen Jaringan"
        title="Manajemen POP"
        description="Kelola Point of Presence (server site) sebagai induk OLT di masing-masing wilayah layanan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'POP'],
        ]"
    >
        @can('pops.create')
            <x-slot:actions>
                <a href="{{ route('pops.create') }}" class="noc-box-blue inline-flex min-h-8 items-center justify-center rounded-xl px-3 py-1.5 text-xs font-bold transition hover:brightness-110 sm:min-h-10 sm:px-4 sm:py-2 sm:text-sm">
                    + Tambah POP
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    <x-window-panel title="Manajemen POP" code="pops.tbl" :paginator="$pops" unit="POP">
        <x-slot:toolbar>
            @php
                $activePopFilters = ($areaId !== '' ? 1 : 0) + ($status !== 'all' ? 1 : 0);
            @endphp
            <div x-data="{ filterOpen: false }" class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:justify-between sm:gap-3">
                <div class="flex flex-1 flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:gap-3">
                    <div class="flex w-full items-center gap-2 sm:max-w-xs">
                        <label for="pop-search" class="sr-only">Cari POP</label>
                        <input id="pop-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama, kode, wilayah, alamat..." class="block min-h-9 w-full flex-1 rounded-xl border border-slate-300 px-3 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:px-3.5 sm:py-2 sm:text-sm">
                        <button
                            type="button"
                            @click="filterOpen = !filterOpen"
                            class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-xl border px-3 text-xs font-semibold transition sm:hidden {{ $activePopFilters > 0 ? 'border-sky-400 bg-sky-50 text-sky-800 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-300' : 'border-slate-300 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200' }}"
                        >
                            <span>Filter</span>
                            @if ($activePopFilters > 0)
                                <span class="noc-box-blue rounded-full px-1.5 py-0.5 font-mono text-[10px]">{{ $activePopFilters }}</span>
                            @endif
                        </button>
                    </div>
                    <div :class="filterOpen ? 'flex flex-col gap-2' : 'hidden sm:contents'" class="sm:contents">
                    <div class="w-full sm:w-52">
                        <label for="pop-area-filter" class="sr-only">Filter wilayah</label>
                        <select id="pop-area-filter" wire:model.live="areaId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:py-2 sm:text-sm">
                            <option value="">Semua wilayah</option>
                            @foreach ($areas as $area)
                                <option value="{{ $area->id }}">{{ $area->name }} ({{ $area->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full sm:w-44">
                        <label for="pop-status-filter" class="sr-only">Filter status</label>
                        <select id="pop-status-filter" wire:model.live="status" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:py-2 sm:text-sm">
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
                        <th class="px-4 py-3 font-semibold">POP</th>
                        <th class="px-4 py-3 font-semibold">Wilayah</th>
                        <th class="px-4 py-3 font-semibold">Perangkat</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pops as $pop)
                        <tr wire:key="pop-row-{{ $pop->id }}" class="divide-x divide-slate-100 hover:bg-slate-50/70">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('pops.show', $pop) }}" class="font-semibold text-slate-900 hover:text-sky-700">{{ $pop->name }}</a>
                                <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $pop->code }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-slate-700">
                                @if ($pop->area)
                                    <a href="{{ route('areas.show', $pop->area) }}" class="font-medium hover:text-sky-700">{{ $pop->area->name }} ({{ $pop->area->code }})</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600">
                                <span class="font-mono font-semibold text-slate-900">{{ $pop->olts_count }}</span> OLT &middot;
                                <span class="font-mono font-semibold text-slate-900">{{ $pop->pons_count }}</span> PON
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5"><x-status-badge :active="$pop->is_active" /></td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <x-map-action-button
                                        :latitude="$pop->latitude"
                                        :longitude="$pop->longitude"
                                        title="Buka lokasi POP di Google Maps"
                                    />
                                    <x-action-dropdown>
                                        <a href="{{ route('pops.show', $pop) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        @can('pops.edit')
                                            <a href="{{ route('pops.edit', $pop) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit</a>
                                            <button type="button" wire:click="toggleStatus({{ $pop->id }})" class="block w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 hover:bg-slate-100">
                                                {{ $pop->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        @endcan
                                        @can('pops.delete')
                                            <button type="button" wire:click="confirmDelete({{ $pop->id }})" class="block w-full rounded-lg px-3 py-2 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                                        @endcan
                                    </x-action-dropdown>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center"><p class="text-sm font-semibold text-slate-700">Belum ada data POP</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-slot:table>

        <x-slot:grid>
            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($pops as $pop)
                    <article wire:key="pop-card-{{ $pop->id }}" class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/70 transition hover:border-sky-400">
                        <div class="noc-stripe-blue h-1 w-full"></div>
                        <div class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <a href="{{ route('pops.show', $pop) }}" class="block truncate text-sm font-bold text-slate-900 hover:text-sky-700">{{ $pop->name }}</a>
                                    <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $pop->code }}</p>
                                </div>
                                <x-status-badge :active="$pop->is_active" />
                            </div>
                            <p class="text-xs text-slate-600">{{ $pop->area?->name ?? '—' }} &middot; <strong class="font-mono">{{ $pop->olts_count }}</strong> OLT &middot; <strong class="font-mono">{{ $pop->pons_count }}</strong> PON</p>
                            <div class="flex flex-wrap gap-2">
                                <a href="{{ route('pops.show', $pop) }}" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">Detail</a>
                                <x-map-action-button
                                    :latitude="$pop->latitude"
                                    :longitude="$pop->longitude"
                                    title="Buka lokasi POP di Google Maps"
                                    :compact="true"
                                />
                                @can('pops.edit')
                                    <a href="{{ route('pops.edit', $pop) }}" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">Edit</a>
                                @endcan
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full px-4 py-10 text-center text-sm text-slate-500">Belum ada data POP.</div>
                @endforelse
            </div>
        </x-slot:grid>
    </x-window-panel>

    <x-confirm-modal
        :open="$confirmingDeleteId !== null"
        title="Hapus POP"
        :message="'Yakin ingin menghapus POP '.$confirmingDeleteName.'?'"
        :deletePlan="$deletePlan"
        :selectedOptions="$deleteOptions"
        :modalError="$deleteModalError"
    />
</section>

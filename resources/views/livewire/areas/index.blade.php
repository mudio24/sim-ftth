<section class="space-y-3 sm:space-y-6">
    <x-page-header
        eyebrow="Manajemen Jaringan"
        title="Manajemen wilayah"
        description="Kelola wilayah layanan FTTH beserta pemantauan perangkat OLT dan ODP terkait."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Wilayah'],
        ]"
    >
        @can('areas.create')
            <x-slot:actions>
                <a href="{{ route('areas.create') }}" class="noc-box-blue inline-flex min-h-8 items-center justify-center rounded-xl px-3 py-1.5 text-xs font-bold transition hover:brightness-110 sm:min-h-10 sm:px-4 sm:py-2 sm:text-sm">
                    + Tambah wilayah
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
        title="Manajemen Wilayah"
        code="areas.tbl"
        :paginator="$areas"
        unit="wilayah"
    >
        <x-slot:toolbar>
            <div x-data="{ filterOpen: false }" class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-3">
                <div class="flex flex-1 flex-col gap-2 sm:flex-row sm:items-center sm:gap-3">
                    <div class="flex w-full items-center gap-2 sm:max-w-xs">
                        <label for="area-search" class="sr-only">Cari wilayah</label>
                        <input
                            id="area-search"
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari nama, kode, desa, atau kecamatan..."
                            class="block min-h-9 w-full flex-1 rounded-xl border border-slate-300 px-3 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:px-3.5 sm:py-2 sm:text-sm"
                        >
                        <button
                            type="button"
                            @click="filterOpen = !filterOpen"
                            class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-xl border px-3 text-xs font-semibold transition sm:hidden {{ $status !== 'all' ? 'border-sky-400 bg-sky-50 text-sky-800 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-300' : 'border-slate-300 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200' }}"
                        >
                            <span>Status</span>
                        </button>
                    </div>
                    <div :class="filterOpen ? 'block' : 'hidden sm:block'" class="w-full sm:w-44">
                        <label for="area-status-filter" class="sr-only">Filter status</label>
                        <select
                            id="area-status-filter"
                            wire:model.live="status"
                            class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:py-2 sm:text-sm"
                        >
                            <option value="all">Semua status</option>
                            <option value="active">Aktif</option>
                            <option value="inactive">Nonaktif</option>
                        </select>
                    </div>
                </div>
                <div wire:loading.delay class="text-xs font-medium text-sky-700">Memuat data...</div>
            </div>
        </x-slot:toolbar>

        <x-slot:table>
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="sticky top-0 z-10 bg-slate-50 text-xs uppercase tracking-wide text-slate-500 shadow-[0_1px_0_0_rgba(148,163,184,0.2)]">
                    <tr class="divide-x divide-slate-200/70">
                        <th class="px-4 py-3 font-semibold">Wilayah</th>
                        <th class="px-4 py-3 font-semibold">Kode</th>
                        <th class="px-4 py-3 font-semibold">Cakupan Desa</th>
                        <th class="px-4 py-3 font-semibold">Perangkat</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($areas as $area)
                        <tr wire:key="area-row-{{ $area->id }}" class="divide-x divide-slate-100 hover:bg-slate-50/70">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('areas.show', $area) }}" class="font-semibold text-slate-900 hover:text-sky-700">{{ $area->name }}</a>
                                @if ($area->description)
                                    <p class="mt-0.5 line-clamp-1 max-w-md text-xs text-slate-500">{{ $area->description }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-bold text-slate-700">{{ $area->code }}</td>
                            <td class="px-4 py-3.5 text-xs text-slate-600">
                                <span class="font-mono font-bold text-sky-700">{{ $area->villages_count }}</span> desa
                                @if ($area->villages->isNotEmpty())
                                    <p class="mt-0.5 line-clamp-1 max-w-xs text-[11px] text-slate-500">
                                        {{ $area->villages->take(4)->pluck('name')->join(', ') }}@if ($area->villages_count > 4) , +{{ $area->villages_count - 4 }} lainnya @endif
                                    </p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-xs text-slate-600">
                                <span class="font-mono font-semibold text-slate-900">{{ $area->pops_count }}</span> POP &middot;
                                <span class="font-mono font-semibold text-slate-900">{{ $area->olts_count }}</span> OLT &middot;
                                <span class="font-mono font-semibold text-slate-900">{{ $area->odps_count }}</span> ODP
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <x-status-badge :active="$area->is_active" />
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <x-action-dropdown>
                                    <a href="{{ route('areas.show', $area) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                    @can('areas.edit')
                                        <a href="{{ route('areas.edit', $area) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit</a>
                                        <button
                                            type="button"
                                            wire:click="toggleStatus({{ $area->id }})"
                                            class="block w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 hover:bg-slate-100"
                                        >
                                            {{ $area->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    @endcan
                                    @can('areas.delete')
                                        <button
                                            type="button"
                                            wire:click="confirmDelete({{ $area->id }})"
                                            class="block w-full rounded-lg px-3 py-2 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50"
                                        >
                                            Hapus
                                        </button>
                                    @endcan
                                </x-action-dropdown>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center">
                                <p class="text-sm font-semibold text-slate-700">Belum ada data wilayah</p>
                                <p class="mt-1 text-xs text-slate-500">Tambahkan wilayah layanan terlebih dahulu atau ubah kata kunci pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-slot:table>

        <x-slot:grid>
            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($areas as $area)
                    <article wire:key="area-card-{{ $area->id }}" class="flex flex-col justify-between overflow-hidden rounded-xl border border-slate-200 bg-slate-50/70 transition hover:border-sky-400">
                        <div class="noc-stripe-blue h-1 w-full"></div>
                        <div class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('areas.show', $area) }}" class="block truncate text-sm font-bold text-slate-900 hover:text-sky-700">{{ $area->name }}</a>
                                    <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $area->code }}</p>
                                </div>
                                <x-status-badge :active="$area->is_active" />
                            </div>
                            <p class="text-xs text-slate-600"><strong class="font-mono">{{ $area->villages_count }}</strong> Desa &middot; <strong class="font-mono">{{ $area->pops_count }}</strong> POP &middot; <strong class="font-mono">{{ $area->olts_count }}</strong> OLT &middot; <strong class="font-mono">{{ $area->odps_count }}</strong> ODP</p>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <a href="{{ route('areas.show', $area) }}" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">Detail</a>
                                @can('areas.edit')
                                    <a href="{{ route('areas.edit', $area) }}" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">Edit</a>
                                    <button type="button" wire:click="toggleStatus({{ $area->id }})" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">
                                        {{ $area->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                @endcan
                                @can('areas.delete')
                                    <button type="button" wire:click="confirmDelete({{ $area->id }})" class="inline-flex min-h-8 items-center rounded-lg border border-rose-200 bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700">
                                        Hapus
                                    </button>
                                @endcan
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full px-4 py-10 text-center">
                        <p class="text-sm font-semibold text-slate-700">Belum ada data wilayah</p>
                        <p class="mt-1 text-xs text-slate-500">Data wilayah yang ditambahkan akan muncul di daftar ini.</p>
                    </div>
                @endforelse
            </div>
        </x-slot:grid>
    </x-window-panel>

    <x-confirm-modal
        :open="$confirmingDeleteId !== null"
        title="Hapus wilayah"
        :message="'Yakin ingin menghapus wilayah '.$confirmingDeleteName.'?'"
        :deletePlan="$deletePlan"
        :selectedOptions="$deleteOptions"
        :modalError="$deleteModalError"
    />
</section>

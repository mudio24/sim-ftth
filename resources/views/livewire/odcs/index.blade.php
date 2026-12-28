<section class="space-y-3 sm:space-y-6">
    <x-page-header
        eyebrow="Manajemen Jaringan"
        title="Manajemen ODC"
        description="Kelola Optical Distribution Cabinet di antara PON OLT dan titik ODP."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'ODC'],
        ]"
    >
        @can('odcs.create')
            <x-slot:actions>
                <a href="{{ route('odcs.create') }}" class="noc-box-blue inline-flex min-h-8 items-center justify-center rounded-xl px-3 py-1.5 text-xs font-bold transition hover:brightness-110 sm:min-h-10 sm:px-4 sm:py-2 sm:text-sm">
                    + Tambah ODC
                </a>
            </x-slot:actions>
        @endcan
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">{{ $errorMessage }}</div>
    @endif

    <x-window-panel title="Manajemen ODC" code="odcs.tbl" :paginator="$odcs" unit="ODC">
        <x-slot:toolbar>
            @php
                $activeOdcFilters = collect([$areaId, $popId, $oltId, $ponId])->filter(fn ($v) => $v !== '')->count() + ($status !== 'all' ? 1 : 0);
            @endphp
            <div x-data="{ filterOpen: false }" class="grid grid-cols-1 gap-2 sm:gap-3 md:grid-cols-6">
                <div class="flex items-center gap-2 md:block">
                    <input type="search" wire:model.live.debounce.300ms="search" placeholder="Cari ODC, kode, desa, POP..." class="block min-h-9 w-full flex-1 rounded-xl border border-slate-300 px-3 py-1.5 text-xs sm:min-h-10 sm:px-3.5 sm:py-2 sm:text-sm">
                    <button
                        type="button"
                        @click="filterOpen = !filterOpen"
                        class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-xl border px-3 text-xs font-semibold transition md:hidden {{ $activeOdcFilters > 0 ? 'border-sky-400 bg-sky-50 text-sky-800 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-300' : 'border-slate-300 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200' }}"
                    >
                        <span>Filter</span>
                        @if ($activeOdcFilters > 0)
                            <span class="noc-box-blue rounded-full px-1.5 py-0.5 font-mono text-[10px]">{{ $activeOdcFilters }}</span>
                        @endif
                    </button>
                </div>
                <div :class="filterOpen ? 'grid' : 'hidden md:contents'" class="grid-cols-2 gap-2 md:contents">
                    <select wire:model.live="areaId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs sm:min-h-10 sm:px-3 sm:py-2 sm:text-sm">
                        <option value="">Semua wilayah</option>
                        @foreach ($areas as $area) <option value="{{ $area->id }}">{{ $area->name }}</option> @endforeach
                    </select>
                    <select wire:model.live="popId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs sm:min-h-10 sm:px-3 sm:py-2 sm:text-sm">
                        <option value="">Semua POP</option>
                        @foreach ($pops as $pop) <option value="{{ $pop->id }}">{{ $pop->name }}</option> @endforeach
                    </select>
                    <select wire:model.live="oltId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs sm:min-h-10 sm:px-3 sm:py-2 sm:text-sm">
                        <option value="">Semua OLT</option>
                        @foreach ($olts as $olt) <option value="{{ $olt->id }}">{{ $olt->name }}</option> @endforeach
                    </select>
                    <select wire:model.live="ponId" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs sm:min-h-10 sm:px-3 sm:py-2 sm:text-sm">
                        <option value="">Semua PON</option>
                        @foreach ($pons as $pon) <option value="{{ $pon->id }}">{{ $pon->olt?->name }} — P{{ $pon->pon_number }}</option> @endforeach
                    </select>
                    <select wire:model.live="status" class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-2.5 py-1.5 text-xs sm:min-h-10 sm:px-3 sm:py-2 sm:text-sm">
                        <option value="all">Semua status</option>
                        @foreach ($statuses as $st) <option value="{{ $st->value }}">{{ $st->label() }}</option> @endforeach
                    </select>
                </div>
            </div>
        </x-slot:toolbar>

        <x-slot:table>
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="sticky top-0 z-10 bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr class="divide-x divide-slate-200/70">
                        <th class="px-4 py-3 font-semibold">ODC</th>
                        <th class="px-4 py-3 font-semibold">Jalur Hulu (Wilayah → POP → OLT → PON)</th>
                        <th class="px-4 py-3 font-semibold">Splitter / Redaman</th>
                        <th class="px-4 py-3 font-semibold">Jumlah ODP</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($odcs as $odc)
                        <tr wire:key="odc-row-{{ $odc->id }}" class="divide-x divide-slate-100 hover:bg-slate-50/70">
                            <td class="px-4 py-3.5">
                                <a href="{{ route('odcs.show', $odc) }}" class="font-semibold text-slate-900 hover:text-sky-700">{{ $odc->name }}</a>
                                <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $odc->code }}</p>
                                @if ($odc->village)
                                    <p class="mt-0.5 text-[11px] text-sky-700">Desa {{ $odc->village->name }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3.5 text-xs text-slate-600">
                                <p class="font-semibold text-slate-800">{{ $odc->area?->code ?? '—' }} &rarr; {{ $odc->pon?->olt?->pop?->name ?? 'Tanpa POP' }}</p>
                                <p class="mt-0.5">{{ $odc->pon?->olt?->name ?? '—' }} &middot; PON {{ $odc->pon?->pon_number ?? '—' }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                <span class="font-mono font-semibold">{{ $odc->splitter_ratio ?: '—' }}</span> ({{ $odc->port_capacity }} port)
                                @if ($odc->in_power_dbm !== null || $odc->out_power_dbm !== null)
                                    <div class="mt-1 flex flex-wrap gap-1.5">
                                        @if ($odc->in_power_dbm !== null) <x-optical-badge :value="$odc->in_power_dbm" label="IN" /> @endif
                                        @if ($odc->out_power_dbm !== null) <x-optical-badge :value="$odc->out_power_dbm" label="OUT" /> @endif
                                    </div>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono font-semibold">{{ $odc->odps_count }} ODP</td>
                            <td class="whitespace-nowrap px-4 py-3.5"><span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold">{{ $odc->status->label() }}</span></td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-2">
                                    <x-map-action-button
                                        :latitude="$odc->latitude"
                                        :longitude="$odc->longitude"
                                        title="Buka lokasi ODC di Google Maps"
                                    />
                                    <x-action-dropdown width="w-40">
                                        <a href="{{ route('odcs.show', $odc) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        @can('odcs.edit')
                                            <a href="{{ route('odcs.edit', $odc) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit</a>
                                        @endcan
                                        @can('odcs.delete')
                                            <button type="button" wire:click="confirmDelete({{ $odc->id }})" class="block w-full rounded-lg px-3 py-2 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50">Hapus</button>
                                        @endcan
                                    </x-action-dropdown>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-sm text-slate-500">Belum ada data ODC.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </x-slot:table>

        <x-slot:grid>
            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($odcs as $odc)
                    <article wire:key="odc-card-{{ $odc->id }}" class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/70 transition hover:border-amber-400">
                        <div class="noc-stripe-amber h-1 w-full"></div>
                        <div class="space-y-2.5 p-4">
                            <div class="flex items-start justify-between gap-2">
                                <div class="min-w-0">
                                    <a href="{{ route('odcs.show', $odc) }}" class="block truncate text-sm font-bold text-slate-900">{{ $odc->name }}</a>
                                    <p class="font-mono text-xs text-slate-500">{{ $odc->code }}</p>
                                </div>
                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-bold">{{ $odc->status->label() }}</span>
                            </div>
                            <p class="text-xs text-slate-600">{{ $odc->pon?->olt?->pop?->name ?? $odc->area?->name }} &middot; {{ $odc->pon?->olt?->name }} P{{ $odc->pon?->pon_number }} &middot; <strong class="font-mono">{{ $odc->odps_count }}</strong> ODP</p>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <a href="{{ route('odcs.show', $odc) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">Detail</a>
                                <x-map-action-button
                                    :latitude="$odc->latitude"
                                    :longitude="$odc->longitude"
                                    title="Buka lokasi ODC di Google Maps"
                                    :compact="true"
                                />
                                @can('odcs.edit')
                                    <a href="{{ route('odcs.edit', $odc) }}" class="rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">Edit</a>
                                @endcan
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full px-4 py-10 text-center text-sm text-slate-500">Belum ada data ODC.</div>
                @endforelse
            </div>
        </x-slot:grid>
    </x-window-panel>

    <x-confirm-modal
        :open="$confirmingDeleteId !== null"
        title="Hapus ODC"
        :message="'Yakin ingin menghapus ODC '.$confirmingDeleteName.'?'"
        :deletePlan="$deletePlan"
        :selectedOptions="$deleteOptions"
        :modalError="$deleteModalError"
    />
</section>

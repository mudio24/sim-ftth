<section class="space-y-3 sm:space-y-6">
    <x-page-header
        eyebrow="Manajemen Jaringan"
        title="Manajemen PON"
        description="Kelola port PON pada masing-masing OLT beserta pemantauan jumlah ODP terhubung."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'PON'],
        ]"
    >
        @can('pons.create')
            <x-slot:actions>
                <a href="{{ route('pons.create') }}" class="noc-box-blue inline-flex min-h-8 items-center justify-center rounded-xl px-3 py-1.5 text-xs font-bold transition hover:brightness-110 sm:min-h-10 sm:px-4 sm:py-2 sm:text-sm">
                    + Tambah PON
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
        title="Manajemen PON"
        code="pons.tbl"
        :paginator="$pons"
        unit="PON"
    >
        <x-slot:toolbar>
            @php
                $activePonFilters = ($oltId !== '' ? 1 : 0) + ($status !== 'all' ? 1 : 0);
            @endphp
            <div x-data="{ filterOpen: false }" class="flex flex-col gap-2 sm:gap-3 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-1 flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center sm:gap-3">
                    <div class="flex w-full items-center gap-2 sm:max-w-xs">
                        <label for="pon-search" class="sr-only">Cari PON</label>
                        <input
                            id="pon-search"
                            type="search"
                            wire:model.live.debounce.300ms="search"
                            placeholder="Cari nomor PON, label, atau OLT..."
                            class="block min-h-9 w-full flex-1 rounded-xl border border-slate-300 px-3 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:px-3.5 sm:py-2 sm:text-sm"
                        >
                        <button
                            type="button"
                            @click="filterOpen = !filterOpen"
                            class="inline-flex min-h-9 shrink-0 items-center gap-1.5 rounded-xl border px-3 text-xs font-semibold transition sm:hidden {{ $activePonFilters > 0 ? 'border-sky-400 bg-sky-50 text-sky-800 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-300' : 'border-slate-300 bg-white text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200' }}"
                        >
                            <span>Filter</span>
                            @if ($activePonFilters > 0)
                                <span class="noc-box-blue rounded-full px-1.5 py-0.5 font-mono text-[10px]">{{ $activePonFilters }}</span>
                            @endif
                        </button>
                    </div>
                    <div :class="filterOpen ? 'flex flex-col gap-2' : 'hidden sm:contents'" class="sm:contents">
                    <div class="w-full sm:w-56">
                        <label for="pon-olt-filter" class="sr-only">Filter OLT</label>
                        <select
                            id="pon-olt-filter"
                            wire:model.live="oltId"
                            class="block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs focus:border-sky-600 focus:outline-none sm:min-h-10 sm:py-2 sm:text-sm"
                        >
                            <option value="">Semua OLT</option>
                            @foreach ($olts as $olt)
                                <option value="{{ $olt->id }}">{{ $olt->name }} ({{ $olt->code }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="w-full sm:w-44">
                        <label for="pon-status-filter" class="sr-only">Filter status</label>
                        <select
                            id="pon-status-filter"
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
                        <th class="px-4 py-3 font-semibold">Nomor PON</th>
                        <th class="px-4 py-3 font-semibold">Nama / Label</th>
                        <th class="px-4 py-3 font-semibold">OLT Induk</th>
                        <th class="px-4 py-3 font-semibold">SFP / TX Power</th>
                        <th class="px-4 py-3 font-semibold">Jumlah ODP</th>
                        <th class="px-4 py-3 font-semibold">Status</th>
                        <th class="px-4 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pons as $pon)
                        <tr wire:key="pon-row-{{ $pon->id }}" class="divide-x divide-slate-100 hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <a href="{{ route('pons.show', $pon) }}" class="font-mono font-bold text-slate-900 hover:text-sky-700">PON {{ $pon->pon_number }}</a>
                            </td>
                            <td class="px-4 py-3.5 text-slate-700">{{ $pon->label ?: '—' }}</td>
                            <td class="px-4 py-3.5">
                                @if ($pon->olt)
                                    <a href="{{ route('olts.show', $pon->olt) }}" class="font-medium text-sky-700 hover:text-sky-900">{{ $pon->olt->name }}</a>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $pon->olt->code }}@if ($pon->olt->area) &middot; {{ $pon->olt->area->name }} @endif</p>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-xs">
                                <span class="font-mono text-slate-700">{{ $pon->sfp_type ?: '—' }}</span>
                                @if ($pon->sfp_tx_power_dbm !== null)
                                    <span class="ml-1.5 font-mono font-semibold text-sky-700">{{ $pon->sfp_tx_power_dbm }} dBm</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono font-semibold text-slate-900">{{ $pon->odps_count }} ODP</td>
                            <td class="whitespace-nowrap px-4 py-3.5"><x-status-badge :active="$pon->is_active" /></td>
                            <td class="whitespace-nowrap px-4 py-3.5 text-right">
                                <x-action-dropdown>
                                    <a href="{{ route('pons.show', $pon) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                    @can('pons.edit')
                                        <a href="{{ route('pons.edit', $pon) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit</a>
                                        <button
                                            type="button"
                                            wire:click="toggleStatus({{ $pon->id }})"
                                            class="block w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 hover:bg-slate-100"
                                        >
                                            {{ $pon->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    @endcan
                                    @can('pons.delete')
                                        <button
                                            type="button"
                                            wire:click="confirmDelete({{ $pon->id }})"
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
                            <td colspan="7" class="px-5 py-12 text-center">
                                <p class="text-sm font-semibold text-slate-700">Belum ada data PON</p>
                                <p class="mt-1 text-xs text-slate-500">Tambahkan PON pada OLT yang sudah tersedia atau ubah filter pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </x-slot:table>

        <x-slot:grid>
            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 xl:grid-cols-3">
                @forelse ($pons as $pon)
                    <article wire:key="pon-card-{{ $pon->id }}" class="overflow-hidden rounded-xl border border-slate-200 bg-slate-50/70 transition hover:border-sky-400">
                        <div class="noc-stripe-blue h-1 w-full"></div>
                        <div class="space-y-3 p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="min-w-0">
                                    <a href="{{ route('pons.show', $pon) }}" class="block truncate font-mono text-sm font-bold text-slate-900 hover:text-sky-700">PON {{ $pon->pon_number }}</a>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $pon->label ?: 'Tanpa label' }}</p>
                                </div>
                                <x-status-badge :active="$pon->is_active" />
                            </div>
                            <div class="text-xs text-slate-600">
                                <p>OLT: <span class="font-semibold text-slate-800">{{ $pon->olt?->name ?? '—' }}</span></p>
                                <p class="mt-0.5 font-mono">{{ $pon->odps_count }} ODP terhubung @if ($pon->sfp_type) &middot; {{ $pon->sfp_type }} @endif</p>
                            </div>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <a href="{{ route('pons.show', $pon) }}" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">Detail</a>
                                @can('pons.edit')
                                    <a href="{{ route('pons.edit', $pon) }}" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">Edit</a>
                                    <button type="button" wire:click="toggleStatus({{ $pon->id }})" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 text-xs font-semibold text-slate-700">
                                        {{ $pon->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                    </button>
                                @endcan
                                @can('pons.delete')
                                    <button type="button" wire:click="confirmDelete({{ $pon->id }})" class="inline-flex min-h-8 items-center rounded-lg border border-rose-200 bg-rose-50 px-3 py-1 text-xs font-semibold text-rose-700">
                                        Hapus
                                    </button>
                                @endcan
                            </div>
                        </div>
                    </article>
                @empty
                    <div class="col-span-full px-4 py-10 text-center">
                        <p class="text-sm font-semibold text-slate-700">Belum ada data PON</p>
                        <p class="mt-1 text-xs text-slate-500">Data PON akan tampil setelah ditambahkan.</p>
                    </div>
                @endforelse
            </div>
        </x-slot:grid>
    </x-window-panel>

    <x-confirm-modal
        :open="$confirmingDeleteId !== null"
        title="Hapus PON"
        :message="'Yakin ingin menghapus '.$confirmingDeleteLabel.'?'"
        :deletePlan="$deletePlan"
        :selectedOptions="$deleteOptions"
        :modalError="$deleteModalError"
    />
</section>

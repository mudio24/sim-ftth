<section class="space-y-6">
    <x-page-header
        eyebrow="Manajemen Jaringan"
        title="Manajemen wilayah"
        description="Kelola wilayah layanan FTTH beserta pemantauan perangkat OLT dan ODP terkait."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Wilayah'],
        ]"
    >
        @if ($canManage)
            <x-slot:actions>
                <a href="{{ route('areas.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-sky-700 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-sky-800">
                    + Tambah wilayah
                </a>
            </x-slot:actions>
        @endif
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        {{-- Search & Filter --}}
        <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <div class="w-full sm:max-w-xs">
                    <label for="area-search" class="sr-only">Cari wilayah</label>
                    <input
                        id="area-search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama atau kode wilayah..."
                        class="block min-h-10 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"
                    >
                </div>
                <div class="w-full sm:w-44">
                    <label for="area-status-filter" class="sr-only">Filter status</label>
                    <select
                        id="area-status-filter"
                        wire:model.live="status"
                        class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"
                    >
                        <option value="all">Semua status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>
            </div>
            <div wire:loading.delay class="text-xs font-medium text-sky-700">Memuat data...</div>
        </div>

        {{-- Desktop Table --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Wilayah</th>
                        <th class="px-5 py-3 font-semibold">Kode</th>
                        <th class="px-5 py-3 font-semibold">Perangkat</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($areas as $area)
                        <tr wire:key="area-row-{{ $area->id }}" class="hover:bg-slate-50/70">
                            <td class="px-5 py-4">
                                <a href="{{ route('areas.show', $area) }}" class="font-semibold text-slate-900 hover:text-sky-700">{{ $area->name }}</a>
                                @if ($area->description)
                                    <p class="mt-0.5 line-clamp-1 max-w-md text-xs text-slate-500">{{ $area->description }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 font-mono text-xs font-semibold text-slate-700">{{ $area->code }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-600">
                                <span class="font-semibold text-slate-900">{{ $area->olts_count }}</span> OLT &middot;
                                <span class="font-semibold text-slate-900">{{ $area->odps_count }}</span> ODP
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <x-status-badge :active="$area->is_active" />
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <div x-data="{ open: false }" class="relative inline-block text-left">
                                    <button
                                        type="button"
                                        @click="open = !open"
                                        @click.outside="open = false"
                                        class="inline-flex min-h-9 items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50"
                                    >
                                        Aksi
                                        <span aria-hidden="true">&#9662;</span>
                                    </button>
                                    <div
                                        x-cloak
                                        x-show="open"
                                        x-transition
                                        class="absolute right-0 z-20 mt-1.5 w-44 rounded-xl border border-slate-200 bg-white p-1.5 text-left shadow-lg"
                                    >
                                        <a href="{{ route('areas.show', $area) }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        @if ($canManage)
                                            <a href="{{ route('areas.edit', $area) }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit</a>
                                            <button
                                                type="button"
                                                wire:click="toggleStatus({{ $area->id }})"
                                                @click="open = false"
                                                class="block w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 hover:bg-slate-100"
                                            >
                                                {{ $area->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="confirmDelete({{ $area->id }})"
                                                @click="open = false"
                                                class="block w-full rounded-lg px-3 py-2 text-left text-xs font-semibold text-rose-700 hover:bg-rose-50"
                                            >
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
                                <p class="text-sm font-semibold text-slate-700">Belum ada data wilayah</p>
                                <p class="mt-1 text-xs text-slate-500">Tambahkan wilayah layanan terlebih dahulu atau ubah kata kunci pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Card List --}}
        <div class="divide-y divide-slate-100 md:hidden">
            @forelse ($areas as $area)
                <article wire:key="area-card-{{ $area->id }}" class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('areas.show', $area) }}" class="block truncate text-sm font-bold text-slate-900 hover:text-sky-700">{{ $area->name }}</a>
                            <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $area->code }}</p>
                        </div>
                        <x-status-badge :active="$area->is_active" />
                    </div>
                    <p class="text-xs text-slate-600">{{ $area->olts_count }} OLT &middot; {{ $area->odps_count }} ODP</p>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <a href="{{ route('areas.show', $area) }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">Detail</a>
                        @if ($canManage)
                            <a href="{{ route('areas.edit', $area) }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">Edit</a>
                            <button type="button" wire:click="toggleStatus({{ $area->id }})" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                {{ $area->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                            <button type="button" wire:click="confirmDelete({{ $area->id }})" class="inline-flex min-h-9 items-center rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700">
                                Hapus
                            </button>
                        @endif
                    </div>
                </article>
            @empty
                <div class="px-4 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada data wilayah</p>
                    <p class="mt-1 text-xs text-slate-500">Data wilayah yang ditambahkan akan muncul di daftar ini.</p>
                </div>
            @endforelse
        </div>

        @if ($areas->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">{{ $areas->links() }}</div>
        @endif
    </div>

    <x-confirm-modal
        :open="$confirmingDeleteId !== null"
        title="Hapus wilayah"
        :message="'Yakin ingin menghapus wilayah '.$confirmingDeleteName.'? Wilayah yang masih memiliki perangkat terkait tidak dapat dihapus.'"
    />
</section>

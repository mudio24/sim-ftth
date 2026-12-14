<section class="space-y-6">
    <x-page-header
        eyebrow="Manajemen Jaringan"
        title="Manajemen PON"
        description="Kelola port PON pada masing-masing OLT beserta pemantauan jumlah ODP terhubung."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'PON'],
        ]"
    >
        @if ($canManage)
            <x-slot:actions>
                <a href="{{ route('pons.create') }}" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-sky-700 px-4 py-2 text-sm font-semibold text-white shadow-xs hover:bg-sky-800">
                    + Tambah PON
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
        {{-- Search & Filters --}}
        <div class="flex flex-col gap-3 border-b border-slate-200 p-4 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:flex-wrap sm:items-center">
                <div class="w-full sm:max-w-xs">
                    <label for="pon-search" class="sr-only">Cari PON</label>
                    <input
                        id="pon-search"
                        type="search"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nomor PON, label, atau OLT..."
                        class="block min-h-10 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"
                    >
                </div>
                <div class="w-full sm:w-56">
                    <label for="pon-olt-filter" class="sr-only">Filter OLT</label>
                    <select
                        id="pon-olt-filter"
                        wire:model.live="oltId"
                        class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"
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
                        <th class="px-5 py-3 font-semibold">Nomor PON</th>
                        <th class="px-5 py-3 font-semibold">Nama / Label</th>
                        <th class="px-5 py-3 font-semibold">OLT Induk</th>
                        <th class="px-5 py-3 font-semibold">Jumlah ODP</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pons as $pon)
                        <tr wire:key="pon-row-{{ $pon->id }}" class="hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-4">
                                <a href="{{ route('pons.show', $pon) }}" class="font-semibold text-slate-900 hover:text-sky-700">PON {{ $pon->pon_number }}</a>
                            </td>
                            <td class="px-5 py-4 text-slate-700">{{ $pon->label ?: '—' }}</td>
                            <td class="px-5 py-4">
                                @if ($pon->olt)
                                    <a href="{{ route('olts.show', $pon->olt) }}" class="font-medium text-sky-700 hover:text-sky-900">{{ $pon->olt->name }}</a>
                                    <p class="mt-0.5 text-xs text-slate-500">{{ $pon->olt->code }}@if ($pon->olt->area) &middot; {{ $pon->olt->area->name }} @endif</p>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 font-semibold text-slate-900">{{ $pon->odps_count }} ODP</td>
                            <td class="whitespace-nowrap px-5 py-4"><x-status-badge :active="$pon->is_active" /></td>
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
                                        <a href="{{ route('pons.show', $pon) }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                        @if ($canManage)
                                            <a href="{{ route('pons.edit', $pon) }}" class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit</a>
                                            <button
                                                type="button"
                                                wire:click="toggleStatus({{ $pon->id }})"
                                                @click="open = false"
                                                class="block w-full rounded-lg px-3 py-2 text-left text-xs font-medium text-slate-700 hover:bg-slate-100"
                                            >
                                                {{ $pon->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                            <button
                                                type="button"
                                                wire:click="confirmDelete({{ $pon->id }})"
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
                            <td colspan="6" class="px-5 py-12 text-center">
                                <p class="text-sm font-semibold text-slate-700">Belum ada data PON</p>
                                <p class="mt-1 text-xs text-slate-500">Tambahkan PON pada OLT yang sudah tersedia atau ubah filter pencarian.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Card List --}}
        <div class="divide-y divide-slate-100 md:hidden">
            @forelse ($pons as $pon)
                <article wire:key="pon-card-{{ $pon->id }}" class="space-y-3 p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <a href="{{ route('pons.show', $pon) }}" class="block truncate text-sm font-bold text-slate-900 hover:text-sky-700">PON {{ $pon->pon_number }}</a>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $pon->label ?: 'Tanpa label' }}</p>
                        </div>
                        <x-status-badge :active="$pon->is_active" />
                    </div>
                    <div class="text-xs text-slate-600">
                        <p>OLT: <span class="font-semibold text-slate-800">{{ $pon->olt?->name ?? '—' }}</span></p>
                        <p class="mt-0.5">{{ $pon->odps_count }} ODP terhubung</p>
                    </div>
                    <div class="flex flex-wrap gap-2 pt-1">
                        <a href="{{ route('pons.show', $pon) }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">Detail</a>
                        @if ($canManage)
                            <a href="{{ route('pons.edit', $pon) }}" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">Edit</a>
                            <button type="button" wire:click="toggleStatus({{ $pon->id }})" class="inline-flex min-h-9 items-center rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700">
                                {{ $pon->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                            </button>
                            <button type="button" wire:click="confirmDelete({{ $pon->id }})" class="inline-flex min-h-9 items-center rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700">
                                Hapus
                            </button>
                        @endif
                    </div>
                </article>
            @empty
                <div class="px-4 py-10 text-center">
                    <p class="text-sm font-semibold text-slate-700">Belum ada data PON</p>
                    <p class="mt-1 text-xs text-slate-500">Data PON akan tampil setelah ditambahkan.</p>
                </div>
            @endforelse
        </div>

        @if ($pons->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">{{ $pons->links() }}</div>
        @endif
    </div>

    <x-confirm-modal
        :open="$confirmingDeleteId !== null"
        title="Hapus PON"
        :message="'Yakin ingin menghapus '.$confirmingDeleteLabel.'? PON yang masih memiliki ODP tidak dapat dihapus.'"
    />
</section>

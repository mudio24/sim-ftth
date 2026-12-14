<section class="space-y-6">
    <x-page-header
        eyebrow="Detail Wilayah"
        :title="$area->name"
        :description="'Kode wilayah: '.$area->code"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Wilayah', 'url' => route('areas.index')],
            ['label' => $area->name],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('areas.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Daftar wilayah</a>
            @if ($canManage)
                <a href="{{ route('areas.edit', $area) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
                <button type="button" wire:click="toggleStatus" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    {{ $area->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
                <button type="button" wire:click="confirmDelete" class="inline-flex min-h-10 items-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">Hapus</button>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- Device Summary --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total OLT</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $area->olts_count }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total ODP</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $area->odps_count }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total pelanggan</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $area->customers_count }}</p>
        </article>
    </div>

    {{-- Area Info --}}
    <dl class="grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 sm:grid-cols-2">
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama wilayah</dt>
            <dd class="mt-2 font-semibold text-slate-900">{{ $area->name }}</dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kode wilayah</dt>
            <dd class="mt-2 font-mono font-semibold text-slate-900">{{ $area->code }}</dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt>
            <dd class="mt-2"><x-status-badge :active="$area->is_active" /></dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Terakhir diperbarui</dt>
            <dd class="mt-2 text-sm text-slate-700">{{ $area->updated_at?->format('d M Y H:i') ?? '—' }}</dd>
        </div>
        <div class="bg-white p-5 sm:col-span-2">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi</dt>
            <dd class="mt-2 text-sm leading-6 text-slate-700">{{ $area->description ?: 'Tidak ada deskripsi.' }}</dd>
        </div>
    </dl>

    {{-- Related OLTs --}}
    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar OLT di wilayah ini</h2>
                <p class="mt-0.5 text-sm text-slate-500">Perangkat OLT yang terdaftar pada wilayah {{ $area->name }}.</p>
            </div>
            @if ($canManage)
                <a href="{{ route('olts.create', ['area_id' => $area->id]) }}" class="inline-flex min-h-9 items-center rounded-xl bg-sky-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-sky-800">
                    + Tambah OLT
                </a>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-6 py-3 font-semibold">Nama OLT</th>
                        <th class="px-6 py-3 font-semibold">Kode</th>
                        <th class="px-6 py-3 font-semibold">Merek / Model</th>
                        <th class="px-6 py-3 font-semibold">Jumlah PON</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($olts as $olt)
                        <tr>
                            <td class="whitespace-nowrap px-6 py-3.5">
                                <a href="{{ route('olts.show', $olt) }}" class="font-semibold text-sky-700 hover:text-sky-900">{{ $olt->name }}</a>
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 font-mono text-xs text-slate-700">{{ $olt->code }}</td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-slate-600">{{ trim(($olt->brand ?? '').' '.($olt->model ?? '')) ?: '—' }}</td>
                            <td class="whitespace-nowrap px-6 py-3.5 font-semibold text-slate-800">{{ $olt->pons_count }}</td>
                            <td class="whitespace-nowrap px-6 py-3.5"><x-status-badge :active="$olt->is_active" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada perangkat OLT di wilayah ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($olts->hasPages())
            <div class="border-t border-slate-200 px-6 py-4">{{ $olts->links() }}</div>
        @endif
    </article>

    <x-confirm-modal
        :open="$confirmingDelete"
        title="Hapus wilayah"
        :message="'Yakin ingin menghapus wilayah '.$area->name.'?'"
    />
</section>

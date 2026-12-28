<section class="space-y-6">
    <x-page-header
        eyebrow="Detail POP"
        :title="$pop->name"
        :description="'Kode POP: '.$pop->code.' · Wilayah: '.($pop->area?->name ?? '—')"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'POP', 'url' => route('pops.index')],
            ['label' => $pop->name],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('pops.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">&larr; Daftar POP</a>
            @can('pops.edit')
                <a href="{{ route('pops.edit', $pop) }}" class="noc-box-blue inline-flex min-h-10 items-center rounded-xl px-4 py-2 text-sm font-bold">Edit</a>
                <button type="button" wire:click="toggleStatus" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">
                    {{ $pop->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
            @endcan
            @can('pops.delete')
                <button type="button" wire:click="confirmDelete" class="inline-flex min-h-10 items-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white">Hapus</button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">{{ $errorMessage }}</div>
    @endif

    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
        <article class="noc-box-blue rounded-2xl p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-sky-100">Total OLT</p>
            <p class="mt-2 font-mono text-2xl font-extrabold">{{ $pop->olts_count }}</p>
        </article>
        <article class="noc-box-amber rounded-2xl p-5">
            <p class="text-xs font-bold uppercase tracking-wider text-slate-900">Total PON</p>
            <p class="mt-2 font-mono text-2xl font-extrabold text-slate-950">{{ $pop->pons_count }}</p>
        </article>
        <article class="noc-card p-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status POP</p>
            <div class="mt-2"><x-status-badge :active="$pop->is_active" /></div>
        </article>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
        <dl class="grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 sm:grid-cols-2">
            <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Wilayah</dt><dd class="mt-2 font-semibold">@if ($pop->area)<a href="{{ route('areas.show', $pop->area) }}" class="text-sky-700">{{ $pop->area->name }} ({{ $pop->area->code }})</a>@else — @endif</dd></div>
            <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kode POP</dt><dd class="mt-2 font-mono font-semibold">{{ $pop->code }}</dd></div>
            <div class="bg-white p-5 sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alamat</dt><dd class="mt-2 text-sm">{{ $pop->address ?: 'Alamat belum diisi.' }}</dd></div>
            <div class="bg-white p-5 sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi</dt><dd class="mt-2 text-sm">{{ $pop->description ?: 'Tidak ada deskripsi.' }}</dd></div>
        </dl>

        <article class="noc-card p-5">
            <h2 class="text-sm font-bold text-slate-900">Lokasi GPS POP</h2>
            @if ($pop->latitude !== null && $pop->longitude !== null)
                <p class="mt-1 font-mono text-xs text-slate-500">{{ $pop->latitude }}, {{ $pop->longitude }}</p>
                <div class="mt-3 h-52 w-full overflow-hidden rounded-xl border border-slate-200" data-odp-detail-map data-lat="{{ $pop->latitude }}" data-lng="{{ $pop->longitude }}" data-code="{{ $pop->code }}" data-name="{{ $pop->name }}"></div>
            @else
                <p class="mt-3 text-sm text-slate-500">Koordinat GPS POP belum ditentukan.</p>
            @endif
        </article>
    </div>

    <article class="noc-card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
            <h2 class="text-base font-bold text-slate-900">Daftar OLT di POP ini</h2>
            @can('olts.create')
                <a href="{{ route('olts.create', ['area_id' => $pop->area_id, 'pop_id' => $pop->id]) }}" class="noc-box-blue inline-flex min-h-9 items-center rounded-xl px-3.5 py-1.5 text-xs font-bold">+ Tambah OLT</a>
            @endcan
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-6 py-3 font-semibold">Nama OLT</th>
                        <th class="px-6 py-3 font-semibold">Kode</th>
                        <th class="px-6 py-3 font-semibold">Jumlah PON</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($olts as $olt)
                        <tr>
                            <td class="px-6 py-3.5"><a href="{{ route('olts.show', $olt) }}" class="font-semibold text-sky-700">{{ $olt->name }}</a></td>
                            <td class="px-6 py-3.5 font-mono text-xs">{{ $olt->code }}</td>
                            <td class="px-6 py-3.5 font-mono">{{ $olt->pons_count }}</td>
                            <td class="px-6 py-3.5"><x-status-badge :active="$olt->is_active" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-8 text-center text-sm text-slate-500">Belum ada OLT terdaftar pada POP ini.</td></tr>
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
        title="Hapus POP"
        :message="'Yakin ingin menghapus POP '.$pop->name.'?'"
        :deletePlan="$deletePlan"
        :selectedOptions="$deleteOptions"
        :modalError="$deleteModalError"
    />
</section>

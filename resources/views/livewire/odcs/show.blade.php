<section class="space-y-6">
    <x-page-header
        eyebrow="Detail ODC"
        :title="$odc->name"
        :description="'Kode ODC: '.$odc->code"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'ODC', 'url' => route('odcs.index')],
            ['label' => $odc->name],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('odcs.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">&larr; Daftar ODC</a>
            @can('odcs.edit')
                <a href="{{ route('odcs.edit', $odc) }}" class="noc-box-blue inline-flex min-h-10 items-center rounded-xl px-4 py-2 text-sm font-bold">Edit</a>
            @endcan
            @can('odcs.delete')
                <button type="button" wire:click="confirmDelete" class="inline-flex min-h-10 items-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white">Hapus</button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">{{ $errorMessage }}</div>
    @endif

    {{-- Topology Path Banner --}}
    <div class="noc-card overflow-hidden">
        <div class="noc-stripe-mixed h-1 w-full"></div>
        <div class="flex flex-wrap items-center gap-2 px-5 py-3.5 text-xs font-semibold">
            <span class="text-slate-400">Jalur Hulu:</span>
            @if ($odc->area)<a href="{{ route('areas.show', $odc->area) }}" class="rounded-lg bg-sky-50 px-2.5 py-1 text-sky-700">{{ $odc->area->name }}</a><span>&rarr;</span>@endif
            @if ($odc->pon?->olt?->pop)<a href="{{ route('pops.show', $odc->pon->olt->pop) }}" class="rounded-lg bg-sky-50 px-2.5 py-1 text-sky-700">{{ $odc->pon->olt->pop->name }}</a><span>&rarr;</span>@endif
            @if ($odc->pon?->olt)<a href="{{ route('olts.show', $odc->pon->olt) }}" class="rounded-lg bg-sky-50 px-2.5 py-1 text-sky-700">{{ $odc->pon->olt->name }}</a><span>&rarr;</span>@endif
            @if ($odc->pon)<a href="{{ route('pons.show', $odc->pon) }}" class="rounded-lg bg-sky-50 px-2.5 py-1 text-sky-700">PON {{ $odc->pon->pon_number }}</a><span>&rarr;</span>@endif
            <span class="noc-box-amber rounded-lg px-2.5 py-1 font-bold">{{ $odc->name }}</span>
        </div>
    </div>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
        <dl class="grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 sm:grid-cols-2">
            <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase text-slate-500">Kode ODC</dt><dd class="mt-2 font-mono font-semibold">{{ $odc->code }}</dd></div>
            <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase text-slate-500">Status</dt><dd class="mt-2 font-semibold">{{ $odc->status->label() }}</dd></div>
            <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase text-slate-500">Splitter &amp; Kapasitas</dt><dd class="mt-2 font-mono font-semibold">{{ $odc->splitter_ratio ?: '—' }} &middot; {{ $odc->port_capacity }} port</dd></div>
            <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase text-slate-500">Desa Lokasi</dt><dd class="mt-2 font-semibold">{{ $odc->village ? $odc->village->name.($odc->village->district ? ' ('.$odc->village->district.')' : '') : '—' }}</dd></div>
            <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase text-slate-500">IN ODC</dt><dd class="mt-2"><x-optical-badge :value="$odc->in_power_dbm" label="IN ODC" /></dd></div>
            <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase text-slate-500">OUT ODC</dt><dd class="mt-2"><x-optical-badge :value="$odc->out_power_dbm" label="OUT ODC" /></dd></div>
            <div class="bg-white p-5 sm:col-span-2"><dt class="text-xs font-semibold uppercase text-slate-500">Alamat / Deskripsi</dt><dd class="mt-2 text-sm">{{ $odc->address ?: $odc->description ?: '—' }}</dd></div>
        </dl>

        <article class="noc-card p-5">
            <h2 class="text-sm font-bold text-slate-900">Lokasi GPS ODC</h2>
            @if ($odc->latitude !== null && $odc->longitude !== null)
                <p class="mt-1 font-mono text-xs text-slate-500">{{ $odc->latitude }}, {{ $odc->longitude }}</p>
                <div class="mt-3 h-52 w-full overflow-hidden rounded-xl border border-slate-200" data-odp-detail-map data-lat="{{ $odc->latitude }}" data-lng="{{ $odc->longitude }}" data-code="{{ $odc->code }}" data-name="{{ $odc->name }}"></div>
            @else
                <p class="mt-3 text-sm text-slate-500">Koordinat GPS ODC belum ditentukan.</p>
            @endif
        </article>
    </div>

    <article class="noc-card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
            <h2 class="text-base font-bold text-slate-900">Daftar ODP di bawah ODC ini ({{ $odc->odps_count }})</h2>
            @can('odps.create')
                <a href="{{ route('odps.create', ['pon_id' => $odc->pon_id, 'odc_id' => $odc->id]) }}" class="noc-box-blue inline-flex min-h-9 items-center rounded-xl px-3.5 py-1.5 text-xs font-bold">+ Tambah ODP</a>
            @endcan
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase text-slate-500">
                    <tr>
                        <th class="px-6 py-3 font-semibold">Nama ODP</th>
                        <th class="px-6 py-3 font-semibold">Kode</th>
                        <th class="px-6 py-3 font-semibold">Jumlah Port</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($odps as $odp)
                        <tr>
                            <td class="px-6 py-3.5"><a href="{{ route('odps.show', $odp) }}" class="font-semibold text-sky-700">{{ $odp->name }}</a></td>
                            <td class="px-6 py-3.5 font-mono text-xs">{{ $odp->code }}</td>
                            <td class="px-6 py-3.5 font-mono">{{ $odp->ports_count }}</td>
                            <td class="px-6 py-3.5">{{ $odp->status->label() }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-6 py-8 text-center text-sm text-slate-500">Belum ada ODP terhubung ke ODC ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($odps->hasPages())
            <div class="border-t border-slate-200 px-6 py-4">{{ $odps->links() }}</div>
        @endif
    </article>

    <x-confirm-modal
        :open="$confirmingDelete"
        title="Hapus ODC"
        :message="'Yakin ingin menghapus ODC '.$odc->name.'?'"
        :deletePlan="$deletePlan"
        :selectedOptions="$deleteOptions"
        :modalError="$deleteModalError"
    />
</section>

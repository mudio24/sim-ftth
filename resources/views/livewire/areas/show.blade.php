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
            @can('areas.edit')
                <a href="{{ route('areas.edit', $area) }}" class="noc-box-blue inline-flex min-h-10 items-center rounded-xl px-4 py-2 text-sm font-bold">Edit</a>
                <button type="button" wire:click="toggleStatus" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">
                    {{ $area->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
            @endcan
            @can('areas.delete')
                <button type="button" wire:click="confirmDelete" class="inline-flex min-h-10 items-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white">Hapus</button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- Topology & Village Summary --}}
    <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-6">
        <article class="noc-box-amber rounded-2xl p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-slate-900">Desa</p>
            <p class="mt-1.5 font-mono text-2xl font-extrabold text-slate-950">{{ $area->villages_count }}</p>
        </article>
        <article class="noc-box-blue rounded-2xl p-4">
            <p class="text-[11px] font-bold uppercase tracking-wider text-sky-100">POP</p>
            <p class="mt-1.5 font-mono text-2xl font-extrabold">{{ $area->pops_count }}</p>
        </article>
        <article class="noc-card p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">OLT</p>
            <p class="mt-1.5 font-mono text-2xl font-extrabold text-slate-900">{{ $area->olts_count }}</p>
        </article>
        <article class="noc-card p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">ODC</p>
            <p class="mt-1.5 font-mono text-2xl font-extrabold text-slate-900">{{ $area->odcs_count }}</p>
        </article>
        <article class="noc-card p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">ODP</p>
            <p class="mt-1.5 font-mono text-2xl font-extrabold text-slate-900">{{ $area->odps_count }}</p>
        </article>
        <article class="noc-card p-4">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Pelanggan</p>
            <p class="mt-1.5 font-mono text-2xl font-extrabold text-slate-900">{{ $area->customers_count }}</p>
        </article>
    </div>

    {{-- Area Info --}}
    <dl class="grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 sm:grid-cols-2">
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama wilayah</dt><dd class="mt-2 font-semibold text-slate-900">{{ $area->name }}</dd></div>
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Kode wilayah</dt><dd class="mt-2 font-mono font-semibold text-slate-900">{{ $area->code }}</dd></div>
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt><dd class="mt-2"><x-status-badge :active="$area->is_active" /></dd></div>
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Terakhir diperbarui</dt><dd class="mt-2 text-sm text-slate-700">{{ $area->updated_at?->format('d M Y H:i') ?? '—' }}</dd></div>
        <div class="bg-white p-5 sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi</dt><dd class="mt-2 text-sm leading-6 text-slate-700">{{ $area->description ?: 'Tidak ada deskripsi.' }}</dd></div>
    </dl>

    {{-- Complete Villages List & Management --}}
    <article class="noc-card overflow-hidden">
        <div class="noc-stripe-amber h-1 w-full"></div>
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Daftar lengkap desa di wilayah ini ({{ $villages->count() }})</h2>
                <p class="mt-0.5 text-xs text-slate-500">Desa/kelurahan dan kecamatan yang masuk dalam cakupan layanan {{ $area->name }}.</p>
            </div>
            <input type="search" wire:model.live.debounce.250ms="villageSearch" placeholder="Cari desa / kecamatan..." class="block min-h-9 w-full rounded-xl border border-slate-300 px-3 py-1.5 text-xs sm:w-56">
        </div>

        @if ($villageError)
            <div class="mx-6 mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-2.5 text-xs font-semibold text-rose-700">{{ $villageError }}</div>
        @endif

        @can('areas.edit')
            <div class="grid grid-cols-1 items-start gap-4 border-b border-slate-200 bg-slate-50/70 p-5 lg:grid-cols-2">
                <form wire:submit="addVillage" class="space-y-3">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-600">Tambah 1 desa</p>
                    <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                        <input type="text" wire:model="villageName" placeholder="Nama desa *" class="min-h-9 rounded-xl border border-slate-300 px-3 text-xs">
                        <input type="text" wire:model="villageDistrict" placeholder="Kecamatan" class="min-h-9 rounded-xl border border-slate-300 px-3 text-xs">
                        <input type="text" wire:model="villageRegency" placeholder="Kabupaten" class="min-h-9 rounded-xl border border-slate-300 px-3 text-xs">
                        <input type="text" wire:model="villagePostalCode" placeholder="Kode pos (opsional)" class="min-h-9 rounded-xl border border-slate-300 px-3 font-mono text-xs">
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="inline-flex items-center gap-2 text-xs text-slate-700">
                            <input type="checkbox" wire:model="villageIsCovered" class="h-4 w-4 rounded border-slate-300 text-sky-600">
                            Sudah tercover jaringan
                        </label>
                        <button type="submit" class="noc-box-blue rounded-xl px-4 py-1.5 text-xs font-bold">+ Tambah desa</button>
                    </div>
                </form>

                <form wire:submit="addBulkVillages" class="space-y-2.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-600">Input cepat banyak desa (1 baris = 1 desa)</p>
                    <textarea wire:model="bulkVillages" rows="3" placeholder="Format: Nama Desa, Kecamatan, Kabupaten&#10;Contoh:&#10;Lengkongjaya, Pamanukan, Subang&#10;Rancasari, Pamanukan, Subang" class="block w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-xs"></textarea>
                    <div class="flex justify-end">
                        <button type="submit" class="noc-box-amber rounded-xl px-4 py-1.5 text-xs font-bold">Tambahkan massal</button>
                    </div>
                </form>
            </div>
        @endcan

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Nama Desa / Kelurahan</th>
                        <th class="px-5 py-3 font-semibold">Kecamatan</th>
                        <th class="px-5 py-3 font-semibold">Kabupaten</th>
                        <th class="px-5 py-3 font-semibold">Pelanggan</th>
                        <th class="px-5 py-3 font-semibold">Cakupan</th>
                        @can('areas.edit')<th class="px-5 py-3 text-right font-semibold">Aksi</th>@endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($villages as $village)
                        <tr wire:key="village-row-{{ $village->id }}">
                            <td class="px-5 py-3 font-semibold text-slate-900">{{ $village->name }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $village->district ?: '—' }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $village->regency ?: '—' }}</td>
                            <td class="px-5 py-3 font-mono font-semibold">
                                @if ($village->customers_count > 0)
                                    <a href="{{ route('customers.index', ['areaId' => $area->id, 'villageId' => $village->id]) }}" class="text-sky-700 hover:underline">{{ $village->customers_count }}</a>
                                @else
                                    0
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <span class="rounded-full px-2 py-0.5 text-[10px] font-bold {{ $village->is_covered ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' }}">
                                    {{ $village->is_covered ? 'Tercover' : 'Rencana' }}
                                </span>
                            </td>
                            @can('areas.edit')
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <button type="button" wire:click="toggleVillageCoverage({{ $village->id }})" class="mr-2 font-semibold text-sky-700 hover:underline">Toggle</button>
                                    <button type="button" wire:click="deleteVillage({{ $village->id }})" class="font-semibold text-rose-700 hover:underline">Hapus</button>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr><td colspan="{{ auth()->user()?->can('areas.edit') ? 6 : 5 }}" class="px-5 py-8 text-center text-slate-500">Belum ada data desa untuk wilayah ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    {{-- POPs in this area --}}
    <article class="noc-card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
            <h2 class="text-base font-bold text-slate-900">Daftar POP di wilayah ini ({{ $pops->count() }})</h2>
            @can('pops.create')
                <a href="{{ route('pops.create', ['area_id' => $area->id]) }}" class="noc-box-blue inline-flex min-h-9 items-center rounded-xl px-3.5 py-1.5 text-xs font-bold">+ Tambah POP</a>
            @endcan
        </div>
        <div class="grid grid-cols-1 gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($pops as $pop)
                <a href="{{ route('pops.show', $pop) }}" class="group rounded-xl border border-slate-200 bg-slate-50/70 p-4 transition hover:border-sky-400">
                    <div class="flex items-start justify-between gap-2">
                        <p class="font-bold text-sky-700 group-hover:underline">{{ $pop->name }}</p>
                        <x-status-badge :active="$pop->is_active" />
                    </div>
                    <p class="mt-1 font-mono text-xs text-slate-500">{{ $pop->code }} &middot; {{ $pop->olts_count }} OLT</p>
                </a>
            @empty
                <p class="col-span-full py-4 text-center text-sm text-slate-500">Belum ada POP di wilayah ini.</p>
            @endforelse
        </div>
    </article>

    {{-- Related OLTs --}}
    <article class="noc-card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
            <div>
                <h2 class="text-base font-bold text-slate-900">Daftar OLT di wilayah ini</h2>
                <p class="mt-0.5 text-xs text-slate-500">Perangkat OLT yang terdaftar pada wilayah {{ $area->name }}.</p>
            </div>
            @can('olts.create')
                <a href="{{ route('olts.create', ['area_id' => $area->id]) }}" class="noc-box-blue inline-flex min-h-9 items-center rounded-xl px-3.5 py-1.5 text-xs font-bold">+ Tambah OLT</a>
            @endcan
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-6 py-3 font-semibold">Nama OLT</th>
                        <th class="px-6 py-3 font-semibold">POP Induk</th>
                        <th class="px-6 py-3 font-semibold">Kode</th>
                        <th class="px-6 py-3 font-semibold">Merek / Model</th>
                        <th class="px-6 py-3 font-semibold">Jumlah PON</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($olts as $olt)
                        <tr>
                            <td class="whitespace-nowrap px-6 py-3.5"><a href="{{ route('olts.show', $olt) }}" class="font-semibold text-sky-700 hover:text-sky-900">{{ $olt->name }}</a></td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-xs">@if ($olt->pop)<a href="{{ route('pops.show', $olt->pop) }}" class="font-semibold text-sky-700">{{ $olt->pop->name }}</a>@else — @endif</td>
                            <td class="whitespace-nowrap px-6 py-3.5 font-mono text-xs text-slate-700">{{ $olt->code }}</td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-slate-600">{{ trim(($olt->brand ?? '').' '.($olt->model ?? '')) ?: '—' }}</td>
                            <td class="whitespace-nowrap px-6 py-3.5 font-mono font-semibold text-slate-800">{{ $olt->pons_count }}</td>
                            <td class="whitespace-nowrap px-6 py-3.5"><x-status-badge :active="$olt->is_active" /></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada perangkat OLT di wilayah ini.</td></tr>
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
        :deletePlan="$deletePlan"
        :selectedOptions="$deleteOptions"
        :modalError="$deleteModalError"
    />
</section>

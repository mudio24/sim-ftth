<section class="space-y-6">
    <x-page-header
        eyebrow="Peta Jaringan"
        title="Peta seluruh ODP"
        description="Visualisasi lokasi ODP berdasarkan koordinat GPS aktual dari database."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'ODP', 'url' => route('odps.index')],
            ['label' => 'Peta ODP'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('odps.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Daftar ODP</a>
        </x-slot:actions>
    </x-page-header>

    {{-- Filters --}}
    <div class="grid grid-cols-1 gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-xs sm:grid-cols-2 lg:grid-cols-4">
        <div>
            <label for="map-area-filter" class="block text-xs font-semibold text-slate-500">Wilayah</label>
            <select id="map-area-filter" wire:model.live="areaId" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua wilayah</option>
                @foreach ($areas as $area)
                    <option value="{{ $area->id }}">{{ $area->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="map-olt-filter" class="block text-xs font-semibold text-slate-500">OLT</label>
            <select id="map-olt-filter" wire:model.live="oltId" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua OLT</option>
                @foreach ($olts as $olt)
                    <option value="{{ $olt->id }}">{{ $olt->name }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="map-pon-filter" class="block text-xs font-semibold text-slate-500">PON</label>
            <select id="map-pon-filter" wire:model.live="ponId" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="">Semua PON</option>
                @foreach ($pons as $pon)
                    <option value="{{ $pon->id }}">{{ $pon->olt?->name ? $pon->olt->name.' — ' : '' }}PON {{ $pon->pon_number }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="map-capacity-filter" class="block text-xs font-semibold text-slate-500">Kondisi kapasitas</label>
            <select id="map-capacity-filter" wire:model.live="capacityFilter" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                <option value="all">Semua kondisi</option>
                <option value="available">Tersedia</option>
                <option value="near_full">Hampir penuh</option>
                <option value="full">Penuh</option>
                <option value="maintenance">Maintenance</option>
                <option value="inactive">Nonaktif</option>
            </select>
        </div>
    </div>

    {{-- Map Canvas --}}
    <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-600">
            <span>Menampilkan <strong>{{ count($markers) }}</strong> ODP berkoordinat GPS</span>
            <div class="flex flex-wrap gap-3">
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span> Tersedia</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-amber-600"></span> Hampir penuh</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-rose-600"></span> Penuh</span>
                <span class="inline-flex items-center gap-1.5"><span class="h-2.5 w-2.5 rounded-full bg-slate-600"></span> Maintenance / Nonaktif</span>
            </div>
        </div>

        <div wire:key="network-map-{{ md5(json_encode($markers)) }}">
            <div
                data-odp-network-map
                data-markers='@json($markers)'
                class="h-[440px] w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100"
            ></div>
        </div>
    </article>

    {{-- ODPs Without Coordinates --}}
    @if ($odpsWithoutCoordinates->isNotEmpty())
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">ODP belum memiliki koordinat GPS ({{ $odpsWithoutCoordinates->count() }})</h2>
            <p class="mt-0.5 text-xs text-slate-500">ODP berikut belum tampil sebagai marker karena koordinat latitude/longitude belum ditentukan.</p>
            <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($odpsWithoutCoordinates as $odp)
                    <a href="{{ route('odps.show', $odp) }}" class="rounded-xl border border-slate-200 p-3.5 transition hover:border-sky-300 hover:bg-sky-50/40">
                        <p class="text-sm font-semibold text-slate-900">{{ $odp->name }}</p>
                        <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $odp->code }}</p>
                    </a>
                @endforeach
            </div>
        </article>
    @endif
</section>

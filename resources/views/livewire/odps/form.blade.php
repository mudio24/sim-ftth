<section class="mx-auto max-w-4xl">
    <x-page-header
        eyebrow="Manajemen ODP"
        :title="$editing ? 'Edit ODP' : 'Tambah ODP'"
        description="Hubungkan ODP ke PON induk, tentukan kapasitas port untuk generasi port otomatis, dan atur koordinat GPS bila tersedia."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'ODP', 'url' => route('odps.index')],
            ['label' => $editing ? 'Edit ODP' : 'Tambah ODP'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('odps.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Kembali</a>
        </x-slot:actions>
    </x-page-header>

    @if ($capacityError)
        <div role="alert" class="mb-6 rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $capacityError }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div>
            <label for="odp-pon" class="block text-sm font-medium text-slate-700">PON induk <span class="text-rose-600">*</span></label>
            <select id="odp-pon" wire:model="ponId" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                <option value="">Pilih PON induk (PON &rarr; OLT &rarr; Wilayah)</option>
                @foreach ($pons as $pon)
                    <option value="{{ $pon->id }}">
                        PON {{ $pon->pon_number }}{{ $pon->label ? ' ('.$pon->label.')' : '' }}
                        — {{ $pon->olt?->name ?? 'OLT' }}
                        {{ $pon->olt?->area ? '('.$pon->olt->area->name.')' : '' }}
                    </option>
                @endforeach
            </select>
            @error('pon_id') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="odp-name" class="block text-sm font-medium text-slate-700">Nama ODP <span class="text-rose-600">*</span></label>
                <input id="odp-name" type="text" wire:model="name" placeholder="Contoh: ODP RCD 01" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('name') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="odp-code" class="block text-sm font-medium text-slate-700">Kode ODP <span class="text-rose-600">*</span></label>
                <input id="odp-code" type="text" wire:model="code" placeholder="Contoh: ODP-RCD-001" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm uppercase focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('code') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="odp-capacity" class="block text-sm font-medium text-slate-700">Kapasitas port <span class="text-rose-600">*</span></label>
                <input id="odp-capacity" type="number" min="0" max="128" inputmode="numeric" wire:model="portCapacity" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                <p class="mt-1 text-xs text-slate-500">Sistem membuat record Port 1..N otomatis. Pengurangan hanya diizinkan bila port aman dan tidak terpakai.</p>
                @error('port_capacity') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="odp-status" class="block text-sm font-medium text-slate-700">Status ODP <span class="text-rose-600">*</span></label>
                <select id="odp-status" wire:model="status" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm capitalize focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    @foreach ($statuses as $odpStatus)
                        <option value="{{ $odpStatus->value }}">{{ ucfirst($odpStatus->value) }}</option>
                    @endforeach
                </select>
                @error('status') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="odp-address" class="block text-sm font-medium text-slate-700">Alamat</label>
                <textarea id="odp-address" rows="2" wire:model="address" placeholder="Alamat lokasi ODP..." class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></textarea>
                @error('address') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="odp-location-hint" class="block text-sm font-medium text-slate-700">Patokan / keterangan lokasi</label>
                <textarea id="odp-location-hint" rows="2" wire:model="locationHint" placeholder="Contoh: Tiang depan masjid / gang 2..." class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></textarea>
                @error('location_hint') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        {{-- GPS Coordinates + Interactive Map Picker --}}
        <div
            class="space-y-4 rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5"
            x-on:odp-coordinates-picked="$wire.set('useGps', true); $wire.set('coordinates', $event.detail.coordinates)"
        >
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900">Koordinat GPS &amp; Peta</h2>
                    <p class="text-xs text-slate-500">Tempel koordinat hasil salinan Google Maps atau klik pada peta untuk memilih titik lokasi.</p>
                </div>
                <label class="inline-flex min-h-10 items-center gap-2 text-sm font-medium text-slate-700">
                    <input type="checkbox" wire:model.live="useGps" class="h-4 w-4 rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                    <span>Gunakan lokasi GPS</span>
                </label>
            </div>

            <div>
                <label for="odp-coordinates" class="block text-sm font-medium text-slate-700">Koordinat GPS {{ $useGps ? '*' : '(opsional)' }}</label>
                <input id="odp-coordinates" type="text" wire:model="coordinates" placeholder="-6.3123456, 107.8123456" class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 font-mono text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                <p class="mt-1 text-xs text-slate-500">Format: <code class="font-mono">latitude, longitude</code> atau tempel tautan Google Maps.</p>
                @error('coordinates') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>

            <div wire:ignore>
                <div
                    data-odp-map-picker
                    data-coordinates-input-id="odp-coordinates"
                    class="h-64 w-full overflow-hidden rounded-xl border border-slate-300 bg-slate-100"
                ></div>
            </div>
        </div>

        <div>
            <label for="odp-description" class="block text-sm font-medium text-slate-700">Deskripsi</label>
            <textarea id="odp-description" rows="2" wire:model="description" placeholder="Catatan teknis tambahan..." class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></textarea>
            @error('description') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
            <a href="{{ route('odps.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 disabled:opacity-60">
                {{ $editing ? 'Simpan perubahan' : 'Simpan ODP & Generate Port' }}
            </button>
        </div>
    </form>
</section>

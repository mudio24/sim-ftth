<section class="mx-auto max-w-3xl">
    <x-page-header
        eyebrow="Manajemen POP"
        :title="$editing ? 'Edit POP' : 'Tambah POP'"
        description="Lengkapi data Point of Presence beserta wilayah dan koordinat lokasi (opsional)."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'POP', 'url' => route('pops.index')],
            ['label' => $editing ? 'Edit POP' : 'Tambah POP'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('pops.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <form wire:submit="save" class="noc-card overflow-hidden">
        <div class="noc-stripe-blue h-1.5 w-full"></div>
        <div class="space-y-5 p-6 sm:p-8">
            <div>
                <label for="pop-area" class="block text-sm font-medium text-slate-700">Wilayah <span class="text-rose-600">*</span></label>
                <select id="pop-area" wire:model="areaId" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none">
                    <option value="">Pilih wilayah</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}">{{ $area->name }} ({{ $area->code }})</option>
                    @endforeach
                </select>
                @error('area_id') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="pop-name" class="block text-sm font-medium text-slate-700">Nama POP <span class="text-rose-600">*</span></label>
                    <input id="pop-name" type="text" wire:model="name" placeholder="Contoh: POP Pamanukan" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none">
                    @error('name') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="pop-code" class="block text-sm font-medium text-slate-700">Kode POP <span class="text-rose-600">*</span></label>
                    <input id="pop-code" type="text" wire:model="code" placeholder="Contoh: POP-PMK-01" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm uppercase focus:border-sky-600 focus:outline-none">
                    @error('code') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
                </div>
            </div>

            <div>
                <label for="pop-address" class="block text-sm font-medium text-slate-700">Alamat / Lokasi</label>
                <textarea id="pop-address" rows="2" wire:model="address" class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none"></textarea>
                @error('address') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="pop-coordinates" class="block text-sm font-medium text-slate-700">Koordinat GPS (opsional)</label>
                <input id="pop-coordinates" type="text" wire:model="coordinates" placeholder="-6.283456, 107.812345 (tempel dari Google Maps)" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm focus:border-sky-600 focus:outline-none">
                @error('coordinates') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
                <div wire:ignore class="mt-3 h-56 w-full overflow-hidden rounded-xl border border-slate-200" data-odp-map-picker data-coordinates-input-id="pop-coordinates"></div>
            </div>

            <div>
                <label for="pop-description" class="block text-sm font-medium text-slate-700">Deskripsi</label>
                <textarea id="pop-description" rows="2" wire:model="description" class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none"></textarea>
            </div>

            <label class="inline-flex min-h-10 items-center gap-2.5 text-sm text-slate-700">
                <input type="checkbox" wire:model="isActive" class="h-4 w-4 rounded border-slate-300 text-sky-700">
                <span>POP aktif beroperasi</span>
            </label>

            <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-200 pt-5 sm:flex-row">
                <a href="{{ route('pops.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Batal</a>
                <button type="submit" wire:loading.attr="disabled" class="noc-box-blue inline-flex min-h-11 items-center justify-center rounded-xl px-5 py-2.5 text-sm font-bold transition hover:brightness-110">
                    {{ $editing ? 'Simpan perubahan' : 'Simpan POP' }}
                </button>
            </div>
        </div>
    </form>
</section>

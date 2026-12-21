<section class="mx-auto max-w-3xl">
    <x-page-header
        eyebrow="Manajemen OLT"
        :title="$editing ? 'Edit OLT' : 'Tambah OLT'"
        description="Isi identitas perangkat OLT, wilayah induk, alamat, dan koordinat lokasi (opsional)."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'OLT', 'url' => route('olts.index')],
            ['label' => $editing ? 'Edit OLT' : 'Tambah OLT'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('olts.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <form wire:submit="save" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="olt-area" class="block text-sm font-medium text-slate-700">Wilayah <span class="text-rose-600">*</span></label>
                <select id="olt-area" wire:model.live="areaId" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">Pilih wilayah</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}">{{ $area->name }} ({{ $area->code }}){{ $area->is_active ? '' : ' [Nonaktif]' }}</option>
                    @endforeach
                </select>
                @error('area_id') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="olt-pop" class="block text-sm font-medium text-slate-700">POP Induk (opsional)</label>
                <select id="olt-pop" wire:model="popId" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">— Tanpa POP —</option>
                    @foreach ($pops as $pop)
                        <option value="{{ $pop->id }}">{{ $pop->name }} ({{ $pop->code }})</option>
                    @endforeach
                </select>
                @error('pop_id') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="olt-name" class="block text-sm font-medium text-slate-700">Nama OLT <span class="text-rose-600">*</span></label>
                <input id="olt-name" type="text" wire:model="name" placeholder="Contoh: Rancadaka OLT 1" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('name') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="olt-code" class="block text-sm font-medium text-slate-700">Kode OLT <span class="text-rose-600">*</span></label>
                <input id="olt-code" type="text" wire:model="code" placeholder="Contoh: OLT-RCD-01" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm uppercase focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('code') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <label for="olt-brand" class="block text-sm font-medium text-slate-700">Merek</label>
                <input id="olt-brand" type="text" wire:model="brand" placeholder="Contoh: HSGQ / ZTE" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('brand') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="olt-model" class="block text-sm font-medium text-slate-700">Model</label>
                <input id="olt-model" type="text" wire:model="model" placeholder="Contoh: C320 / E08" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('model') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="olt-ip" class="block text-sm font-medium text-slate-700">IP Address</label>
                <input id="olt-ip" type="text" wire:model="ipAddress" placeholder="192.168.1.10" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('ip_address') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="olt-address" class="block text-sm font-medium text-slate-700">Alamat</label>
            <textarea id="olt-address" rows="2" wire:model="address" placeholder="Alamat lokasi penempatan OLT..." class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></textarea>
            @error('address') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="olt-coordinates" class="block text-sm font-medium text-slate-700">Koordinat GPS (opsional)</label>
            <input id="olt-coordinates" type="text" wire:model="coordinates" placeholder="-6.3012345, 107.7812345" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
            <p class="mt-1 text-xs text-slate-500">Tempel langsung hasil salinan Google Maps (format: <code class="font-mono">latitude, longitude</code> atau tautan Google Maps).</p>
            @error('coordinates') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="olt-description" class="block text-sm font-medium text-slate-700">Deskripsi</label>
            <textarea id="olt-description" rows="2" wire:model="description" placeholder="Catatan teknis tambahan..." class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></textarea>
            @error('description') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <span class="block text-sm font-medium text-slate-700">Status OLT</span>
            <label class="mt-2 inline-flex min-h-10 items-center gap-2.5 text-sm text-slate-700">
                <input type="checkbox" wire:model="isActive" class="h-4 w-4 rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                <span>OLT aktif beroperasi</span>
            </label>
            @error('is_active') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
            <a href="{{ route('olts.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 disabled:opacity-60">
                {{ $editing ? 'Simpan perubahan' : 'Simpan OLT' }}
            </button>
        </div>
    </form>
</section>

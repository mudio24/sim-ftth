<section class="mx-auto max-w-3xl">
    <x-page-header
        eyebrow="Manajemen ODC"
        :title="$editing ? 'Edit ODC' : 'Tambah ODC'"
        description="Lengkapi data kabinet ODC beserta jalur induk Wilayah → POP → OLT → PON."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'ODC', 'url' => route('odcs.index')],
            ['label' => $editing ? 'Edit ODC' : 'Tambah ODC'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('odcs.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700">&larr; Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <form wire:submit="save" class="noc-card overflow-hidden">
        <div class="noc-stripe-amber h-1.5 w-full"></div>
        <div class="space-y-5 p-6 sm:p-8">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="odc-area" class="block text-sm font-medium text-slate-700">Wilayah</label>
                    <select id="odc-area" wire:model.live="areaId" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua wilayah</option>
                        @foreach ($areas as $area) <option value="{{ $area->id }}">{{ $area->name }} ({{ $area->code }})</option> @endforeach
                    </select>
                </div>
                <div>
                    <label for="odc-pop" class="block text-sm font-medium text-slate-700">Filter POP</label>
                    <select id="odc-pop" wire:model.live="popId" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua POP</option>
                        @foreach ($pops as $pop) <option value="{{ $pop->id }}">{{ $pop->name }}</option> @endforeach
                    </select>
                </div>
                <div>
                    <label for="odc-olt" class="block text-sm font-medium text-slate-700">Filter OLT</label>
                    <select id="odc-olt" wire:model.live="oltId" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Semua OLT</option>
                        @foreach ($olts as $olt) <option value="{{ $olt->id }}">{{ $olt->name }}</option> @endforeach
                    </select>
                </div>
                <div>
                    <label for="odc-pon" class="block text-sm font-medium text-slate-700">PON Induk <span class="text-rose-600">*</span></label>
                    <select id="odc-pon" wire:model="ponId" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">Pilih PON</option>
                        @foreach ($pons as $pon) <option value="{{ $pon->id }}">{{ $pon->olt?->name }} — PON {{ $pon->pon_number }}{{ $pon->label ? ' ('.$pon->label.')' : '' }}</option> @endforeach
                    </select>
                    @error('pon_id') <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div>
                    <label for="odc-name" class="block text-sm font-medium text-slate-700">Nama ODC <span class="text-rose-600">*</span></label>
                    <input id="odc-name" type="text" wire:model="name" placeholder="Contoh: ODC 7 Tiang Speedy" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                    @error('name') <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="odc-code" class="block text-sm font-medium text-slate-700">Kode ODC <span class="text-rose-600">*</span></label>
                    <input id="odc-code" type="text" wire:model="code" placeholder="Contoh: ODC-PMK-G2-P5-01" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm uppercase">
                    @error('code') <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="odc-village" class="block text-sm font-medium text-slate-700">Desa Lokasi (opsional)</label>
                    <select id="odc-village" wire:model="areaVillageId" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="">— Pilih desa —</option>
                        @foreach ($villages as $village)
                            <option value="{{ $village->id }}">{{ $village->name }}{{ $village->district ? ' (Kec. '.$village->district.')' : '' }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="odc-status" class="block text-sm font-medium text-slate-700">Status</label>
                    <select id="odc-status" wire:model="status" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        @foreach ($statuses as $st) <option value="{{ $st->value }}">{{ $st->label() }}</option> @endforeach
                    </select>
                </div>
                <div>
                    <label for="odc-splitter" class="block text-sm font-medium text-slate-700">Rasio Splitter (opsional)</label>
                    <input id="odc-splitter" type="text" wire:model="splitterRatio" placeholder="Contoh: 1:4 atau 1:8" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm">
                </div>
                <div>
                    <label for="odc-capacity" class="block text-sm font-medium text-slate-700">Kapasitas Port</label>
                    <input id="odc-capacity" type="number" min="1" max="128" wire:model="portCapacity" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm">
                </div>
                <div>
                    <label for="odc-in" class="block text-sm font-medium text-slate-700">Redaman Masuk (dBm)</label>
                    <input id="odc-in" type="text" wire:model="inPowerDbm" placeholder="-8.50" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm">
                </div>
                <div>
                    <label for="odc-out" class="block text-sm font-medium text-slate-700">Redaman Keluar (dBm)</label>
                    <input id="odc-out" type="text" wire:model="outPowerDbm" placeholder="-16.20" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm">
                </div>
            </div>

            <div>
                <label for="odc-address" class="block text-sm font-medium text-slate-700">Alamat / Patokan Lokasi</label>
                <textarea id="odc-address" rows="2" wire:model="address" class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"></textarea>
            </div>

            <div>
                <label for="odc-coordinates" class="block text-sm font-medium text-slate-700">Koordinat GPS (opsional)</label>
                <input id="odc-coordinates" type="text" wire:model="coordinates" placeholder="-6.283456, 107.812345" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm">
                @error('coordinates') <p class="mt-1.5 text-xs text-rose-700">{{ $message }}</p> @enderror
                <div wire:ignore class="mt-3 h-56 w-full overflow-hidden rounded-xl border border-slate-200" data-odp-map-picker data-coordinates-input-id="odc-coordinates"></div>
            </div>

            <div>
                <label for="odc-description" class="block text-sm font-medium text-slate-700">Deskripsi</label>
                <textarea id="odc-description" rows="2" wire:model="description" class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm"></textarea>
            </div>

            <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-200 pt-5 sm:flex-row">
                <a href="{{ route('odcs.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700">Batal</a>
                <button type="submit" wire:loading.attr="disabled" class="noc-box-blue inline-flex min-h-11 items-center justify-center rounded-xl px-5 py-2.5 text-sm font-bold">
                    {{ $editing ? 'Simpan perubahan' : 'Simpan ODC' }}
                </button>
            </div>
        </div>
    </form>
</section>

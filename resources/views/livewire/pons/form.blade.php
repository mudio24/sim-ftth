<section class="mx-auto max-w-3xl">
    <x-page-header
        eyebrow="Manajemen PON"
        :title="$editing ? 'Edit PON' : 'Tambah PON'"
        description="Pilih OLT induk dan tentukan nomor PON yang unik di dalam OLT tersebut."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'PON', 'url' => route('pons.index')],
            ['label' => $editing ? 'Edit PON' : 'Tambah PON'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('pons.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <form wire:submit="save" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div>
            <label for="pon-olt" class="block text-sm font-medium text-slate-700">OLT induk <span class="text-rose-600">*</span></label>
            <select id="pon-olt" wire:model="oltId" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                <option value="">Pilih OLT</option>
                @foreach ($olts as $olt)
                    <option value="{{ $olt->id }}">{{ $olt->name }} ({{ $olt->code }}){{ $olt->area ? ' — '.$olt->area->name : '' }}</option>
                @endforeach
            </select>
            @error('olt_id') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="pon-number" class="block text-sm font-medium text-slate-700">Nomor PON <span class="text-rose-600">*</span></label>
                <input id="pon-number" type="number" min="1" max="65535" inputmode="numeric" wire:model="ponNumber" placeholder="1" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                <p class="mt-1 text-xs text-slate-500">Harus unik di dalam OLT yang sama.</p>
                @error('pon_number') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pon-label" class="block text-sm font-medium text-slate-700">Nama / label PON</label>
                <input id="pon-label" type="text" wire:model="label" placeholder="Contoh: PON 1 Rancadaka" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('label') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="pon-sfp-type" class="block text-sm font-medium text-slate-700">Tipe SFP OLT (opsional)</label>
                <input id="pon-sfp-type" type="text" list="sfp-type-options" wire:model="sfpType" placeholder="Contoh: GPON C++, EPON PX20+++" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                <datalist id="sfp-type-options">
                    <option value="GPON B+">
                    <option value="GPON C+">
                    <option value="GPON C++">
                    <option value="EPON PX20+">
                    <option value="EPON PX20++">
                    <option value="EPON PX20+++">
                </datalist>
                <p class="mt-1 text-xs text-slate-500">Menentukan jenis modul SFP yang terpasang pada port PON ini.</p>
                @error('sfp_type') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="pon-sfp-tx" class="block text-sm font-medium text-slate-700">Output SFP OLT / TX (dBm)</label>
                <input id="pon-sfp-tx" type="text" inputmode="decimal" wire:model="sfpTxPowerDbm" placeholder="Contoh: 5.50" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                <p class="mt-1 text-xs text-slate-500">Nilai redaman awal keluar dari SFP OLT untuk menghitung total redaman ke pelanggan.</p>
                @error('sfp_tx_power_dbm') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="pon-description" class="block text-sm font-medium text-slate-700">Deskripsi</label>
            <textarea id="pon-description" rows="3" wire:model="description" placeholder="Keterangan jalur distribusi PON..." class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></textarea>
            @error('description') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <span class="block text-sm font-medium text-slate-700">Status PON</span>
            <label class="mt-2 inline-flex min-h-10 items-center gap-2.5 text-sm text-slate-700">
                <input type="checkbox" wire:model="isActive" class="h-4 w-4 rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                <span>PON aktif melayani</span>
            </label>
            @error('is_active') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
            <a href="{{ route('pons.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 disabled:opacity-60">
                {{ $editing ? 'Simpan perubahan' : 'Simpan PON' }}
            </button>
        </div>
    </form>
</section>

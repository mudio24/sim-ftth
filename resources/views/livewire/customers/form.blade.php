<section class="mx-auto max-w-4xl">
    <x-page-header
        eyebrow="Manajemen Pelanggan"
        :title="$editing ? 'Edit pelanggan' : 'Tambah pelanggan'"
        description="Lengkapi identitas, alamat pemasangan, dan status awal pelanggan. Koneksi ke port ODP diatur melalui menu Kelola Koneksi."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pelanggan', 'url' => route('customers.index')],
            ['label' => $editing ? 'Edit pelanggan' : 'Tambah pelanggan'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('customers.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <form wire:submit="save" class="space-y-6 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="customer-area" class="block text-sm font-medium text-slate-700">Wilayah <span class="text-rose-600">*</span></label>
                <select id="customer-area" wire:model.live="areaId" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">Pilih wilayah</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}">{{ $area->name }} ({{ $area->code }})</option>
                    @endforeach
                </select>
                @error('area_id') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="customer-village" class="block text-sm font-medium text-slate-700">Desa / Kelurahan (opsional)</label>
                <select id="customer-village" wire:model="areaVillageId" @disabled($areaId === '') class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm disabled:opacity-50 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">{{ $areaId === '' ? 'Pilih wilayah terlebih dahulu' : 'Belum ditentukan' }}</option>
                    @foreach ($villages as $village)
                        <option value="{{ $village->id }}">{{ $village->name }}{{ $village->district ? ' (Kec. '.$village->district.')' : '' }}</option>
                    @endforeach
                </select>
                @error('area_village_id') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <label for="customer-name" class="block text-sm font-medium text-slate-700">Nama lengkap <span class="text-rose-600">*</span></label>
                <input id="customer-name" type="text" wire:model="name" placeholder="Nama lengkap pelanggan" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('name') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="customer-phone" class="block text-sm font-medium text-slate-700">Nomor HP</label>
                <input id="customer-phone" type="text" inputmode="tel" wire:model="phone" placeholder="0812xxxxxxxx" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('phone') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="customer-email" class="block text-sm font-medium text-slate-700">Email (opsional)</label>
                <input id="customer-email" type="email" wire:model="email" placeholder="pelanggan@contoh.com" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('email') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="customer-address" class="block text-sm font-medium text-slate-700">Alamat pemasangan <span class="text-rose-600">*</span></label>
            <textarea id="customer-address" rows="2" wire:model="address" placeholder="Alamat lengkap lokasi pemasangan..." class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></textarea>
            @error('address') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="customer-coordinates" class="block text-sm font-medium text-slate-700">Koordinat GPS (opsional)</label>
            <input id="customer-coordinates" type="text" wire:model="coordinates" placeholder="-6.3123456, 107.8123456" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
            <p class="mt-1 text-xs text-slate-500">Tempel langsung koordinat salinan Google Maps (format: <code class="font-mono">latitude, longitude</code> atau URL Google Maps).</p>
            @error('coordinates') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <label for="customer-status" class="block text-sm font-medium text-slate-700">Status pelanggan <span class="text-rose-600">*</span></label>
                <select id="customer-status" wire:model="status" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    @foreach ($statuses as $customerStatus)
                        <option value="{{ $customerStatus->value }}">{{ $customerStatus->label() }}</option>
                    @endforeach
                </select>
                @if ($editing)
                    <p class="mt-1 text-[11px] text-slate-500">Mengubah status dari aktif menjadi nonaktif/terisolir/pending otomatis melepas port ODP.</p>
                @endif
                @error('status') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="customer-installed-at" class="block text-sm font-medium text-slate-700">Tanggal pemasangan</label>
                <input id="customer-installed-at" type="date" wire:model="installedAt" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('installed_at') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="customer-package" class="block text-sm font-medium text-slate-700">Paket layanan</label>
                <input id="customer-package" type="text" wire:model="servicePackage" placeholder="Contoh: Home 20 Mbps" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('service_package') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="customer-onu" class="block text-sm font-medium text-slate-700">Serial Number ONU (opsional)</label>
                <input id="customer-onu" type="text" wire:model="onuSerialNumber" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('onu_serial_number') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="customer-mac" class="block text-sm font-medium text-slate-700">MAC Address (opsional)</label>
                <input id="customer-mac" type="text" wire:model="macAddress" placeholder="AA:BB:CC:DD:EE:FF" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm uppercase focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('mac_address') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
                <label for="customer-onu-type" class="block text-sm font-medium text-slate-700">Tipe ONU / ONT (opsional)</label>
                <input id="customer-onu-type" type="text" wire:model="onuType" placeholder="Contoh: ZTE F663, GM-220s, FIBERNUT" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('onu_type') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="customer-rx-power" class="block text-sm font-medium text-slate-700">Redaman Terima / RX ONU (dBm, opsional)</label>
                <input id="customer-rx-power" type="text" inputmode="decimal" wire:model="rxPowerDbm" placeholder="-21.30" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('rx_power_dbm') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="customer-notes" class="block text-sm font-medium text-slate-700">Catatan</label>
            <textarea id="customer-notes" rows="2" wire:model="notes" placeholder="Catatan teknis atau keterangan tambahan..." class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></textarea>
            @error('notes') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
            <a href="{{ route('customers.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 disabled:opacity-60">
                {{ $editing ? 'Simpan perubahan' : 'Simpan pelanggan' }}
            </button>
        </div>
    </form>
</section>

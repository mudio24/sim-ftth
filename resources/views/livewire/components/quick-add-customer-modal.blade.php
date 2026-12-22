<div>
    @if ($open)
        <div
            class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-900/50 p-4 backdrop-blur-xs dark:bg-slate-950/75"
            role="dialog"
            aria-modal="true"
            aria-labelledby="quick-add-customer-title"
            @keydown.escape.window="$wire.closeModal()"
        >
            <div class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-[#24344d] dark:bg-[#0f1729]">
                <div class="noc-stripe-blue h-1 w-full"></div>

                <div class="flex items-start justify-between gap-3 border-b border-slate-200 px-6 py-4 dark:border-[#1e2d45]">
                    <div>
                        <h2 id="quick-add-customer-title" class="text-base font-bold text-slate-900 dark:text-white">
                            Tambah Pelanggan &amp; Hubungkan Port
                        </h2>
                        <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                            @if ($olt)
                                OLT: <strong class="text-slate-700 dark:text-slate-200">{{ $olt->name }}</strong>
                                @if ($olt->area) &middot; Wilayah: {{ $olt->area->name }} @endif
                            @endif
                            @if ($lockedPon)
                                &middot; <strong class="text-sky-700 dark:text-cyan-400">PON {{ $lockedPon->pon_number }}</strong>
                            @endif
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeModal"
                        aria-label="Tutup modal"
                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                    >
                        &#10005;
                    </button>
                </div>

                <form wire:submit="save" class="max-h-[78vh] space-y-5 overflow-y-auto p-6">
                    @if ($errorMessage)
                        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-200">
                            {{ $errorMessage }}
                        </div>
                    @endif

                    {{-- Target Koneksi --}}
                    <div class="rounded-xl border border-sky-200/80 bg-sky-50/60 p-4 dark:border-cyan-500/30 dark:bg-cyan-500/5">
                        <p class="mb-3 text-xs font-bold uppercase tracking-wider text-sky-800 dark:text-cyan-300">
                            Target Koneksi Jaringan
                        </p>

                        <div class="grid grid-cols-1 gap-3 {{ $lockedPon ? 'sm:grid-cols-2' : 'sm:grid-cols-3' }}">
                            @if (! $lockedPon)
                                <div>
                                    <label for="qc-pon" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">PON <span class="text-rose-600">*</span></label>
                                    <select id="qc-pon" wire:model.live="selectedPonId" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-sky-600 focus:outline-none">
                                        <option value="">Pilih PON</option>
                                        @foreach ($pons as $ponOption)
                                            <option value="{{ $ponOption->id }}">PON {{ $ponOption->pon_number }}{{ $ponOption->label ? ' — '.$ponOption->label : '' }}</option>
                                        @endforeach
                                    </select>
                                    @error('pon_id') <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                                </div>
                            @endif

                            <div>
                                <label for="qc-odp" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">ODP (Aktif) <span class="text-rose-600">*</span></label>
                                <select
                                    id="qc-odp"
                                    wire:model.live="selectedOdpId"
                                    @disabled(! $lockedPon && $selectedPonId === '')
                                    class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs disabled:opacity-50 focus:border-sky-600 focus:outline-none"
                                >
                                    <option value="">Pilih ODP</option>
                                    @foreach ($odps as $odpOption)
                                        <option value="{{ $odpOption->id }}">{{ $odpOption->name }} ({{ $odpOption->available_ports_count }} port kosong)</option>
                                    @endforeach
                                </select>
                                @if (($lockedPon || $selectedPonId !== '') && $odps->isEmpty())
                                    <p class="mt-1 text-[11px] font-medium text-amber-700 dark:text-amber-300">Belum ada ODP aktif pada PON ini.</p>
                                @endif
                                @error('odp_id') <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="qc-port" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Port Tersedia <span class="text-rose-600">*</span></label>
                                <select
                                    id="qc-port"
                                    wire:model="selectedPortId"
                                    @disabled($selectedOdpId === '')
                                    class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs disabled:opacity-50 focus:border-sky-600 focus:outline-none"
                                >
                                    <option value="">Pilih port</option>
                                    @foreach ($ports as $portOption)
                                        <option value="{{ $portOption->id }}">Port {{ $portOption->port_number }}</option>
                                    @endforeach
                                </select>
                                @if ($selectedOdpId !== '' && $ports->isEmpty())
                                    <p class="mt-1 text-[11px] font-medium text-amber-700 dark:text-amber-300">Semua port pada ODP ini sudah penuh/terpakai.</p>
                                @endif
                                @error('port_id') <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    </div>

                    {{-- Identitas & Alamat --}}
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="qc-name" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Nama lengkap <span class="text-rose-600">*</span></label>
                            <input id="qc-name" type="text" wire:model="name" placeholder="Nama lengkap pelanggan" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none">
                            @error('name') <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="qc-phone" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Nomor HP</label>
                            <input id="qc-phone" type="text" inputmode="tel" wire:model="phone" placeholder="0812xxxxxxxx" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none">
                            @error('phone') <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="qc-village" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Desa / Kelurahan (opsional)</label>
                            <select id="qc-village" wire:model="areaVillageId" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none">
                                <option value="">Otomatis / belum ditentukan</option>
                                @foreach ($villages as $village)
                                    <option value="{{ $village->id }}">{{ $village->name }}{{ $village->district ? ' (Kec. '.$village->district.')' : '' }}</option>
                                @endforeach
                            </select>
                            @error('area_village_id') <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="qc-package" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Paket layanan</label>
                            <input id="qc-package" type="text" wire:model="servicePackage" placeholder="Contoh: Home 20 Mbps" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none">
                            @error('service_package') <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="qc-address" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Alamat pemasangan <span class="text-rose-600">*</span></label>
                        <textarea id="qc-address" rows="2" wire:model="address" placeholder="Alamat lengkap lokasi pemasangan..." class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none"></textarea>
                        @error('address') <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="qc-coordinates" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Koordinat GPS (opsional)</label>
                        <input id="qc-coordinates" type="text" wire:model="coordinates" placeholder="-6.3123456, 107.8123456 atau link Google Maps" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 font-mono text-xs focus:border-sky-600 focus:outline-none">
                        @error('coordinates') <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                    </div>

                    {{-- Perangkat & Redaman Optik --}}
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                        <div>
                            <label for="qc-onu-serial" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Serial Number ONU</label>
                            <input id="qc-onu-serial" type="text" wire:model="onuSerialNumber" placeholder="ZTEGC..." class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 font-mono text-xs focus:border-sky-600 focus:outline-none">
                            @error('onu_serial_number') <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="qc-onu-type" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Tipe ONU / ONT</label>
                            <input id="qc-onu-type" type="text" wire:model="onuType" placeholder="ZTE F663" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-sky-600 focus:outline-none">
                            @error('onu_type') <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="qc-rx-power" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">RX ONU (dBm)</label>
                            <input id="qc-rx-power" type="text" inputmode="decimal" wire:model="rxPowerDbm" placeholder="-21.30" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 font-mono text-xs focus:border-sky-600 focus:outline-none">
                            <p class="mt-0.5 text-[10px] text-slate-500">Otomatis dicatat ke riwayat redaman.</p>
                            @error('rx_power_dbm') <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div>
                        <label for="qc-notes" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Catatan</label>
                        <input id="qc-notes" type="text" wire:model="notes" placeholder="Catatan pemasangan opsional..." class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs focus:border-sky-600 focus:outline-none">
                        @error('notes') <p class="mt-1 text-[11px] text-rose-700">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-col-reverse justify-end gap-2.5 border-t border-slate-200 pt-4 dark:border-[#1e2d45] sm:flex-row">
                        <button type="button" wire:click="closeModal" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200">
                            Batal
                        </button>
                        <button type="submit" wire:loading.attr="disabled" class="noc-box-blue inline-flex min-h-10 items-center justify-center rounded-xl px-5 py-2 text-xs font-bold transition hover:brightness-110 disabled:opacity-60">
                            <span wire:loading.remove wire:target="save">Simpan &amp; hubungkan port</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

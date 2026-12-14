<section class="mx-auto max-w-3xl space-y-6">
    <x-page-header
        eyebrow="Koneksi ODP"
        :title="$isMoving ? 'Pindah port / ODP' : 'Hubungkan ke port ODP'"
        :description="'Pelanggan: '.$customer->name"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pelanggan', 'url' => route('customers.index')],
            ['label' => $customer->name, 'url' => route('customers.show', $customer)],
            ['label' => $isMoving ? 'Pindah port' : 'Hubungkan'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('customers.show', $customer) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Detail pelanggan</a>
        </x-slot:actions>
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- Current Connection Banner --}}
    @if ($customer->odpPort && $customer->odpPort->odp)
        <div class="rounded-2xl border border-sky-200 bg-sky-50/70 p-5 text-sm">
            <p class="text-xs font-semibold uppercase tracking-wider text-sky-800">Koneksi saat ini</p>
            <p class="mt-1 font-bold text-slate-900">
                {{ $customer->odpPort->odp->name }} ({{ $customer->odpPort->odp->code }}) &middot; Port {{ $customer->odpPort->port_number }}
            </p>
            <p class="mt-0.5 text-xs text-slate-600">
                {{ $customer->odpPort->odp->pon?->olt?->name ?? '—' }} &middot; PON {{ $customer->odpPort->odp->pon?->pon_number ?? '—' }}
            </p>
        </div>
    @endif

    {{-- Cascading Selection Form --}}
    <form wire:submit="saveConnection" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div>
            <h2 class="text-base font-semibold text-slate-900">{{ $isMoving ? 'Pilih port ODP tujuan baru' : 'Pilih port ODP yang tersedia' }}</h2>
            <p class="mt-1 text-xs text-slate-500">Hanya menampilkan ODP aktif dan port berstatus Tersedia. Ketersediaan port divalidasi ulang saat penyimpanan.</p>
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="conn-area" class="block text-sm font-medium text-slate-700">1. Wilayah <span class="text-rose-600">*</span></label>
                <select id="conn-area" wire:model.live="areaId" class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">Pilih wilayah</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area->id }}">{{ $area->name }} ({{ $area->code }})</option>
                    @endforeach
                </select>
                @error('areaId') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="conn-olt" class="block text-sm font-medium text-slate-700">2. OLT <span class="text-rose-600">*</span></label>
                <select id="conn-olt" wire:model.live="oltId" @disabled($areaId === '') class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm disabled:bg-slate-100 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">Pilih OLT</option>
                    @foreach ($olts as $olt)
                        <option value="{{ $olt->id }}">{{ $olt->name }} ({{ $olt->code }})</option>
                    @endforeach
                </select>
                @error('oltId') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="conn-pon" class="block text-sm font-medium text-slate-700">3. PON <span class="text-rose-600">*</span></label>
                <select id="conn-pon" wire:model.live="ponId" @disabled($oltId === '') class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm disabled:bg-slate-100 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">Pilih PON</option>
                    @foreach ($pons as $pon)
                        <option value="{{ $pon->id }}">PON {{ $pon->pon_number }}{{ $pon->label ? ' ('.$pon->label.')' : '' }}</option>
                    @endforeach
                </select>
                @error('ponId') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="conn-odp" class="block text-sm font-medium text-slate-700">4. ODP (Aktif) <span class="text-rose-600">*</span></label>
                <select id="conn-odp" wire:model.live="odpId" @disabled($ponId === '') class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm disabled:bg-slate-100 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                    <option value="">Pilih ODP</option>
                    @foreach ($odps as $odp)
                        <option value="{{ $odp->id }}">{{ $odp->name }} ({{ $odp->code }})</option>
                    @endforeach
                </select>
                @error('odpId') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="conn-port" class="block text-sm font-medium text-slate-700">5. Port ODP Tersedia <span class="text-rose-600">*</span></label>
            <select id="conn-port" wire:model="portId" @disabled($odpId === '') class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm disabled:bg-slate-100 focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                <option value="">Pilih port tersedia</option>
                @foreach ($ports as $port)
                    <option value="{{ $port->id }}">Port {{ $port->port_number }} ({{ $port->status->label() }})</option>
                @endforeach
            </select>
            @if ($odpId !== '' && $ports->isEmpty())
                <p class="mt-1.5 text-xs font-medium text-amber-700">Tidak ada port berstatus Tersedia pada ODP ini.</p>
            @endif
            @error('portId') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="conn-reason" class="block text-sm font-medium text-slate-700">Alasan</label>
                <input id="conn-reason" type="text" wire:model="reason" placeholder="{{ $isMoving ? 'Contoh: Pemindahan ODP terdekat' : 'Contoh: Pemasangan baru' }}" class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                @error('reason') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="conn-notes" class="block text-sm font-medium text-slate-700">Catatan tambahan</label>
                <input id="conn-notes" type="text" wire:model="notes" placeholder="Catatan teknisi/operator..." class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm">
                @error('notes') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>

        <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
            <a href="{{ route('customers.show', $customer) }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 disabled:opacity-60">
                {{ $isMoving ? 'Simpan perpindahan port' : 'Simpan koneksi' }}
            </button>
        </div>
    </form>

    {{-- Disconnect Form when currently connected --}}
    @if ($isMoving)
        <form wire:submit="disconnect" class="space-y-4 rounded-2xl border border-rose-200 bg-rose-50/40 p-6">
            <h2 class="text-base font-semibold text-rose-900">Putus koneksi aktif</h2>
            <p class="text-xs text-rose-800">Melepas port saat ini menjadi Tersedia dan mengubah status pelanggan menjadi Nonaktif, Terisolir, atau Menunggu pemasangan.</p>
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <label for="dc-status" class="block text-xs font-medium text-slate-700">Status tujuan</label>
                    <select id="dc-status" wire:model="disconnectStatus" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="inactive">Nonaktif</option>
                        <option value="isolated">Terisolir</option>
                        <option value="pending">Menunggu pemasangan</option>
                    </select>
                </div>
                <div>
                    <label for="dc-reason" class="block text-xs font-medium text-slate-700">Alasan</label>
                    <input id="dc-reason" type="text" wire:model="disconnectReason" placeholder="Alasan pemutusan..." class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="dc-notes" class="block text-xs font-medium text-slate-700">Catatan</label>
                    <input id="dc-notes" type="text" wire:model="disconnectNotes" placeholder="Catatan..." class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                </div>
            </div>
            <div class="flex justify-end">
                <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-10 items-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">
                    Putus koneksi &amp; lepas port
                </button>
            </div>
        </form>
    @endif
</section>

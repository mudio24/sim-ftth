<section class="space-y-6">
    <x-page-header
        eyebrow="Detail Pelanggan"
        :title="$customer->name"
        :description="$customer->area ? 'Wilayah: '.$customer->area->name : null"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pelanggan', 'url' => route('customers.index')],
            ['label' => $customer->name],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('customers.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Daftar pelanggan</a>
            @can('customers.connection')
                <a href="{{ route('customers.connection', $customer) }}" class="inline-flex min-h-10 items-center rounded-xl bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">
                    {{ $customer->odp_port_id ? 'Pindah / kelola koneksi' : 'Hubungkan ke ODP' }}
                </a>
            @endcan
            @can('customers.edit')
                <a href="{{ route('customers.edit', $customer) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
            @endcan
            @can('customers.delete')
                @if ($customer->odp_port_id || $customer->status === \App\Enums\CustomerStatus::Active)
                    <button type="button" wire:click="openDisconnectModal('inactive')" class="inline-flex min-h-10 items-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">
                        Putus koneksi
                    </button>
                @endif
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    @php
        $odp = $customer->odpPort?->odp;
        $pon = $odp?->pon;
        $olt = $pon?->olt;
        $networkArea = $olt?->area ?? $customer->area;
        $statusTone = match ($customer->status) {
            \App\Enums\CustomerStatus::Active => 'bg-emerald-50 text-emerald-800',
            \App\Enums\CustomerStatus::Isolated => 'bg-amber-50 text-amber-800',
            \App\Enums\CustomerStatus::Pending => 'bg-sky-50 text-sky-800',
            \App\Enums\CustomerStatus::Inactive => 'bg-slate-100 text-slate-600',
        };
    @endphp

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
        {{-- Identitas & Alamat --}}
        <dl class="grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 sm:grid-cols-2">
            <div class="bg-white p-5">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama pelanggan</dt>
                <dd class="mt-2 font-semibold text-slate-900">{{ $customer->name }}</dd>
            </div>
            <div class="bg-white p-5">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status layanan</dt>
                <dd class="mt-2">
                    <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $statusTone }}">
                        {{ $customer->status->label() }}
                    </span>
                </dd>
            </div>
            <div class="bg-white p-5">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nomor HP &amp; Email</dt>
                <dd class="mt-2 text-sm font-semibold text-slate-900">{{ $customer->phone ?: '—' }}</dd>
                <dd class="mt-0.5 text-xs text-slate-500">{{ $customer->email ?: 'Email tidak tercatat' }}</dd>
            </div>
            <div class="bg-white p-5">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Paket &amp; Tanggal Pasang</dt>
                <dd class="mt-2 text-sm font-semibold text-slate-900">{{ $customer->service_package ?: '—' }}</dd>
                <dd class="mt-0.5 text-xs text-slate-500">Pasang: {{ $customer->installed_at?->format('d M Y') ?? 'Belum tercatat' }}</dd>
            </div>
            <div class="bg-white p-5 sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alamat pemasangan &amp; GPS</dt>
                <dd class="mt-2 text-sm text-slate-800">{{ $customer->address ?: 'Alamat belum diisi.' }}</dd>
                @if ($customer->latitude !== null && $customer->longitude !== null)
                    <dd class="mt-2 flex flex-wrap items-center gap-3 text-xs">
                        <span class="font-mono text-slate-500">{{ $customer->latitude }}, {{ $customer->longitude }}</span>
                        <a href="https://www.google.com/maps?q={{ $customer->latitude }},{{ $customer->longitude }}" target="_blank" rel="noopener noreferrer" class="font-semibold text-sky-700 hover:text-sky-900">
                            Buka di Google Maps &nearr;
                        </a>
                        @can('map.view')
                            <a href="{{ route('odps.map', ['search' => $customer->name]) }}" class="font-semibold text-slate-600 hover:text-slate-900">
                                Lihat di Peta Jaringan &rarr;
                            </a>
                        @endcan
                    </dd>
                    <dd class="mt-3">
                        <div
                            data-odp-detail-map
                            data-lat="{{ $customer->latitude }}"
                            data-lng="{{ $customer->longitude }}"
                            data-code="Pelanggan"
                            data-name="{{ $customer->name }}"
                            class="h-52 w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100"
                        ></div>
                    </dd>
                @endif
            </div>
            <div class="bg-white p-5 sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Perangkat ONU &amp; Catatan</dt>
                <dd class="mt-2 text-xs text-slate-600">
                    Tipe ONU: <span class="font-semibold text-slate-800">{{ $customer->onu_type ?: '—' }}</span> &middot;
                    SN ONU: <span class="font-mono font-semibold text-slate-800">{{ $customer->onu_serial_number ?: '—' }}</span> &middot;
                    MAC: <span class="font-mono font-semibold text-slate-800">{{ $customer->mac_address ?: '—' }}</span> &middot;
                    RX ONU: <x-optical-badge :value="$customer->rx_power_dbm" label="RX ONU" />
                </dd>
                <dd class="mt-1.5 text-sm text-slate-700">{{ $customer->notes ?: 'Tidak ada catatan.' }}</dd>
            </div>
        </dl>

        {{-- Informasi Jalur Jaringan --}}
        <article class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Informasi jaringan &amp; koneksi ODP</h2>
                <p class="mt-1 text-xs text-slate-500">Jalur infrastruktur dari wilayah hingga port ODP saat ini.</p>

                <dl class="mt-5 space-y-3 text-sm">
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <dt class="text-slate-500">Wilayah</dt>
                        <dd class="font-semibold text-slate-900">
                            @if ($networkArea)
                                <a href="{{ route('areas.show', $networkArea) }}" class="text-sky-700 hover:text-sky-900">{{ $networkArea->name }} ({{ $networkArea->code }})</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <dt class="text-slate-500">Desa / Kecamatan</dt>
                        <dd class="font-semibold text-slate-900">
                            @if ($customer->village)
                                {{ $customer->village->name }}{{ $customer->village->district ? ' ('.$customer->village->district.')' : '' }}
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <dt class="text-slate-500">POP</dt>
                        <dd class="font-semibold text-slate-900">
                            @if ($olt?->pop)
                                <a href="{{ route('pops.show', $olt->pop) }}" class="text-sky-700 hover:text-sky-900">{{ $olt->pop->name }} ({{ $olt->pop->code }})</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <dt class="text-slate-500">OLT</dt>
                        <dd class="font-semibold text-slate-900">
                            @if ($olt)
                                <a href="{{ route('olts.show', $olt) }}" class="text-sky-700 hover:text-sky-900">{{ $olt->name }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <dt class="text-slate-500">PON</dt>
                        <dd class="font-semibold text-slate-900">
                            @if ($pon)
                                <a href="{{ route('pons.show', $pon) }}" class="text-sky-700 hover:text-sky-900">PON {{ $pon->pon_number }}</a>
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <dt class="text-slate-500">ODC</dt>
                        <dd class="font-semibold text-slate-900">
                            @if ($odp?->odc)
                                <a href="{{ route('odcs.show', $odp->odc) }}" class="text-amber-700 hover:underline dark:text-amber-300">{{ $odp->odc->name }} ({{ $odp->odc->code }})</a>
                            @else
                                Langsung dari PON / belum ditautkan
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <dt class="text-slate-500">ODP</dt>
                        <dd class="font-semibold text-slate-900">
                            @if ($odp)
                                <a href="{{ route('odps.show', $odp) }}" class="text-sky-700 hover:text-sky-900">{{ $odp->name }} ({{ $odp->code }})</a>
                            @else
                                Belum terhubung
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between border-b border-slate-100 pb-2.5">
                        <dt class="text-slate-500">Nomor Port</dt>
                        <dd class="font-semibold text-slate-900">
                            @if ($customer->odpPort)
                                Port {{ $customer->odpPort->port_number }}
                            @else
                                —
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between pb-1">
                        <dt class="text-slate-500">SFP PON &amp; Redaman ODP</dt>
                        <dd class="font-mono text-xs font-semibold text-slate-800">
                            {{ $pon?->sfp_type ?: 'SFP —' }}
                            ({{ $pon?->sfp_tx_power_dbm !== null ? $pon->sfp_tx_power_dbm.' dBm' : 'TX —' }})
                            @if ($odp)
                                · IN {{ $odp->in_power_dbm !== null ? $odp->in_power_dbm : '—' }}
                                / OUT {{ $odp->out_power_dbm !== null ? $odp->out_power_dbm : '—' }}
                            @endif
                        </dd>
                    </div>
                </dl>
            </div>

            @if ($odp)
                <div class="mt-6 flex flex-wrap gap-2.5 border-t border-slate-100 pt-4">
                    <a href="{{ route('odps.show', $odp) }}" class="inline-flex min-h-9 items-center rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Lihat detail ODP
                    </a>
                    <a href="{{ route('odps.ports', $odp) }}" class="inline-flex min-h-9 items-center rounded-xl border border-slate-300 px-3.5 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Lihat port ODP
                    </a>
                    @if ($odp->latitude !== null && $odp->longitude !== null)
                        <a href="https://www.google.com/maps?q={{ $odp->latitude }},{{ $odp->longitude }}" target="_blank" rel="noopener noreferrer" class="inline-flex min-h-9 items-center rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2 text-xs font-semibold text-sky-800 hover:bg-sky-100">
                            Lokasi GPS ODP &nearr;
                        </a>
                    @endif
                </div>
            @endif
        </article>
    </div>

    {{-- Dokumen & Foto Pelanggan (KTP, Rumah, Regis) --}}
    @php
        $uploadedPhotoCount = collect(array_keys($photoFields))
            ->filter(fn (string $type): bool => $customer->photoPath($type) !== null)
            ->count();
    @endphp
    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-200 px-6 py-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Dokumen &amp; Foto Pelanggan</h2>
                <p class="mt-0.5 text-xs text-slate-500">Foto KTP, Foto Rumah, dan Foto Regis pelanggan (maksimal 5 MB per foto).</p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 font-mono text-xs font-semibold text-slate-700">
                {{ $uploadedPhotoCount }} / {{ count($photoFields) }} foto
            </span>
        </div>

        <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-3">
            @foreach ($photoFields as $type => $meta)
                @php
                    $prop = $meta['property'];
                    $photoUrl = $customer->photoUrl($type);
                    $stagedFile = $this->{$prop};
                    $stagedPreviewUrl = null;
                    if ($stagedFile && (! method_exists($stagedFile, 'isPreviewable') || $stagedFile->isPreviewable())) {
                        try {
                            $stagedPreviewUrl = $stagedFile->temporaryUrl();
                        } catch (\Throwable) {
                            $stagedPreviewUrl = null;
                        }
                    }
                @endphp
                <div wire:key="customer-show-photo-{{ $type }}" class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <div>
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900">{{ $meta['label'] }}</h3>
                                <p class="text-[11px] text-slate-500">{{ $meta['hint'] }}</p>
                            </div>
                            <span class="rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $photoUrl ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200/70 text-slate-600' }}">
                                {{ $photoUrl ? 'Tersedia' : 'Kosong' }}
                            </span>
                        </div>

                        <div class="mt-3 overflow-hidden rounded-xl border border-slate-200 bg-white">
                            @if ($stagedPreviewUrl)
                                <img src="{{ $stagedPreviewUrl }}" alt="Preview {{ $meta['label'] }}" class="h-44 w-full object-cover">
                            @elseif ($photoUrl)
                                <a href="{{ $photoUrl }}" target="_blank" rel="noopener noreferrer" class="group block">
                                    <img src="{{ $photoUrl }}" alt="{{ $meta['label'] }} - {{ $customer->name }}" class="h-44 w-full object-cover transition group-hover:opacity-95">
                                </a>
                            @else
                                <div class="flex h-44 items-center justify-center px-4 text-center text-xs text-slate-400">
                                    Belum ada {{ $meta['label'] }}
                                </div>
                            @endif
                        </div>

                        @if ($photoUrl)
                            <div class="mt-2 flex items-center justify-between gap-2">
                                <a href="{{ $photoUrl }}" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-sky-700 hover:text-sky-900">
                                    Buka ukuran penuh &nearr;
                                </a>
                                @can('update', $customer)
                                    <button type="button" wire:click="deletePhoto('{{ $type }}')" class="text-xs font-semibold text-rose-700 hover:text-rose-900">
                                        Hapus foto
                                    </button>
                                @endcan
                            </div>
                        @endif
                    </div>

                    @can('update', $customer)
                        <form wire:submit="uploadPhoto('{{ $type }}')" class="space-y-2 border-t border-slate-200/80 pt-3">
                            <label for="detail-photo-{{ $type }}" class="sr-only">Pilih {{ $meta['label'] }}</label>
                            <input
                                id="detail-photo-{{ $type }}"
                                type="file"
                                wire:model="{{ $prop }}"
                                accept="image/jpeg,image/png,image/webp"
                                class="block w-full text-xs text-slate-600 file:mr-2.5 file:rounded-lg file:border-0 file:bg-sky-700 file:px-2.5 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-sky-800"
                            >
                            <div wire:loading wire:target="{{ $prop }}" class="text-[11px] font-medium text-sky-700">Memuat preview...</div>
                            @error($prop) <p class="text-xs text-rose-700">{{ $message }}</p> @enderror
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                wire:target="uploadPhoto('{{ $type }}'),{{ $prop }}"
                                class="inline-flex min-h-9 w-full items-center justify-center rounded-xl bg-sky-700 px-3 py-1.5 text-xs font-semibold text-white hover:bg-sky-800 disabled:opacity-60"
                            >
                                {{ $photoUrl ? 'Ganti '.$meta['label'] : 'Unggah '.$meta['label'] }}
                            </button>
                        </form>
                    @endcan
                </div>
            @endforeach
        </div>
    </article>

    {{-- Riwayat Koneksi Pelanggan --}}
    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="text-base font-semibold text-slate-900">Riwayat koneksi &amp; perpindahan port</h2>
            <p class="mt-0.5 text-xs text-slate-500">Catatan historis pemasangan, perpindahan ODP/port, dan pemutusan koneksi (permanen dan tidak dihapus).</p>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Tindakan</th>
                        <th class="px-5 py-3 font-semibold">ODP / Port Sebelumnya</th>
                        <th class="px-5 py-3 font-semibold">ODP / Port Baru</th>
                        <th class="px-5 py-3 font-semibold">Mulai</th>
                        <th class="px-5 py-3 font-semibold">Berakhir</th>
                        <th class="px-5 py-3 font-semibold">Alasan &amp; Catatan</th>
                        <th class="px-5 py-3 font-semibold">Petugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($histories as $history)
                        <tr wire:key="history-{{ $history->id }}">
                            <td class="whitespace-nowrap px-5 py-3.5 font-semibold text-slate-900">
                                {{ $history->action->label() }}
                                @if ($history->old_status || $history->new_status)
                                    <p class="mt-0.5 font-normal text-slate-500">
                                        {{ $history->old_status?->label() ?? '—' }} &rarr; {{ $history->new_status?->label() ?? '—' }}
                                    </p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">
                                @if ($history->oldOdpPort)
                                    {{ $history->oldOdpPort->odp?->name ?? 'ODP' }} &middot; Port {{ $history->oldOdpPort->port_number }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">
                                @if ($history->newOdpPort)
                                    {{ $history->newOdpPort->odp?->name ?? 'ODP' }} &middot; Port {{ $history->newOdpPort->port_number }}
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">{{ $history->started_at?->format('d M Y H:i') ?? $history->created_at?->format('d M Y H:i') ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">{{ $history->ended_at?->format('d M Y H:i') ?? 'Masih aktif' }}</td>
                            <td class="px-5 py-3.5 text-slate-700">
                                <p class="font-medium">{{ $history->reason ?: '—' }}</p>
                                @if ($history->notes)
                                    <p class="mt-0.5 text-slate-500">{{ $history->notes }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">{{ $history->performedBy?->name ?? 'Sistem' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada riwayat koneksi untuk pelanggan ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($histories->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">{{ $histories->links() }}</div>
        @endif
    </article>

    {{-- Riwayat Redaman Optik End-to-End --}}
    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Riwayat Redaman Optik (Out SFP OLT &rarr; Pelanggan)</h2>
                <p class="mt-0.5 text-xs text-slate-500">Jejak pengukuran daya optik mulai dari modul SFP OLT, input/output ODP, hingga RX pelanggan.</p>
            </div>
            @can('customers.edit')
                <button type="button" wire:click="openOpticalModal" class="inline-flex min-h-9 items-center rounded-xl border border-sky-200 bg-sky-50 px-3.5 py-2 text-xs font-semibold text-sky-800 hover:bg-sky-100">
                    + Catat Redaman
                </button>
            @endcan
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        <th class="px-5 py-3 font-semibold">SFP / Out OLT</th>
                        <th class="px-5 py-3 font-semibold">IN ODP</th>
                        <th class="px-5 py-3 font-semibold">OUT ODP</th>
                        <th class="px-5 py-3 font-semibold">RX Pelanggan</th>
                        <th class="px-5 py-3 font-semibold">Total Loss</th>
                        <th class="px-5 py-3 font-semibold">Tipe ONU &amp; Catatan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($customer->opticalPowerHistories as $optical)
                        <tr wire:key="optical-{{ $optical->id }}">
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $optical->measured_at?->format('d M Y H:i') ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-700">{{ $optical->sfp_type ?: '—' }} {{ $optical->olt_tx_dbm !== null ? '('.$optical->olt_tx_dbm.' dBm)' : '' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-700">{{ $optical->odp_in_dbm !== null ? $optical->odp_in_dbm.' dBm' : '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-700">{{ $optical->odp_out_dbm !== null ? $optical->odp_out_dbm.' dBm' : '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono font-semibold text-slate-900">{{ $optical->customer_rx_dbm !== null ? $optical->customer_rx_dbm.' dBm' : '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-600">{{ $optical->total_loss_db !== null ? $optical->total_loss_db.' dB' : '—' }}</td>
                            <td class="px-5 py-3 text-slate-700">
                                <span class="font-medium">{{ $optical->onu_type ?: '—' }}</span>
                                @if ($optical->notes)
                                    <p class="mt-0.5 text-slate-500">{{ $optical->notes }}</p>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada riwayat pengukuran redaman untuk pelanggan ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    @if ($showOpticalModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-[1px]" role="dialog" aria-modal="true">
            <form wire:submit="saveOpticalMeasurement" class="w-full max-w-md space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
                <h2 class="text-lg font-bold text-slate-900">Catat Redaman Optik</h2>
                @if ($pon || $odp)
                    <div class="space-y-1 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-xs text-slate-600">
                        @if ($pon)
                            <p>
                                Acuan SFP PON:
                                <span class="font-semibold text-slate-800">{{ $pon->sfp_type ?: '—' }}</span>
                                <span class="font-mono text-slate-700">({{ $pon->sfp_tx_power_dbm !== null ? $pon->sfp_tx_power_dbm.' dBm' : 'TX belum diisi' }})</span>
                                <span class="text-slate-500">— diubah melalui edit data PON.</span>
                            </p>
                        @endif
                        @if ($odp)
                            <p>
                                Acuan IN ODP:
                                <span class="font-mono font-semibold text-slate-800">{{ $odp->in_power_dbm !== null ? $odp->in_power_dbm.' dBm' : 'belum diisi' }}</span>
                                <span class="text-slate-500">— diubah melalui edit data ODP.</span>
                            </p>
                        @endif
                    </div>
                @endif
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="opt-out" class="block text-xs font-medium text-slate-700">OUT ODP (dBm)</label>
                        <input id="opt-out" type="text" inputmode="decimal" wire:model="opticalOdpOut" placeholder="-18.50" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-sm">
                    </div>
                    <div>
                        <label for="opt-rx" class="block text-xs font-medium text-slate-700">RX Pelanggan (dBm) *</label>
                        <input id="opt-rx" type="text" inputmode="decimal" wire:model="opticalCustomerRx" placeholder="-21.30" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-sm">
                        @error('opticalCustomerRx') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                </div>
                <div>
                    <label for="opt-notes" class="block text-xs font-medium text-slate-700">Catatan pengukuran</label>
                    <textarea id="opt-notes" rows="2" wire:model="opticalNotes" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div class="flex justify-end gap-2.5 pt-2">
                    <button type="button" wire:click="closeOpticalModal" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-10 items-center rounded-xl bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">Simpan</button>
                </div>
            </form>
        </div>
    @endif

    {{-- Disconnect Modal --}}
    @if ($showDisconnectModal)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-[1px]" role="dialog" aria-modal="true">
            <form wire:submit="disconnectConfirmed" class="w-full max-w-md space-y-4 rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
                <h2 class="text-lg font-bold text-slate-900">Putus koneksi pelanggan</h2>
                <p class="text-sm text-slate-600">Port ODP yang ditempati akan dikembalikan menjadi tersedia dan perubahan akan dicatat pada riwayat koneksi.</p>
                <div>
                    <label for="disconnect-status" class="block text-sm font-medium text-slate-700">Status baru pelanggan</label>
                    <select id="disconnect-status" wire:model="disconnectStatus" class="mt-1.5 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="inactive">Nonaktif</option>
                        <option value="isolated">Terisolir</option>
                        <option value="pending">Menunggu pemasangan</option>
                    </select>
                </div>
                <div>
                    <label for="disconnect-reason" class="block text-sm font-medium text-slate-700">Alasan perubahan</label>
                    <input id="disconnect-reason" type="text" wire:model="disconnectReason" placeholder="Contoh: Berhenti berlangganan / isolir..." class="mt-1.5 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label for="disconnect-notes" class="block text-sm font-medium text-slate-700">Catatan tambahan</label>
                    <textarea id="disconnect-notes" rows="2" wire:model="disconnectNotes" class="mt-1.5 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm"></textarea>
                </div>
                <div class="flex flex-col-reverse justify-end gap-2.5 pt-2 sm:flex-row">
                    <button type="button" wire:click="closeDisconnectModal" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">Putus koneksi</button>
                </div>
            </form>
        </div>
    @endif
</section>

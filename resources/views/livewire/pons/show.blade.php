<section class="space-y-6">
    <x-page-header
        eyebrow="Detail PON"
        :title="$displayTitle"
        :description="$pon->olt ? 'OLT induk: '.$pon->olt->name.' ('.$pon->olt->code.')' : null"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'PON', 'url' => route('pons.index')],
            ['label' => $displayTitle],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('pons.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Daftar PON</a>
            @can('pons.edit')
                <a href="{{ route('pons.edit', $pon) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
                <button type="button" wire:click="toggleStatus" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    {{ $pon->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
            @endcan
            @can('pons.delete')
                <button type="button" wire:click="confirmDelete" class="inline-flex min-h-10 items-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">Hapus</button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    <dl class="grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 sm:grid-cols-2">
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nomor PON</dt>
            <dd class="mt-2 font-semibold text-slate-900">PON {{ $pon->pon_number }}</dd>
            <dd class="mt-0.5 text-xs text-slate-500">Label: {{ $pon->label ?: '—' }}</dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">OLT induk</dt>
            <dd class="mt-2 font-semibold text-slate-900">
                @if ($pon->olt)
                    <a href="{{ route('olts.show', $pon->olt) }}" class="text-sky-700 hover:text-sky-900">{{ $pon->olt->name }} ({{ $pon->olt->code }})</a>
                    @if ($pon->olt->area)
                        <p class="mt-0.5 text-xs font-normal text-slate-500">
                            Wilayah: <a href="{{ route('areas.show', $pon->olt->area) }}" class="hover:text-sky-700">{{ $pon->olt->area->name }}</a>
                        </p>
                    @endif
                @else
                    —
                @endif
            </dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt>
            <dd class="mt-2"><x-status-badge :active="$pon->is_active" /></dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Modul SFP OLT &amp; Output TX</dt>
            <dd class="mt-2 font-semibold text-slate-900">{{ $pon->sfp_type ?: 'Belum ditentukan' }}</dd>
            <dd class="mt-0.5 font-mono text-xs text-slate-600">
                Out SFP: {{ $pon->sfp_tx_power_dbm !== null ? $pon->sfp_tx_power_dbm.' dBm' : 'Belum diisi' }}
            </dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Jumlah ODP terhubung</dt>
            <dd class="mt-2 text-lg font-bold text-slate-900">{{ $pon->odps_count }}</dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi</dt>
            <dd class="mt-2 text-sm leading-6 text-slate-700">{{ $pon->description ?: 'Tidak ada deskripsi.' }}</dd>
        </div>
    </dl>

    {{-- Related ODPs --}}
    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar ODP pada PON ini</h2>
                <p class="mt-0.5 text-sm text-slate-500">Data ODP yang terhubung ke PON {{ $pon->pon_number }}.</p>
            </div>
            @can('odps.create')
                <a href="{{ route('odps.create', ['pon_id' => $pon->id]) }}" wire:navigate class="noc-box-blue inline-flex min-h-9 items-center rounded-xl px-3.5 py-2 text-xs font-bold transition hover:brightness-110">
                    + Tambah ODP
                </a>
            @endcan
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-6 py-3 font-semibold">Nama ODP</th>
                        <th class="px-6 py-3 font-semibold">Kode</th>
                        <th class="px-6 py-3 font-semibold">Wilayah</th>
                        <th class="px-6 py-3 font-semibold">Jumlah Port</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($odps as $odp)
                        <tr>
                            <td class="whitespace-nowrap px-6 py-3.5">
                                <a href="{{ route('odps.show', $odp) }}" class="font-semibold text-sky-700 hover:text-sky-900">{{ $odp->name }}</a>
                            </td>
                            <td class="whitespace-nowrap px-6 py-3.5 font-mono text-xs text-slate-700">{{ $odp->code }}</td>
                            <td class="whitespace-nowrap px-6 py-3.5 text-slate-600">{{ $odp->area?->name ?? '—' }}</td>
                            <td class="whitespace-nowrap px-6 py-3.5 font-semibold text-slate-800">{{ $odp->ports_count }}</td>
                            <td class="whitespace-nowrap px-6 py-3.5 capitalize text-slate-700">{{ $odp->status->value }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada ODP yang terhubung pada PON ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($odps->hasPages())
            <div class="border-t border-slate-200 px-6 py-4">{{ $odps->links() }}</div>
        @endif
    </article>

    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="text-base font-semibold text-slate-900">Riwayat Redaman Optik PON Ini</h2>
            <p class="mt-0.5 text-xs text-slate-500">Pelacakan nilai redaman dari Out SFP PON hingga ODP dan pelanggan.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        <th class="px-5 py-3 font-semibold">ODP</th>
                        <th class="px-5 py-3 font-semibold">Pelanggan</th>
                        <th class="px-5 py-3 font-semibold">SFP / Out OLT</th>
                        <th class="px-5 py-3 font-semibold">IN ODP</th>
                        <th class="px-5 py-3 font-semibold">OUT ODP</th>
                        <th class="px-5 py-3 font-semibold">RX Pelanggan</th>
                        <th class="px-5 py-3 font-semibold">Total Loss</th>
                        @can('pons.edit')
                            <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($opticalHistories as $optical)
                        <tr wire:key="pon-optical-{{ $optical->id }}">
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $optical->measured_at?->format('d M Y H:i') ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-700">{{ $optical->odp?->name ?? '—' }}</td>
                            <td class="px-5 py-3 font-medium text-slate-900">
                                @if ($optical->customer)
                                    <a href="{{ route('customers.show', $optical->customer) }}" wire:navigate class="hover:text-sky-700 hover:underline">{{ $optical->customer->name }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-700">{{ $optical->sfp_type ?: '—' }} {{ $optical->olt_tx_dbm !== null ? '('.$optical->olt_tx_dbm.' dBm)' : '' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-700">{{ $optical->odp_in_dbm !== null ? $optical->odp_in_dbm.' dBm' : '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-700">{{ $optical->odp_out_dbm !== null ? $optical->odp_out_dbm.' dBm' : '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono font-semibold text-slate-900">{{ $optical->customer_rx_dbm !== null ? $optical->customer_rx_dbm.' dBm' : '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-600">{{ $optical->total_loss_db !== null ? $optical->total_loss_db.' dB' : '—' }}</td>
                            @can('pons.edit')
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <button
                                        type="button"
                                        @click="$dispatch('open-optical-power-modal', { customerId: {{ $optical->customer_id ?? 'null' }}, odpId: {{ $optical->odp_id ?? 'null' }} })"
                                        class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-sky-700 hover:border-sky-300 hover:bg-sky-50"
                                    >
                                        Perbarui
                                    </button>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()?->can('pons.edit') ? 9 : 8 }}" class="px-5 py-6 text-center text-sm text-slate-500">Belum ada riwayat pengukuran redaman pada PON ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    <x-confirm-modal
        :open="$confirmingDelete"
        title="Hapus PON"
        :message="'Yakin ingin menghapus PON '.$pon->pon_number.'?'"
        :deletePlan="$deletePlan"
        :selectedOptions="$deleteOptions"
        :modalError="$deleteModalError"
    />

    @can('pons.edit')
        <livewire:components.optical-power-modal :pon-id="$pon->id" :key="'optical-modal-pon-'.$pon->id" />
    @endcan
</section>

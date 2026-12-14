<section class="space-y-6">
    <x-page-header
        eyebrow="Manajemen Port ODP"
        :title="'Port '.$odp->name"
        :description="'Kode: '.$odp->code.' · '.($odp->pon?->olt?->name ?? '—').' · PON '.($odp->pon?->pon_number ?? '—')"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'ODP', 'url' => route('odps.index')],
            ['label' => $odp->name, 'url' => route('odps.show', $odp)],
            ['label' => 'Manajemen Port'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('odps.show', $odp) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Detail ODP</a>
        </x-slot:actions>
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- Capacity Metrics Summary --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-xs font-medium text-slate-500">Total port</p>
            <p class="mt-1.5 text-2xl font-bold text-slate-900">{{ $capacity['total_ports'] }}</p>
        </article>
        <article class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4">
            <p class="text-xs font-semibold text-emerald-800">Tersedia</p>
            <p class="mt-1.5 text-2xl font-bold text-emerald-950">{{ $capacity['available_ports'] }}</p>
        </article>
        <article class="rounded-2xl border border-sky-200 bg-sky-50/60 p-4">
            <p class="text-xs font-semibold text-sky-800">Terpakai</p>
            <p class="mt-1.5 text-2xl font-bold text-sky-950">{{ $capacity['occupied_ports'] }}</p>
        </article>
        <article class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4">
            <p class="text-xs font-semibold text-amber-800">Cadangan</p>
            <p class="mt-1.5 text-2xl font-bold text-amber-950">{{ $capacity['reserved_ports'] }}</p>
        </article>
        <article class="rounded-2xl border border-rose-200 bg-rose-50/60 p-4">
            <p class="text-xs font-semibold text-rose-800">Rusak</p>
            <p class="mt-1.5 text-2xl font-bold text-rose-950">{{ $capacity['damaged_ports'] }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-xs font-medium text-slate-500">Klasifikasi</p>
            <p class="mt-1.5 text-base font-bold text-slate-900">{{ $capacity['label'] }}</p>
            <p class="text-xs text-slate-500">{{ $capacity['utilization_percentage'] }}% terpakai</p>
        </article>
    </div>

    {{-- Capacity Resize (Admin / Operator only) --}}
    @if ($canManagePorts)
        <form wire:submit="updateCapacity" class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-5 shadow-xs sm:flex-row sm:items-end sm:justify-between">
            <div class="w-full sm:max-w-xs">
                <label for="target-capacity" class="block text-sm font-semibold text-slate-800">Ubah jumlah kapasitas port</label>
                <input id="target-capacity" type="number" min="0" max="128" wire:model="targetCapacity" class="mt-2 block min-h-10 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @error('targetCapacity') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-10 items-center justify-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">
                Terapkan kapasitas
            </button>
        </form>
    @endif

    {{-- Port Visualization Grid --}}
    <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Visualisasi port ODP</h2>
                <p class="mt-0.5 text-xs text-slate-500">Port cadangan dan rusak tidak dapat digunakan untuk pemasangan pelanggan.</p>
            </div>
            <div class="flex flex-wrap gap-2 text-[11px] font-semibold">
                <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-emerald-800">Tersedia</span>
                <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-sky-800">Terpakai</span>
                <span class="rounded-full bg-amber-50 px-2.5 py-0.5 text-amber-800">Cadangan</span>
                <span class="rounded-full bg-rose-50 px-2.5 py-0.5 text-rose-800">Rusak</span>
            </div>
        </div>

        @if ($odp->ports->isEmpty())
            <div class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500">
                Belum ada port pada ODP ini.
            </div>
        @else
            <div class="mt-5 grid grid-cols-4 gap-2.5 sm:grid-cols-8 lg:grid-cols-12">
                @foreach ($odp->ports as $port)
                    @php
                        $boxClass = match ($port->status) {
                            \App\Enums\OdpPortStatus::Available => 'border-emerald-300 bg-emerald-50 text-emerald-900',
                            \App\Enums\OdpPortStatus::Occupied => 'border-sky-300 bg-sky-50 text-sky-900',
                            \App\Enums\OdpPortStatus::Reserved => 'border-amber-300 bg-amber-50 text-amber-900',
                            \App\Enums\OdpPortStatus::Damaged => 'border-rose-300 bg-rose-50 text-rose-900',
                        };
                    @endphp
                    <button
                        type="button"
                        wire:click="selectPort({{ $port->id }})"
                        class="flex flex-col items-center justify-center rounded-xl border px-2 py-2.5 text-center transition hover:opacity-80 {{ $boxClass }}"
                    >
                        <span class="text-sm font-bold">P{{ $port->port_number }}</span>
                        <span class="mt-0.5 text-[10px]">{{ $port->status->label() }}</span>
                    </button>
                @endforeach
            </div>
        @endif
    </article>

    {{-- Port Note / Status Panel when Selected --}}
    @if ($selectedPortId !== null)
        @php $selectedPort = $odp->ports->firstWhere('id', $selectedPortId); @endphp
        @if ($selectedPort)
            <div class="rounded-2xl border border-sky-200 bg-sky-50/40 p-5">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-slate-900">Kelola Port {{ $selectedPort->port_number }} (Status: {{ $selectedPort->status->label() }})</h3>
                    <button type="button" wire:click="cancelPortSelection" class="text-xs font-semibold text-slate-500 hover:text-slate-800">Tutup</button>
                </div>
                <div class="mt-3">
                    <label for="port-notes" class="block text-xs font-medium text-slate-700">Keterangan port (opsional)</label>
                    <input id="port-notes" type="text" wire:model="portNotes" placeholder="Alasan pencadangan / keterangan kerusakan..." class="mt-1.5 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                </div>
                <div class="mt-4 flex flex-wrap gap-2">
                    @if ($canManagePorts && $selectedPort->status === \App\Enums\OdpPortStatus::Available)
                        <button type="button" wire:click="changePortStatus({{ $selectedPort->id }}, 'reserved')" class="rounded-xl bg-amber-600 px-3.5 py-2 text-xs font-semibold text-white hover:bg-amber-700">Tandai Cadangan</button>
                    @endif
                    @if ($canManagePorts && $selectedPort->status === \App\Enums\OdpPortStatus::Reserved)
                        <button type="button" wire:click="changePortStatus({{ $selectedPort->id }}, 'available')" class="rounded-xl bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Kembalikan Tersedia</button>
                    @endif
                    @if ($canReportDamaged && in_array($selectedPort->status, [\App\Enums\OdpPortStatus::Available, \App\Enums\OdpPortStatus::Reserved], true))
                        <button type="button" wire:click="changePortStatus({{ $selectedPort->id }}, 'damaged')" class="rounded-xl bg-rose-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-rose-800">Tandai Rusak</button>
                    @endif
                    @if ($canManagePorts && $selectedPort->status === \App\Enums\OdpPortStatus::Damaged)
                        <button type="button" wire:click="changePortStatus({{ $selectedPort->id }}, 'available')" class="rounded-xl bg-emerald-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-emerald-800">Pulihkan ke Tersedia</button>
                    @endif
                </div>
            </div>
        @endif
    @endif

    {{-- Detailed Ports List --}}
    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="text-base font-semibold text-slate-900">Daftar seluruh port</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Port</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Pelanggan</th>
                        <th class="px-5 py-3 font-semibold">Keterangan</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($odp->ports as $port)
                        <tr wire:key="port-row-{{ $port->id }}">
                            <td class="whitespace-nowrap px-5 py-3.5 font-semibold text-slate-900">Port {{ $port->port_number }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-700">{{ $port->status->label() }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">
                                @if ($port->customer)
                                    <a href="{{ route('customers.show', $port->customer) }}" class="font-semibold text-sky-700 hover:text-sky-900">{{ $port->customer->name }}</a>
                                @else
                                    <span class="text-slate-400">Belum terhubung pelanggan</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600">{{ $port->notes ?: '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    @if ($canManagePorts && $port->status === \App\Enums\OdpPortStatus::Available)
                                        <button type="button" wire:click="changePortStatus({{ $port->id }}, 'reserved')" class="rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 hover:bg-amber-100">Cadangan</button>
                                    @endif
                                    @if ($canManagePorts && $port->status === \App\Enums\OdpPortStatus::Reserved)
                                        <button type="button" wire:click="changePortStatus({{ $port->id }}, 'available')" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">Tersedia</button>
                                    @endif
                                    @if ($canReportDamaged && in_array($port->status, [\App\Enums\OdpPortStatus::Available, \App\Enums\OdpPortStatus::Reserved], true))
                                        <button type="button" wire:click="changePortStatus({{ $port->id }}, 'damaged')" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-800 hover:bg-rose-100">Rusak</button>
                                    @endif
                                    @if ($canManagePorts && $port->status === \App\Enums\OdpPortStatus::Damaged)
                                        <button type="button" wire:click="changePortStatus({{ $port->id }}, 'available')" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800 hover:bg-emerald-100">Pulihkan</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada port.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    {{-- Capacity Snapshot History --}}
    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="text-base font-semibold text-slate-900">Riwayat perubahan kapasitas &amp; port</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        <th class="px-5 py-3 font-semibold">Total</th>
                        <th class="px-5 py-3 font-semibold">Tersedia</th>
                        <th class="px-5 py-3 font-semibold">Cadangan</th>
                        <th class="px-5 py-3 font-semibold">Rusak</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Oleh</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($odp->capacityHistories as $history)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $history->recorded_at?->format('d M Y H:i') ?? '—' }}</td>
                            <td class="px-5 py-3 font-semibold">{{ $history->total_ports }}</td>
                            <td class="px-5 py-3 text-emerald-700">{{ $history->available_ports }}</td>
                            <td class="px-5 py-3 text-amber-700">{{ $history->reserved_ports }}</td>
                            <td class="px-5 py-3 text-rose-700">{{ $history->damaged_ports }}</td>
                            <td class="px-5 py-3 capitalize">{{ $history->capacity_status->value }}</td>
                            <td class="px-5 py-3 text-slate-600">{{ $history->recordedBy?->name ?? 'Sistem' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-6 text-center text-slate-500">Belum ada riwayat kapasitas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>
</section>

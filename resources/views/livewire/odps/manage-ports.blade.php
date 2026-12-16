<section class="space-y-6">
    <x-page-header
        eyebrow="NOC Patch Panel · Manajemen Port ODP"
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
            <a href="{{ route('odps.show', $odp) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">&larr; Detail ODP</a>
        </x-slot:actions>
    </x-page-header>

    @if ($odp->has_additional_splitter)
        <div class="noc-box-amber flex flex-wrap items-center justify-between gap-3 rounded-2xl px-5 py-3.5">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-wider text-slate-950">ODP Menggunakan Splitter Tambahan</p>
                <p class="mt-0.5 text-sm font-semibold text-slate-900">
                    Rasio: {{ $odp->additional_splitter_ratio ?: 'Belum ditentukan' }}
                    @if ($odp->additional_splitter_notes)
                        &middot; {{ $odp->additional_splitter_notes }}
                    @endif
                </p>
            </div>
            <span class="rounded-full bg-slate-950/15 px-3 py-1 font-mono text-xs font-bold text-slate-950">EXPANSION</span>
        </div>
    @endif

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-200">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- Capacity Metrics Summary --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <article class="noc-card overflow-hidden">
            <div class="noc-stripe-blue h-1 w-full"></div>
            <div class="p-4">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Total port</p>
                <p class="mt-1.5 font-mono text-2xl font-extrabold tabular-nums text-slate-900 dark:text-white">{{ $capacity['total_ports'] }}</p>
            </div>
        </article>
        <article class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-4 dark:border-emerald-500/30 dark:bg-emerald-500/10">
            <p class="text-xs font-bold text-emerald-800 dark:text-emerald-300">Tersedia</p>
            <p class="mt-1.5 font-mono text-2xl font-extrabold tabular-nums text-emerald-950 dark:text-emerald-200">{{ $capacity['available_ports'] }}</p>
        </article>
        <article class="noc-box-blue rounded-2xl p-4">
            <p class="text-xs font-bold text-sky-100">Terpakai</p>
            <p class="mt-1.5 font-mono text-2xl font-extrabold tabular-nums text-white">{{ $capacity['occupied_ports'] }}</p>
        </article>
        <article class="noc-box-amber rounded-2xl p-4">
            <p class="text-xs font-bold text-slate-900">Cadangan</p>
            <p class="mt-1.5 font-mono text-2xl font-extrabold tabular-nums text-slate-950">{{ $capacity['reserved_ports'] }}</p>
        </article>
        <article class="rounded-2xl border border-rose-200 bg-rose-50/70 p-4 dark:border-rose-500/35 dark:bg-rose-500/10">
            <p class="text-xs font-bold text-rose-800 dark:text-rose-300">Rusak</p>
            <p class="mt-1.5 font-mono text-2xl font-extrabold tabular-nums text-rose-950 dark:text-rose-200">{{ $capacity['damaged_ports'] }}</p>
        </article>
        <article class="noc-card overflow-hidden">
            <div class="{{ $capacity['classification'] === 'full' ? 'noc-stripe-amber' : 'noc-stripe-mixed' }} h-1 w-full"></div>
            <div class="p-4">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">Klasifikasi</p>
                <p class="mt-1.5 text-sm font-bold text-slate-900 dark:text-white">{{ $capacity['label'] }}</p>
                <p class="font-mono text-xs text-slate-500 dark:text-cyan-400">{{ $capacity['utilization_percentage'] }}% terpakai</p>
            </div>
        </article>
    </div>

    {{-- Capacity Resize (Admin / Operator only) --}}
    @if ($canManagePorts)
        <form wire:submit="updateCapacity" class="noc-card flex flex-col gap-3 p-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="w-full sm:max-w-xs">
                <label for="target-capacity" class="block text-sm font-semibold text-slate-800 dark:text-slate-200">Ubah jumlah kapasitas port</label>
                <input id="target-capacity" type="number" min="0" max="128" wire:model="targetCapacity" class="mt-2 block min-h-10 w-full rounded-xl border border-slate-300 px-3.5 py-2 font-mono text-sm focus:border-sky-600 focus:outline-none">
                @error('targetCapacity') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
            </div>
            <button type="submit" wire:loading.attr="disabled" class="noc-box-blue inline-flex min-h-10 items-center justify-center rounded-xl px-5 py-2 text-sm font-bold transition hover:brightness-110">
                Terapkan kapasitas
            </button>
        </form>
    @endif

    {{-- Hardware-Style Rack Port Visualization Grid --}}
    <article class="noc-card overflow-hidden">
        <div class="noc-stripe-mixed h-1 w-full"></div>
        <div class="p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Visualisasi port ODP (Patch Panel)</h2>
                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">Klik slot port untuk mengubah status atau melihat detail pelanggan. Port cadangan &amp; rusak tidak dapat dipakai untuk instalasi.</p>
                </div>
                <div class="flex flex-wrap gap-2 text-[11px] font-bold">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-2.5 py-0.5 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300"><span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span> Tersedia</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-sky-50 px-2.5 py-0.5 text-sky-800 dark:bg-sky-500/15 dark:text-cyan-300"><span class="h-1.5 w-1.5 rounded-full bg-cyan-400"></span> Terpakai</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-amber-50 px-2.5 py-0.5 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300"><span class="h-1.5 w-1.5 rounded-full bg-amber-400"></span> Cadangan</span>
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-rose-50 px-2.5 py-0.5 text-rose-800 dark:bg-rose-500/15 dark:text-rose-300"><span class="h-1.5 w-1.5 rounded-full bg-rose-500"></span> Rusak</span>
                </div>
            </div>

            @if ($odp->ports->isEmpty())
                <div class="mt-5 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-5 py-8 text-center text-sm text-slate-500 dark:border-slate-700 dark:bg-slate-950/50">
                    Belum ada port pada ODP ini.
                </div>
            @else
                <div class="mt-5 rounded-2xl border border-slate-200 bg-slate-100/80 p-3 dark:border-slate-800 dark:bg-slate-950/85">
                    <div class="grid grid-cols-3 gap-2.5 sm:grid-cols-6 lg:grid-cols-8">
                        @foreach ($odp->ports as $port)
                            @php
                                $slotTheme = match ($port->status) {
                                    \App\Enums\OdpPortStatus::Available => 'border-emerald-300 bg-white text-emerald-900 hover:border-emerald-500 dark:border-emerald-500/40 dark:bg-slate-900 dark:text-emerald-300',
                                    \App\Enums\OdpPortStatus::Occupied => 'border-sky-400 bg-gradient-to-br from-blue-600/10 to-cyan-500/15 text-sky-900 hover:border-cyan-400 dark:border-cyan-500/50 dark:from-blue-600/25 dark:to-cyan-500/20 dark:text-cyan-200',
                                    \App\Enums\OdpPortStatus::Reserved => 'border-amber-400 bg-gradient-to-br from-orange-500/10 to-yellow-400/20 text-amber-900 hover:border-orange-500 dark:border-amber-400/50 dark:from-orange-500/20 dark:to-yellow-400/15 dark:text-amber-300',
                                    \App\Enums\OdpPortStatus::Damaged => 'border-rose-400 bg-rose-50 text-rose-900 hover:border-rose-500 dark:border-rose-500/50 dark:bg-rose-500/15 dark:text-rose-300',
                                };
                                $ledClass = match ($port->status) {
                                    \App\Enums\OdpPortStatus::Available => 'bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.75)]',
                                    \App\Enums\OdpPortStatus::Occupied => 'bg-cyan-400 shadow-[0_0_8px_rgba(34,211,238,0.85)]',
                                    \App\Enums\OdpPortStatus::Reserved => 'bg-amber-400 shadow-[0_0_8px_rgba(251,191,36,0.85)]',
                                    \App\Enums\OdpPortStatus::Damaged => 'bg-rose-500 shadow-[0_0_8px_rgba(244,63,94,0.85)] animate-pulse',
                                };
                                $isSelected = $selectedPortId === $port->id;
                            @endphp
                            <button
                                type="button"
                                wire:click="selectPort({{ $port->id }})"
                                class="relative flex flex-col items-start rounded-xl border p-2.5 text-left transition hover:-translate-y-0.5 {{ $slotTheme }} {{ $isSelected ? 'ring-2 ring-cyan-400 ring-offset-2 dark:ring-offset-slate-950' : '' }}"
                            >
                                <div class="flex w-full items-center justify-between">
                                    <span class="font-mono text-xs font-extrabold">P{{ str_pad((string) $port->port_number, 2, '0', STR_PAD_LEFT) }}</span>
                                    <span class="h-2 w-2 rounded-full {{ $ledClass }}" aria-hidden="true"></span>
                                </div>
                                <span class="mt-1.5 text-[10px] font-bold uppercase tracking-wide opacity-80">{{ $port->status->label() }}</span>
                                @if ($port->customer)
                                    <span class="mt-1 w-full truncate text-[10px] font-semibold">{{ $port->customer->name }}</span>
                                    @if ($port->customer->rx_power_dbm !== null)
                                        <span class="font-mono text-[9px] opacity-80">{{ $port->customer->rx_power_dbm }} dBm</span>
                                    @endif
                                @else
                                    <span class="mt-1 text-[10px] opacity-50">—</span>
                                @endif
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </article>

    {{-- Port Note / Status Panel when Selected --}}
    @if ($selectedPortId !== null)
        @php $selectedPort = $odp->ports->firstWhere('id', $selectedPortId); @endphp
        @if ($selectedPort)
            <div class="noc-card overflow-hidden">
                <div class="noc-stripe-blue h-1 w-full"></div>
                <div class="p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h3 class="text-sm font-bold text-slate-900 dark:text-white">Kelola Port {{ $selectedPort->port_number }} (Status: {{ $selectedPort->status->label() }})</h3>
                        <button type="button" wire:click="cancelPortSelection" class="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white">Tutup</button>
                    </div>
                    <div class="mt-3">
                        <label for="port-notes" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Keterangan port (opsional)</label>
                        <input id="port-notes" type="text" wire:model="portNotes" placeholder="Alasan pencadangan / keterangan kerusakan..." class="mt-1.5 block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2 text-sm">
                    </div>
                    <div class="mt-4 flex flex-wrap gap-2">
                        @if ($canManagePorts && $selectedPort->status === \App\Enums\OdpPortStatus::Available)
                            <button type="button" wire:click="changePortStatus({{ $selectedPort->id }}, 'reserved')" class="noc-box-amber rounded-xl px-4 py-2 text-xs font-bold transition hover:brightness-105">Tandai Cadangan</button>
                        @endif
                        @if ($canManagePorts && $selectedPort->status === \App\Enums\OdpPortStatus::Reserved)
                            <button type="button" wire:click="changePortStatus({{ $selectedPort->id }}, 'available')" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">Kembalikan Tersedia</button>
                        @endif
                        @if ($canReportDamaged && in_array($selectedPort->status, [\App\Enums\OdpPortStatus::Available, \App\Enums\OdpPortStatus::Reserved], true))
                            <button type="button" wire:click="changePortStatus({{ $selectedPort->id }}, 'damaged')" class="rounded-xl bg-rose-600 px-4 py-2 text-xs font-bold text-white hover:bg-rose-700">Tandai Rusak</button>
                        @endif
                        @if ($canManagePorts && $selectedPort->status === \App\Enums\OdpPortStatus::Damaged)
                            <button type="button" wire:click="changePortStatus({{ $selectedPort->id }}, 'available')" class="rounded-xl bg-emerald-600 px-4 py-2 text-xs font-bold text-white hover:bg-emerald-700">Pulihkan ke Tersedia</button>
                        @endif
                    </div>
                </div>
            </div>
        @endif
    @endif

    {{-- Detailed Ports List --}}
    <article class="noc-card overflow-hidden">
        <div class="border-b border-slate-200 px-6 py-4 dark:border-slate-800">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Daftar seluruh port</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Port</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Pelanggan</th>
                        <th class="px-5 py-3 font-semibold">RX ONU</th>
                        <th class="px-5 py-3 font-semibold">Keterangan</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                    @forelse ($odp->ports as $port)
                        <tr wire:key="port-row-{{ $port->id }}" class="hover:bg-slate-50/70 dark:hover:bg-slate-800/40">
                            <td class="whitespace-nowrap px-5 py-3.5 font-mono font-bold text-slate-900 dark:text-white">Port {{ $port->port_number }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-700 dark:text-slate-300">{{ $port->status->label() }}</td>
                            <td class="px-5 py-3.5 text-xs text-slate-600 dark:text-slate-300">
                                @if ($port->customer)
                                    <a href="{{ route('customers.show', $port->customer) }}" class="font-semibold text-sky-700 hover:text-sky-900 dark:text-cyan-400">{{ $port->customer->name }}</a>
                                @else
                                    <span class="text-slate-400">Belum terhubung pelanggan</span>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5">
                                @if ($port->customer)
                                    <x-optical-badge :value="$port->customer->rx_power_dbm" label="RX ONU" />
                                @else
                                    <span class="text-xs text-slate-400">—</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-xs text-slate-600 dark:text-slate-400">{{ $port->notes ?: '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                    @if ($canManagePorts && $port->status === \App\Enums\OdpPortStatus::Available)
                                        <button type="button" wire:click="changePortStatus({{ $port->id }}, 'reserved')" class="rounded-lg border border-amber-300 bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-800 hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300">Cadangan</button>
                                    @endif
                                    @if ($canManagePorts && $port->status === \App\Enums\OdpPortStatus::Reserved)
                                        <button type="button" wire:click="changePortStatus({{ $port->id }}, 'available')" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300">Tersedia</button>
                                    @endif
                                    @if ($canReportDamaged && in_array($port->status, [\App\Enums\OdpPortStatus::Available, \App\Enums\OdpPortStatus::Reserved], true))
                                        <button type="button" wire:click="changePortStatus({{ $port->id }}, 'damaged')" class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1 text-xs font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-300">Rusak</button>
                                    @endif
                                    @if ($canManagePorts && $port->status === \App\Enums\OdpPortStatus::Damaged)
                                        <button type="button" wire:click="changePortStatus({{ $port->id }}, 'available')" class="rounded-lg border border-emerald-200 bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300">Pulihkan</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-8 text-center text-sm text-slate-500">Belum ada port.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    {{-- Capacity Snapshot History --}}
    <article class="noc-card overflow-hidden">
        <div class="border-b border-slate-200 px-6 py-4 dark:border-slate-800">
            <h2 class="text-base font-bold text-slate-900 dark:text-white">Riwayat perubahan kapasitas &amp; port</h2>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs dark:divide-slate-800">
                <thead class="bg-slate-50 uppercase tracking-wide text-slate-500 dark:bg-slate-950/60 dark:text-slate-400">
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
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/70">
                    @forelse ($odp->capacityHistories as $history)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-600 dark:text-slate-400">{{ $history->recorded_at?->format('d M Y H:i') ?? '—' }}</td>
                            <td class="px-5 py-3 font-mono font-bold">{{ $history->total_ports }}</td>
                            <td class="px-5 py-3 font-mono text-emerald-700 dark:text-emerald-400">{{ $history->available_ports }}</td>
                            <td class="px-5 py-3 font-mono text-amber-700 dark:text-amber-400">{{ $history->reserved_ports }}</td>
                            <td class="px-5 py-3 font-mono text-rose-700 dark:text-rose-400">{{ $history->damaged_ports }}</td>
                            <td class="px-5 py-3 capitalize">{{ $history->capacity_status->value }}</td>
                            <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $history->recordedBy?->name ?? 'Sistem' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-5 py-6 text-center text-slate-500">Belum ada riwayat kapasitas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>
</section>

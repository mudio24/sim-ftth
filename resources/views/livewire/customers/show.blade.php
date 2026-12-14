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
            @if ($canManage)
                <a href="{{ route('customers.connection', $customer) }}" class="inline-flex min-h-10 items-center rounded-xl bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">
                    {{ $customer->odp_port_id ? 'Pindah / kelola koneksi' : 'Hubungkan ke ODP' }}
                </a>
                <a href="{{ route('customers.edit', $customer) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
                @if ($customer->odp_port_id || $customer->status === \App\Enums\CustomerStatus::Active)
                    <button type="button" wire:click="openDisconnectModal('inactive')" class="inline-flex min-h-10 items-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">
                        Putus koneksi
                    </button>
                @endif
            @endif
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

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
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
                            Buka lokasi pelanggan &nearr;
                        </a>
                    </dd>
                @endif
            </div>
            <div class="bg-white p-5 sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Perangkat ONU &amp; Catatan</dt>
                <dd class="mt-2 text-xs text-slate-600">
                    SN ONU: <span class="font-mono font-semibold text-slate-800">{{ $customer->onu_serial_number ?: '—' }}</span> &middot;
                    MAC: <span class="font-mono font-semibold text-slate-800">{{ $customer->mac_address ?: '—' }}</span>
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
                        <dt class="text-slate-500">ODP</dt>
                        <dd class="font-semibold text-slate-900">
                            @if ($odp)
                                <a href="{{ route('odps.show', $odp) }}" class="text-sky-700 hover:text-sky-900">{{ $odp->name }} ({{ $odp->code }})</a>
                            @else
                                Belum terhubung
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-center justify-between pb-1">
                        <dt class="text-slate-500">Nomor Port</dt>
                        <dd class="font-semibold text-slate-900">
                            @if ($customer->odpPort)
                                Port {{ $customer->odpPort->port_number }}
                            @else
                                —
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

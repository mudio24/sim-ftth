<section class="space-y-6">
    <x-page-header
        eyebrow="Koneksi Pelanggan"
        title="Riwayat koneksi pelanggan"
        description="Log permanen pemasangan, perpindahan port/ODP, perubahan status, dan pemutusan koneksi."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Riwayat koneksi'],
        ]"
    />

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="flex flex-col gap-3 border-b border-slate-200 p-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-1 flex-col gap-3 sm:flex-row sm:items-center">
                <div class="w-full sm:max-w-sm">
                    <label for="history-search" class="sr-only">Cari riwayat koneksi</label>
                    <input id="history-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama pelanggan, ODP, alasan..." class="block min-h-10 w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                </div>
                <div class="w-full sm:w-52">
                    <label for="history-action" class="sr-only">Filter tindakan</label>
                    <select id="history-action" wire:model.live="action" class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm">
                        <option value="all">Semua tindakan</option>
                        @foreach ($actions as $actionOption)
                            <option value="{{ $actionOption->value }}">{{ $actionOption->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div wire:loading.delay class="text-xs font-medium text-sky-700">Memuat riwayat...</div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Pelanggan</th>
                        <th class="px-5 py-3 font-semibold">Tindakan</th>
                        <th class="px-5 py-3 font-semibold">Port Lama</th>
                        <th class="px-5 py-3 font-semibold">Port Baru</th>
                        <th class="px-5 py-3 font-semibold">Mulai &ndash; Berakhir</th>
                        <th class="px-5 py-3 font-semibold">Alasan &amp; Petugas</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($histories as $history)
                        <tr wire:key="global-history-{{ $history->id }}">
                            <td class="whitespace-nowrap px-5 py-3.5">
                                @if ($history->customer)
                                    <a href="{{ route('customers.show', $history->customer) }}" class="font-semibold text-sky-700 hover:text-sky-900">{{ $history->customer->name }}</a>
                                @else
                                    —
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 font-semibold text-slate-800">{{ $history->action->label() }}</td>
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
                            <td class="whitespace-nowrap px-5 py-3.5 text-slate-600">
                                <p>{{ $history->started_at?->format('d M Y H:i') ?? $history->created_at?->format('d M Y H:i') ?? '—' }}</p>
                                <p class="text-slate-400">{{ $history->ended_at ? 's.d. '.$history->ended_at->format('d M Y H:i') : 'Masih aktif' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-700">
                                <p class="font-medium">{{ $history->reason ?: '—' }}</p>
                                <p class="text-slate-500">{{ $history->performedBy?->name ?? 'Sistem' }}</p>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada riwayat koneksi pelanggan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($histories->hasPages())
            <div class="border-t border-slate-200 px-5 py-4">{{ $histories->links() }}</div>
        @endif
    </div>
</section>

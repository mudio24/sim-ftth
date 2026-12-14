<section>
    <x-page-header
        eyebrow="Audit"
        title="Activity log"
        description="Riwayat tindakan pengguna pada aplikasi."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Riwayat aktivitas'],
        ]"
    />

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-4">
            <label for="activity-search" class="sr-only">Cari aktivitas</label>
            <input id="activity-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari tindakan atau pengguna..." class="block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100 sm:max-w-sm">
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        <th class="px-5 py-3 font-semibold">Pengguna</th>
                        <th class="px-5 py-3 font-semibold">Tindakan</th>
                        <th class="px-5 py-3 font-semibold">Objek</th>
                        <th class="px-5 py-3 font-semibold">Alamat IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $log->created_at?->format('d M Y H:i:s') ?? '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <p class="font-medium text-slate-900">{{ $log->user?->name ?? 'Pengguna dihapus' }}</p>
                                @if ($log->user)
                                    <p class="mt-1 text-xs text-slate-500">{{ $log->user->email }}</p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 font-medium text-slate-800">{{ $log->action }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $log->subject_type ? class_basename($log->subject_type) : '—' }}{{ $log->subject_id ? ' #'.$log->subject_id : '' }}</td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-10 text-center text-slate-500">Belum ada aktivitas yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-5 py-4">{{ $logs->links() }}</div>
    </div>
</section>

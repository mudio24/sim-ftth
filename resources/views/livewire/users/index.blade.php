<section>
    <x-page-header
        eyebrow="Administrasi"
        title="Manajemen pengguna"
        description="Kelola akun, role, dan status akses."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Manajemen pengguna'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('users.create') }}" class="inline-flex min-h-10 items-center rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-sky-800">Tambah pengguna</a>
        </x-slot:actions>
    </x-page-header>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-200 p-4">
            <label for="user-search" class="sr-only">Cari nama atau email</label>
            <input id="user-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau email..." class="block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100 sm:max-w-sm">
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Pengguna</th>
                        <th class="px-5 py-3 font-semibold">Role</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-4">
                                <p class="font-semibold text-slate-900">{{ $user->name }}</p>
                                <p class="mt-1 text-slate-500">{{ $user->email }}</p>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <span class="capitalize text-slate-700">{{ $user->roles->pluck('name')->join(', ') ?: '—' }}</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <span @class([
                                    'rounded-full px-2.5 py-1 text-xs font-semibold',
                                    'bg-emerald-50 text-emerald-800' => $user->is_active,
                                    'bg-slate-100 text-slate-600' => ! $user->is_active,
                                ])>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <a href="{{ route('users.show', $user) }}" class="font-semibold text-sky-700 hover:text-sky-900">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">Tidak ada pengguna yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-5 py-4">{{ $users->links() }}</div>
    </div>
</section>

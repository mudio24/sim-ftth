<section>
    <x-page-header
        eyebrow="Administrasi"
        title="Manajemen pengguna"
        description="Kelola akun, username, nomor telepon, template role, dan custom kredensial hak akses."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Manajemen pengguna'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('users.create') }}" class="noc-box-blue inline-flex min-h-10 items-center rounded-xl px-4 py-2.5 text-sm font-bold transition hover:brightness-110">Tambah pengguna</a>
        </x-slot:actions>
    </x-page-header>

    <div class="noc-card overflow-hidden">
        <div class="border-b border-slate-200 p-4">
            <label for="user-search" class="sr-only">Cari nama, email, username, atau telepon</label>
            <input id="user-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama, email, username, atau telepon..." class="block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none sm:max-w-sm">
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Pengguna &amp; Kredensial Login</th>
                        <th class="px-5 py-3 font-semibold">Role &amp; Hak Akses</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Tindakan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        <tr>
                            <td class="whitespace-nowrap px-5 py-4">
                                <p class="font-semibold text-slate-900">{{ $user->name }}</p>
                                <p class="mt-0.5 text-xs text-slate-500">{{ $user->email }}</p>
                                @if ($user->username || $user->phone)
                                    <p class="mt-1 flex flex-wrap gap-2 font-mono text-[11px] text-slate-500">
                                        @if ($user->username)
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5">@<span>{{ $user->username }}</span></span>
                                        @endif
                                        @if ($user->phone)
                                            <span class="rounded bg-slate-100 px-1.5 py-0.5">{{ $user->phone }}</span>
                                        @endif
                                    </p>
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="rounded-full bg-sky-50 px-2.5 py-0.5 text-xs font-semibold text-sky-700">{{ $user->displayRole() }}</span>
                                    @if ($user->use_custom_permissions)
                                        <span class="noc-box-amber rounded-full px-2.5 py-0.5 font-mono text-[10px] font-bold">
                                            Custom ({{ $user->permissions->count() }})
                                        </span>
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500">Preset</span>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <x-status-badge :active="$user->is_active" />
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

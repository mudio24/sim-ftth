<section class="space-y-4">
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
            <a href="{{ route('users.create') }}" class="noc-box-blue inline-flex min-h-10 items-center rounded-xl px-4 py-2.5 text-sm font-bold transition hover:brightness-110">+ Tambah pengguna</a>
        </x-slot:actions>
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-medium text-rose-800 dark:border-rose-500/35 dark:bg-rose-500/10 dark:text-rose-300">
            {{ $errorMessage }}
        </div>
    @endif

    <div class="noc-card overflow-hidden">
        <div class="flex flex-col gap-3 border-b border-slate-200 p-4 dark:border-slate-800">
            <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 lg:grid-cols-4">
                <div>
                    <label for="user-search" class="sr-only">Cari nama, email, username, atau telepon</label>
                    <input id="user-search" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama, email, username, HP..." class="block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm focus:border-sky-600 focus:outline-none">
                </div>
                <div>
                    <label for="user-role-filter" class="sr-only">Filter role</label>
                    <select id="user-role-filter" wire:model.live="roleFilter" class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none">
                        <option value="">Semua role</option>
                        @foreach ($roles as $availableRole)
                            <option value="{{ $availableRole->name }}">{{ \App\Models\User::roleLabel($availableRole->name) }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="user-status-filter" class="sr-only">Filter status</label>
                    <select id="user-status-filter" wire:model.live="statusFilter" class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none">
                        <option value="all">Semua status</option>
                        <option value="active">Aktif</option>
                        <option value="inactive">Nonaktif</option>
                    </select>
                </div>
                <div>
                    <label for="user-mode-filter" class="sr-only">Filter mode hak akses</label>
                    <select id="user-mode-filter" wire:model.live="modeFilter" class="block min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm focus:border-sky-600 focus:outline-none">
                        <option value="all">Semua mode akses</option>
                        <option value="preset">Preset Template</option>
                        <option value="custom">Custom Akses</option>
                    </select>
                </div>
            </div>

            @if ($search !== '' || $roleFilter !== '' || $statusFilter !== 'all' || $modeFilter !== 'all')
                <div class="flex items-center justify-between gap-2 text-xs">
                    <span class="text-slate-500">Filter aktif diterapkan.</span>
                    <button type="button" wire:click="resetFilters" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 font-semibold text-slate-700 hover:bg-slate-50">Reset filter</button>
                </div>
            @endif
        </div>

        {{-- Desktop Table --}}
        <div class="hidden overflow-x-auto md:block">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Pengguna &amp; Kredensial Login</th>
                        <th class="px-5 py-3 font-semibold">Role &amp; Hak Akses</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($users as $user)
                        @php
                            $targetIsAdmin = $user->hasRole('admin');
                            $isSelf = auth()->id() === $user->id;
                            $canManageTarget = ! $targetIsAdmin || $actorIsAdmin;
                            $roleModel = $user->roles->first();
                            $diff = $user->use_custom_permissions
                                ? \App\Models\User::diffPermissions(
                                    $user->permissions->pluck('name')->all(),
                                    $roleModel ? $roleModel->permissions->pluck('name')->all() : []
                                )
                                : ['added' => [], 'removed' => []];
                        @endphp
                        <tr wire:key="user-row-{{ $user->id }}" class="hover:bg-slate-50/70">
                            <td class="whitespace-nowrap px-5 py-4">
                                <a href="{{ route('users.show', $user) }}" class="font-semibold text-slate-900 hover:text-sky-700">{{ $user->name }}</a>
                                @if ($isSelf)
                                    <span class="ml-1.5 rounded bg-sky-100 px-1.5 py-0.5 text-[10px] font-bold text-sky-700 dark:bg-sky-500/20 dark:text-sky-300">Anda</span>
                                @endif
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
                                        @if (count($diff['added']) > 0)
                                            <span class="rounded-full bg-emerald-50 px-2 py-0.5 font-mono text-[10px] font-bold text-emerald-700">+{{ count($diff['added']) }}</span>
                                        @endif
                                        @if (count($diff['removed']) > 0)
                                            <span class="rounded-full bg-rose-50 px-2 py-0.5 font-mono text-[10px] font-bold text-rose-700">-{{ count($diff['removed']) }}</span>
                                        @endif
                                    @else
                                        <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500">Preset</span>
                                    @endif
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-5 py-4">
                                <x-status-badge :active="$user->is_active" />
                            </td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <x-action-dropdown>
                                    <a href="{{ route('users.show', $user) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Detail</a>
                                    @if ($canManageTarget)
                                        <a href="{{ route('users.edit', $user) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-slate-700 hover:bg-slate-100">Edit &amp; Kredensial</a>
                                    @endif
                                    @if ($canManageTarget && ! $isSelf)
                                        <a href="{{ route('users.reset-password', $user) }}" wire:navigate class="block rounded-lg px-3 py-2 text-xs font-medium text-amber-700 hover:bg-amber-50">Reset sandi</a>
                                        <button
                                            type="button"
                                            wire:click="toggleStatus({{ $user->id }})"
                                            class="block w-full rounded-lg px-3 py-2 text-left text-xs font-semibold {{ $user->is_active ? 'text-rose-700 hover:bg-rose-50' : 'text-emerald-700 hover:bg-emerald-50' }}"
                                        >
                                            {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    @endif
                                </x-action-dropdown>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="px-5 py-10 text-center text-slate-500">Tidak ada pengguna yang cocok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Mobile Card List --}}
        <div class="divide-y divide-slate-100 md:hidden">
            @forelse ($users as $user)
                @php
                    $targetIsAdmin = $user->hasRole('admin');
                    $isSelf = auth()->id() === $user->id;
                    $canManageTarget = ! $targetIsAdmin || $actorIsAdmin;
                @endphp
                <article wire:key="user-card-{{ $user->id }}" class="space-y-2.5 p-4">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <a href="{{ route('users.show', $user) }}" class="block truncate text-sm font-bold text-slate-900 hover:text-sky-700">
                                {{ $user->name }}
                                @if ($isSelf)
                                    <span class="ml-1 rounded bg-sky-100 px-1.5 py-0.5 text-[10px] font-bold text-sky-700">Anda</span>
                                @endif
                            </a>
                            <p class="truncate text-xs text-slate-500">{{ $user->email }}</p>
                        </div>
                        <x-status-badge :active="$user->is_active" />
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px]">
                        <span class="rounded-full bg-sky-50 px-2.5 py-0.5 font-semibold text-sky-700">{{ $user->displayRole() }}</span>
                        @if ($user->use_custom_permissions)
                            <span class="noc-box-amber rounded-full px-2 py-0.5 font-mono text-[10px] font-bold">Custom ({{ $user->permissions->count() }})</span>
                        @else
                            <span class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-medium text-slate-500">Preset</span>
                        @endif
                        @if ($user->username)
                            <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-slate-600">@<span>{{ $user->username }}</span></span>
                        @endif
                    </div>
                    <div class="flex flex-wrap gap-1.5 pt-0.5">
                        <a href="{{ route('users.show', $user) }}" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 px-2.5 py-1 text-[11px] font-semibold text-slate-700">Detail</a>
                        @if ($canManageTarget)
                            <a href="{{ route('users.edit', $user) }}" class="inline-flex min-h-8 items-center rounded-lg border border-sky-200 bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-800">Edit</a>
                        @endif
                        @if ($canManageTarget && ! $isSelf)
                            <a href="{{ route('users.reset-password', $user) }}" class="inline-flex min-h-8 items-center rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-[11px] font-semibold text-amber-800">Reset sandi</a>
                        @endif
                    </div>
                </article>
            @empty
                <p class="px-4 py-10 text-center text-sm text-slate-500">Tidak ada pengguna yang cocok.</p>
            @endforelse
        </div>

        <div class="border-t border-slate-200 px-5 py-4">{{ $users->links() }}</div>
    </div>
</section>

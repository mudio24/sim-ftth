<section class="mx-auto max-w-5xl">
    <x-page-header
        eyebrow="Manajemen Pengguna"
        :title="$editing ? 'Edit pengguna' : 'Tambah pengguna'"
        description="Atur identitas login (email, username, telepon), template role, serta matriks hak akses per menu (Lihat, Tambah, Edit, Hapus, Full Akses)."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Manajemen pengguna', 'url' => route('users.index')],
            ['label' => $editing ? 'Edit pengguna' : 'Tambah pengguna'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('users.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Kembali ke pengguna</a>
        </x-slot:actions>
    </x-page-header>

    <form wire:submit="save" class="noc-card overflow-hidden">
        <div class="noc-stripe-mixed h-1.5 w-full"></div>
        <div class="space-y-6 p-6 sm:p-8">
            {{-- Identitas & Kredensial Login --}}
            <div>
                <h2 class="text-sm font-bold uppercase tracking-wider text-sky-700 dark:text-cyan-400">Identitas &amp; Kredensial Login</h2>
                <p class="mt-0.5 text-xs text-slate-500">Pengguna dapat masuk menggunakan Email, Username, maupun Nomor Telepon yang terdaftar.</p>
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <label for="name" class="block text-sm font-medium text-slate-700">Nama lengkap</label>
                        <input id="name" type="text" wire:model="name" autocomplete="name" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none">
                        @error('name') <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
                        <input id="email" type="email" wire:model="email" autocomplete="email" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none">
                        @error('email') <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="username" class="block text-sm font-medium text-slate-700">Username (opsional)</label>
                        <input id="username" type="text" wire:model="username" autocomplete="off" placeholder="misal: noc_pamanukan" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 font-mono text-sm focus:border-sky-600 focus:outline-none">
                        <p class="mt-1 text-[11px] text-slate-500">Huruf kecil, angka, titik, underscore, atau strip.</p>
                        @error('username') <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="phone" class="block text-sm font-medium text-slate-700">Nomor telepon / HP (opsional)</label>
                        <input id="phone" type="text" wire:model="phone" autocomplete="tel" placeholder="misal: 081234567890" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 font-mono text-sm focus:border-sky-600 focus:outline-none">
                        <p class="mt-1 text-[11px] text-slate-500">Format 08... atau +62 otomatis dinormalisasi.</p>
                        @error('phone') <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Template Role & Status --}}
            <div class="grid grid-cols-1 gap-4 border-t border-slate-200 pt-6 sm:grid-cols-2">
                <div>
                    <label for="role" class="block text-sm font-medium text-slate-700">Template Role</label>
                    <select
                        id="role"
                        wire:model.live="role"
                        @disabled(! $canManageRoles || $isEditingSelf)
                        class="mt-2 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none disabled:cursor-not-allowed disabled:opacity-70"
                    >
                        @foreach ($roles as $availableRole)
                            <option value="{{ $availableRole->name }}">{{ \App\Models\User::roleLabel($availableRole->name) }}</option>
                        @endforeach
                    </select>
                    @error('role') <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    @if ($isEditingSelf)
                        <p class="mt-1.5 text-xs text-amber-700 dark:text-amber-400">Role akun sendiri tidak dapat diubah dari halaman ini.</p>
                    @elseif (! $canManageRoles)
                        <p class="mt-1.5 text-xs text-slate-500">Anda tidak memiliki izin <strong>Atur Role &amp; Hak Akses</strong>, sehingga role &amp; izin hanya bersifat baca-saja.</p>
                    @endif
                </div>
                <div>
                    <span class="block text-sm font-medium text-slate-700">Status akun</span>
                    <label class="mt-3 inline-flex cursor-pointer items-center gap-2.5 text-sm text-slate-700">
                        <input type="checkbox" wire:model="isActive" @disabled($isEditingSelf) class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 disabled:opacity-60">
                        <span>Akun aktif dan dapat login</span>
                    </label>
                    @error('is_active') <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Template & Custom Matriks Hak Akses --}}
            <div class="space-y-4 border-t border-slate-200 pt-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-sky-700 dark:text-cyan-400">Matriks Hak Akses per Menu</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Gunakan template bawaan role atau aktifkan mode custom untuk mengatur centang Lihat, Tambah, Edit, Hapus, hingga Full Akses per menu.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            wire:click="$set('useCustomPermissions', false)"
                            @disabled(! $canManageRoles)
                            @class([
                                'min-h-9 rounded-xl px-3 text-xs font-bold transition disabled:cursor-not-allowed disabled:opacity-60',
                                'noc-box-blue' => ! $useCustomPermissions,
                                'border border-slate-300 bg-white text-slate-700' => $useCustomPermissions,
                            ])
                        >
                            Ikuti Template Role
                        </button>
                        <button
                            type="button"
                            wire:click="$set('useCustomPermissions', true)"
                            @disabled(! $canManageRoles)
                            @class([
                                'min-h-9 rounded-xl px-3 text-xs font-bold transition disabled:cursor-not-allowed disabled:opacity-60',
                                'noc-box-amber' => $useCustomPermissions,
                                'border border-slate-300 bg-white text-slate-700' => ! $useCustomPermissions,
                            ])
                        >
                            Custom per User ({{ count($selectedPermissions) }})
                        </button>
                    </div>
                </div>

                @if ($useCustomPermissions)
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-300 bg-amber-50/70 px-4 py-2.5 text-xs dark:border-amber-500/35 dark:bg-amber-500/10">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-semibold text-amber-800 dark:text-amber-300">
                                Mode Custom Aktif ({{ \App\Models\User::roleLabel($role) }}):
                            </span>
                            @if (count($permissionDiff['added']) === 0 && count($permissionDiff['removed']) === 0)
                                <span class="rounded-full bg-white/80 px-2 py-0.5 font-mono text-[10px] font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">Sama dengan template</span>
                            @else
                                @if (count($permissionDiff['added']) > 0)
                                    <span class="rounded-full bg-emerald-100 px-2 py-0.5 font-mono text-[10px] font-bold text-emerald-800 dark:bg-emerald-500/20 dark:text-emerald-300">+{{ count($permissionDiff['added']) }} tambahan</span>
                                @endif
                                @if (count($permissionDiff['removed']) > 0)
                                    <span class="rounded-full bg-rose-100 px-2 py-0.5 font-mono text-[10px] font-bold text-rose-800 dark:bg-rose-500/20 dark:text-rose-300">-{{ count($permissionDiff['removed']) }} dicabut</span>
                                @endif
                            @endif
                        </div>
                        @if ($canManageRoles)
                            <div class="flex flex-wrap gap-2">
                                <button type="button" wire:click="applyRoleTemplate" class="rounded-lg border border-amber-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-amber-800 hover:bg-amber-100">Salin Template Role</button>
                                <button type="button" wire:click="selectAllPermissions" class="rounded-lg border border-sky-300 bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-800 hover:bg-sky-100">Pilih Semua</button>
                                <button type="button" wire:click="clearPermissions" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">Kosongkan</button>
                            </div>
                        @endif
                    </div>
                @endif

                @if ($missingDependencies !== [])
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border border-orange-300 bg-orange-50 px-4 py-2.5 text-xs dark:border-orange-500/35 dark:bg-orange-500/10">
                        <span class="font-medium text-orange-800 dark:text-orange-300">
                            Izin dasar belum aktif:
                            <strong>{{ collect($missingDependencies)->map(fn ($p) => \App\Models\User::permissionLabel($p))->join(', ') }}</strong>.
                            Menu terkait mungkin tidak muncul atau mengembalikan 403 tanpa izin lihat/dasar tersebut.
                        </span>
                        @if ($canManageRoles)
                            <button type="button" wire:click="addMissingDependencies" class="rounded-lg bg-orange-600 px-3 py-1 text-[11px] font-bold text-white hover:bg-orange-700">
                                Tambahkan izin dasar
                            </button>
                        @endif
                    </div>
                @endif

                @error('permissions')
                    <p class="rounded-xl border border-rose-300 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700">{{ $message }}</p>
                @enderror

                <div class="flex flex-wrap items-center gap-3 text-[11px] text-slate-500">
                    <span>Keterangan:</span>
                    <span class="rounded bg-emerald-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-emerald-800">+ Ditambah dari template</span>
                    <span class="rounded bg-rose-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-rose-800">- Dicabut dari template</span>
                    <span class="rounded bg-slate-200 px-1.5 py-0.5 font-mono text-[10px] font-bold text-slate-700">Lihat</span>
                    <span class="rounded bg-sky-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-sky-800">Kelola</span>
                    <span class="rounded bg-rose-100 px-1.5 py-0.5 font-mono text-[10px] font-bold text-rose-800">Kritis</span>
                </div>

                {{-- Matriks CRUD per Menu --}}
                @foreach ($permissionMatrix as $groupName => $rows)
                    <div class="overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950/60">
                        <div class="flex items-center justify-between gap-2 border-b border-slate-200 bg-slate-50 px-4 py-2.5 dark:border-slate-800 dark:bg-slate-900/70">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">{{ $groupName }}</h3>
                            @if ($useCustomPermissions && $canManageRoles)
                                <div class="flex items-center gap-2 text-[11px] font-semibold">
                                    <button type="button" wire:click="togglePermissionGroup(@js($groupName), true)" class="text-sky-700 hover:underline dark:text-cyan-400">Aktifkan semua</button>
                                    <span class="text-slate-300">|</span>
                                    <button type="button" wire:click="togglePermissionGroup(@js($groupName), false)" class="text-slate-500 hover:underline">Matikan semua</button>
                                </div>
                            @endif
                        </div>

                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100 text-xs">
                                <thead class="bg-slate-50/70 text-[10px] font-bold uppercase tracking-wider text-slate-500 dark:bg-slate-900/40">
                                    <tr>
                                        <th class="px-4 py-2.5 text-left">Menu / Modul</th>
                                        <th class="w-16 px-2 py-2.5 text-center">Lihat</th>
                                        <th class="w-16 px-2 py-2.5 text-center">Tambah</th>
                                        <th class="w-16 px-2 py-2.5 text-center">Edit</th>
                                        <th class="w-20 px-2 py-2.5 text-center">Hapus</th>
                                        <th class="w-36 px-2 py-2.5 text-center">Khusus</th>
                                        <th class="w-24 px-3 py-2.5 text-center">Full Akses</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 dark:divide-slate-800/80">
                                    @foreach ($rows as $row)
                                        @php
                                            $rowKeys = array_values(array_map(static fn ($p) => $p['key'], $row['permissions']));
                                            $allRowChecked = count($rowKeys) > 0 && count(array_diff($rowKeys, $selectedPermissions)) === 0;
                                            $matrixDisabled = ! $useCustomPermissions || ! $canManageRoles;
                                        @endphp
                                        <tr wire:key="perm-row-{{ $row['key'] }}" class="hover:bg-slate-50/60 dark:hover:bg-slate-900/40">
                                            <td class="px-4 py-3">
                                                <p class="font-bold text-slate-800 dark:text-slate-100">{{ $row['label'] }}</p>
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $row['description'] }}</p>
                                            </td>
                                            @foreach (['view', 'create', 'edit', 'delete', 'extra'] as $col)
                                                @php $perm = $row['permissions'][$col] ?? null; @endphp
                                                <td class="px-2 py-3 text-center">
                                                    @if ($perm)
                                                        @php
                                                            $pKey = $perm['key'];
                                                            $isAdded = $useCustomPermissions && in_array($pKey, $permissionDiff['added'], true);
                                                            $isRemoved = $useCustomPermissions && in_array($pKey, $permissionDiff['removed'], true);
                                                            $cellTone = $isAdded
                                                                ? 'ring-2 ring-emerald-400/70 bg-emerald-50 dark:bg-emerald-500/15'
                                                                : ($isRemoved ? 'ring-2 ring-rose-400/70 bg-rose-50 dark:bg-rose-500/15' : '');
                                                            $accentClass = $col === 'delete'
                                                                ? 'text-rose-600 focus:ring-rose-500'
                                                                : 'text-sky-600 focus:ring-sky-500';
                                                        @endphp
                                                        <label
                                                            class="inline-flex flex-col items-center justify-center gap-1 rounded-lg px-1.5 py-1 {{ $cellTone }} {{ $matrixDisabled ? 'cursor-not-allowed opacity-75' : 'cursor-pointer' }}"
                                                            title="{{ $perm['label'] }}"
                                                        >
                                                            <input
                                                                type="checkbox"
                                                                value="{{ $pKey }}"
                                                                wire:model.live="selectedPermissions"
                                                                @disabled($matrixDisabled)
                                                                aria-label="{{ $perm['label'] }}"
                                                                class="h-4 w-4 rounded border-slate-300 {{ $accentClass }} disabled:opacity-60"
                                                            >
                                                            @if ($col === 'extra')
                                                                <span class="max-w-32 text-[10px] leading-tight font-medium text-slate-600 dark:text-slate-300">{{ $perm['label'] }}</span>
                                                            @elseif ($row['key'] === 'odp_field' && $col === 'edit')
                                                                <span class="max-w-28 text-[10px] leading-tight font-medium text-slate-600 dark:text-slate-300">Catatan &amp; Lapor</span>
                                                            @elseif ($row['key'] === 'customers' && $col === 'delete')
                                                                <span class="text-[9px] font-medium text-slate-500">Nonaktif</span>
                                                            @endif
                                                        </label>
                                                    @else
                                                        <span class="text-slate-300 dark:text-slate-700">&mdash;</span>
                                                    @endif
                                                </td>
                                            @endforeach
                                            <td class="px-3 py-3 text-center">
                                                <label class="inline-flex items-center justify-center gap-1.5 rounded-lg border px-2.5 py-1 text-[11px] font-bold transition {{ $allRowChecked ? 'border-emerald-300 bg-emerald-50 text-emerald-800 dark:border-emerald-500/40 dark:bg-emerald-500/15 dark:text-emerald-300' : 'border-slate-200 bg-slate-50 text-slate-600 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-300' }} {{ $matrixDisabled ? 'cursor-not-allowed opacity-70' : 'cursor-pointer hover:border-sky-400' }}">
                                                    <input
                                                        type="checkbox"
                                                        @checked($allRowChecked)
                                                        @disabled($matrixDisabled)
                                                        wire:click="toggleModuleFullAccess('{{ $row['key'] }}', {{ $allRowChecked ? 'false' : 'true' }})"
                                                        aria-label="Full Akses {{ $row['label'] }}"
                                                        class="h-3.5 w-3.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500 disabled:opacity-60"
                                                    >
                                                    <span>Full</span>
                                                </label>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endforeach

                {{-- Izin Non-CRUD: Monitoring & Sistem --}}
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ($permissionExtras as $groupName => $items)
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">{{ $groupName }}</h3>
                                @if ($useCustomPermissions && $canManageRoles)
                                    <div class="flex items-center gap-1.5 text-[10px] font-semibold">
                                        <button type="button" wire:click="togglePermissionGroup(@js($groupName), true)" class="text-sky-700 hover:underline dark:text-cyan-400">Semua</button>
                                        <span class="text-slate-300">|</span>
                                        <button type="button" wire:click="togglePermissionGroup(@js($groupName), false)" class="text-slate-500 hover:underline">Mati</button>
                                    </div>
                                @endif
                            </div>
                            <div class="mt-3 space-y-2.5">
                                @foreach ($items as $permKey => $permMeta)
                                    @php
                                        $isLockedSelf = in_array($permKey, $lockedSelfPermissions, true);
                                        $isSqlRestricted = $permKey === 'manage-sql-backup' && ! $actorIsAdmin;
                                        $isDisabled = ! $useCustomPermissions || ! $canManageRoles || $isLockedSelf || $isSqlRestricted;
                                        $isAdded = $useCustomPermissions && in_array($permKey, $permissionDiff['added'], true);
                                        $isRemoved = $useCustomPermissions && in_array($permKey, $permissionDiff['removed'], true);
                                        $levelTone = match ($permMeta['level'] ?? 'read') {
                                            'danger' => 'bg-rose-100 text-rose-800 dark:bg-rose-500/20 dark:text-rose-300',
                                            'write' => 'bg-sky-100 text-sky-800 dark:bg-sky-500/20 dark:text-sky-300',
                                            default => 'bg-slate-200 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
                                        };
                                        $levelLabel = match ($permMeta['level'] ?? 'read') {
                                            'danger' => 'Kritis',
                                            'write' => 'Kelola',
                                            default => 'Lihat',
                                        };
                                    @endphp
                                    <label class="flex items-start gap-2.5 rounded-lg p-1.5 transition {{ $isAdded ? 'bg-emerald-50/70 dark:bg-emerald-500/10' : ($isRemoved ? 'bg-rose-50/60 dark:bg-rose-500/10' : '') }} {{ $isDisabled ? 'cursor-not-allowed opacity-80' : 'cursor-pointer hover:bg-white/70 dark:hover:bg-slate-900/60' }}">
                                        <input
                                            type="checkbox"
                                            value="{{ $permKey }}"
                                            wire:model.live="selectedPermissions"
                                            @disabled($isDisabled)
                                            class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-sky-600 focus:ring-sky-500 disabled:opacity-60"
                                        >
                                        <span class="min-w-0 flex-1">
                                            <span class="flex flex-wrap items-center gap-1.5">
                                                <span class="text-xs font-semibold text-slate-800 dark:text-slate-100">{{ $permMeta['label'] }}</span>
                                                <span class="rounded px-1.5 py-0.5 font-mono text-[9px] font-bold uppercase {{ $levelTone }}">{{ $levelLabel }}</span>
                                                @if ($isAdded)
                                                    <span class="rounded bg-emerald-100 px-1.5 py-0.5 font-mono text-[9px] font-bold text-emerald-800">+ Tambahan</span>
                                                @elseif ($isRemoved)
                                                    <span class="rounded bg-rose-100 px-1.5 py-0.5 font-mono text-[9px] font-bold text-rose-800">- Dicabut</span>
                                                @endif
                                                @if ($isLockedSelf)
                                                    <span class="rounded bg-amber-100 px-1.5 py-0.5 font-mono text-[9px] font-bold text-amber-800">Wajib aktif</span>
                                                @elseif ($isSqlRestricted)
                                                    <span class="rounded bg-slate-200 px-1.5 py-0.5 font-mono text-[9px] font-bold text-slate-600">Khusus Admin</span>
                                                @endif
                                            </span>
                                            <span class="mt-0.5 block text-[11px] leading-4 text-slate-500 dark:text-slate-400">{{ $permMeta['description'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Kata Sandi --}}
            <div class="border-t border-slate-200 pt-6" x-data="{ openPassword: {{ (! $editing || $errors->has('password') || $password !== '' || $passwordConfirmation !== '') ? 'true' : 'false' }} }">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-sky-700 dark:text-cyan-400">{{ $editing ? 'Reset kata sandi (opsional)' : 'Kata sandi awal' }}</h2>
                        @if ($editing)
                            <p class="mt-0.5 text-xs text-slate-500">Biarkan tertutup jika hanya mengubah identitas atau hak akses.</p>
                        @endif
                    </div>
                    @if ($editing)
                        <button type="button" @click="openPassword = !openPassword" class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50" x-text="openPassword ? 'Tutup ubah sandi' : 'Ganti kata sandi'"></button>
                    @endif
                </div>
                <div x-show="openPassword" x-cloak class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div x-data="{ show: false }">
                        <label for="password" class="block text-sm font-medium text-slate-700">{{ $editing ? 'Kata sandi baru' : 'Kata sandi' }}</label>
                        <div class="relative mt-2">
                            <input id="password" :type="show ? 'text' : 'password'" wire:model="password" autocomplete="new-password" class="block w-full rounded-xl border border-slate-300 px-3 py-2.5 pr-24 text-sm focus:border-sky-600 focus:outline-none">
                            <button type="button" @click="show = !show" class="absolute inset-y-0 right-2 my-auto inline-flex h-8 items-center rounded-lg px-2.5 text-xs font-semibold text-slate-500 hover:text-sky-600 dark:text-slate-400 dark:hover:text-cyan-400" x-text="show ? 'Sembunyikan' : 'Lihat'"></button>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">Minimal 6 karakter. Disarankan mengombinasikan huruf dan angka.</p>
                        @error('password') <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                    <div x-data="{ show: false }">
                        <label for="password-confirmation" class="block text-sm font-medium text-slate-700">Konfirmasi kata sandi</label>
                        <div class="relative mt-2">
                            <input id="password-confirmation" :type="show ? 'text' : 'password'" wire:model="passwordConfirmation" autocomplete="new-password" class="block w-full rounded-xl border border-slate-300 px-3 py-2.5 pr-24 text-sm focus:border-sky-600 focus:outline-none">
                            <button type="button" @click="show = !show" class="absolute inset-y-0 right-2 my-auto inline-flex h-8 items-center rounded-lg px-2.5 text-xs font-semibold text-slate-500 hover:text-sky-600 dark:text-slate-400 dark:hover:text-cyan-400" x-text="show ? 'Sembunyikan' : 'Lihat'"></button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-200 pt-5 sm:flex-row">
                <a href="{{ route('users.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="noc-box-blue rounded-xl px-5 py-2.5 text-sm font-bold transition hover:brightness-110">Simpan pengguna</button>
            </div>
        </div>
    </form>
</section>

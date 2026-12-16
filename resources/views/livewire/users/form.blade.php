<section class="mx-auto max-w-4xl">
    <x-page-header
        eyebrow="Manajemen Pengguna"
        :title="$editing ? 'Edit pengguna' : 'Tambah pengguna'"
        description="Atur identitas login (email, username, telepon), template role, serta custom kredensial hak akses modul per pengguna."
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
                    <select id="role" wire:model.live="role" class="mt-2 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none">
                        @foreach ($roles as $availableRole)
                            <option value="{{ $availableRole->name }}">{{ \App\Models\User::roleLabel($availableRole->name) }}</option>
                        @endforeach
                    </select>
                    @error('role') <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    @if ($editing && auth()->id() === $userId)
                        <p class="mt-1.5 text-xs text-amber-700 dark:text-amber-400">Role akun sendiri tidak dapat diubah dari halaman ini.</p>
                    @endif
                </div>
                <div>
                    <span class="block text-sm font-medium text-slate-700">Status akun</span>
                    <label class="mt-3 inline-flex cursor-pointer items-center gap-2.5 text-sm text-slate-700">
                        <input type="checkbox" wire:model="isActive" class="h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                        <span>Akun aktif dan dapat login</span>
                    </label>
                    @error('is_active') <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                </div>
            </div>

            {{-- Template & Custom Kredensial Hak Akses --}}
            <div class="border-t border-slate-200 pt-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-sm font-bold uppercase tracking-wider text-sky-700 dark:text-cyan-400">Kredensial Hak Akses Modul</h2>
                        <p class="mt-0.5 text-xs text-slate-500">Gunakan template bawaan role atau aktifkan mode custom untuk mencentang izin secara spesifik.</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            wire:click="$set('useCustomPermissions', false)"
                            @class([
                                'min-h-9 rounded-xl px-3 text-xs font-bold transition',
                                'noc-box-blue' => ! $useCustomPermissions,
                                'border border-slate-300 bg-white text-slate-700' => $useCustomPermissions,
                            ])
                        >
                            Ikuti Template Role
                        </button>
                        <button
                            type="button"
                            wire:click="$set('useCustomPermissions', true)"
                            @class([
                                'min-h-9 rounded-xl px-3 text-xs font-bold transition',
                                'noc-box-amber' => $useCustomPermissions,
                                'border border-slate-300 bg-white text-slate-700' => ! $useCustomPermissions,
                            ])
                        >
                            Custom per User ({{ count($selectedPermissions) }})
                        </button>
                    </div>
                </div>

                @if ($useCustomPermissions)
                    <div class="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-xl border border-amber-300 bg-amber-50/70 px-4 py-2.5 text-xs dark:border-amber-500/35 dark:bg-amber-500/10">
                        <span class="font-semibold text-amber-800 dark:text-amber-300">
                            Mode Custom Aktif: Hak akses pengguna ini mengikuti daftar centang di bawah (terlepas dari bawaan role {{ \App\Models\User::roleLabel($role) }}).
                        </span>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" wire:click="applyRoleTemplate" class="rounded-lg border border-amber-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-amber-800 hover:bg-amber-100">Salin Template Role</button>
                            <button type="button" wire:click="selectAllPermissions" class="rounded-lg border border-sky-300 bg-sky-50 px-2.5 py-1 text-[11px] font-semibold text-sky-800 hover:bg-sky-100">Pilih Semua</button>
                            <button type="button" wire:click="clearPermissions" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-700 hover:bg-slate-50">Kosongkan</button>
                        </div>
                    </div>
                @endif

                @error('permissions')
                    <p class="mt-2 rounded-xl border border-rose-300 bg-rose-50 px-3.5 py-2 text-xs font-semibold text-rose-700">{{ $message }}</p>
                @enderror

                <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach ($permissionGroups as $groupName => $items)
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/50">
                            <h3 class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">{{ $groupName }}</h3>
                            <div class="mt-3 space-y-2.5">
                                @foreach ($items as $permKey => $permMeta)
                                    <label class="flex items-start gap-2.5 {{ $useCustomPermissions ? 'cursor-pointer' : 'cursor-not-allowed opacity-80' }}">
                                        <input
                                            type="checkbox"
                                            value="{{ $permKey }}"
                                            wire:model.live="selectedPermissions"
                                            @disabled(! $useCustomPermissions)
                                            class="mt-0.5 h-4 w-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500 disabled:opacity-60"
                                        >
                                        <span class="min-w-0">
                                            <span class="block text-xs font-semibold text-slate-800 dark:text-slate-100">{{ $permMeta['label'] }}</span>
                                            <span class="block text-[11px] leading-4 text-slate-500 dark:text-slate-400">{{ $permMeta['description'] }}</span>
                                        </span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            {{-- Kata Sandi --}}
            <div class="border-t border-slate-200 pt-6">
                <h2 class="text-sm font-bold uppercase tracking-wider text-sky-700 dark:text-cyan-400">{{ $editing ? 'Reset kata sandi (opsional)' : 'Kata sandi awal' }}</h2>
                @if ($editing)
                    <p class="mt-1 text-xs text-slate-500">Kosongkan jika tidak ingin mengganti kata sandi.</p>
                @endif
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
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

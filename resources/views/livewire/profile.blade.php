<section class="mx-auto max-w-3xl space-y-6">
    <x-page-header
        eyebrow="Akun"
        title="Profil pengguna"
        description="Perbarui informasi profil dan kata sandi akun Anda."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Profil'],
        ]"
    />

    <form wire:submit="saveProfile" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold">Informasi profil</h2>
        <div>
            <label for="profile-name" class="block text-sm font-medium text-slate-700">Nama</label>
            <input id="profile-name" type="text" wire:model="name" autocomplete="name" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
            @error('name') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="profile-email" class="block text-sm font-medium text-slate-700">Email</label>
            <input id="profile-email" type="email" wire:model="email" autocomplete="email" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none">
            @error('email') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="profile-username" class="block text-sm font-medium text-slate-700">Username (opsional)</label>
                <input id="profile-username" type="text" wire:model="username" autocomplete="off" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 font-mono text-sm focus:border-sky-600 focus:outline-none">
                @error('username') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="profile-phone" class="block text-sm font-medium text-slate-700">Nomor telepon / HP (opsional)</label>
                <input id="profile-phone" type="text" wire:model="phone" autocomplete="tel" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 font-mono text-sm focus:border-sky-600 focus:outline-none">
                @error('phone') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>
        <div>
            <span class="block text-sm font-medium text-slate-700">Role</span>
            <div class="mt-2 flex flex-wrap gap-2">
                @forelse ($roles as $role)
                    <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold text-sky-800">{{ \App\Models\User::roleLabel($role) }}</span>
                @empty
                    <span class="text-sm text-slate-500">Belum ada role.</span>
                @endforelse
            </div>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="noc-box-blue rounded-xl px-5 py-2.5 text-sm font-bold transition hover:brightness-110">Simpan profil</button>
        </div>
    </form>

    <form wire:submit="changePassword" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold">Ubah kata sandi</h2>
        <div>
            <label for="current-password" class="block text-sm font-medium text-slate-700">Kata sandi saat ini</label>
            <input id="current-password" type="password" wire:model="currentPassword" autocomplete="current-password" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
            @error('current_password') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div x-data="{ show: false }">
            <label for="new-password" class="block text-sm font-medium text-slate-700">Kata sandi baru</label>
            <div class="relative mt-2">
                <input id="new-password" :type="show ? 'text' : 'password'" wire:model="newPassword" autocomplete="new-password" class="block w-full rounded-xl border border-slate-300 px-3 py-2.5 pr-24 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-2 my-auto inline-flex h-8 items-center rounded-lg px-2.5 text-xs font-semibold text-slate-500 hover:text-sky-600 dark:text-slate-400 dark:hover:text-cyan-400" x-text="show ? 'Sembunyikan' : 'Lihat'"></button>
            </div>
            <p class="mt-1 text-xs text-slate-500">Minimal 6 karakter. Disarankan mengombinasikan huruf dan angka.</p>
            @error('password') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div x-data="{ show: false }">
            <label for="confirm-password" class="block text-sm font-medium text-slate-700">Konfirmasi kata sandi baru</label>
            <div class="relative mt-2">
                <input id="confirm-password" :type="show ? 'text' : 'password'" wire:model="newPasswordConfirmation" autocomplete="new-password" class="block w-full rounded-xl border border-slate-300 px-3 py-2.5 pr-24 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                <button type="button" @click="show = !show" class="absolute inset-y-0 right-2 my-auto inline-flex h-8 items-center rounded-lg px-2.5 text-xs font-semibold text-slate-500 hover:text-sky-600 dark:text-slate-400 dark:hover:text-cyan-400" x-text="show ? 'Sembunyikan' : 'Lihat'"></button>
            </div>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="noc-box-amber rounded-xl px-5 py-2.5 text-sm font-bold transition hover:brightness-105">Ubah kata sandi</button>
        </div>
    </form>

    <article class="noc-card overflow-hidden">
        <div class="noc-stripe-mixed h-1 w-full"></div>
        <div class="p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Hak Akses Akun Anda</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $useCustomPermissions ? 'Akun ini memakai hak akses custom per pengguna.' : 'Akun ini mengikuti hak akses bawaan role Anda.' }}
                        Hubungi Administrator jika memerlukan akses tambahan.
                    </p>
                </div>
                <span class="noc-box-blue rounded-full px-3 py-1 font-mono text-xs font-bold">{{ count($effectivePermissions) }} izin aktif</span>
            </div>

            @foreach ($permissionMatrix as $groupName => $rows)
                <div class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 bg-slate-50 px-4 py-2 text-xs font-bold uppercase tracking-wider text-slate-600">{{ $groupName }}</div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-xs">
                            <thead class="bg-slate-50/70 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-2 text-left">Menu</th>
                                    <th class="w-14 px-2 py-2 text-center">Lihat</th>
                                    <th class="w-14 px-2 py-2 text-center">Tambah</th>
                                    <th class="w-14 px-2 py-2 text-center">Edit</th>
                                    <th class="w-14 px-2 py-2 text-center">Hapus</th>
                                    <th class="w-28 px-2 py-2 text-center">Khusus</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($rows as $row)
                                    <tr>
                                        <td class="px-4 py-2 font-semibold text-slate-800">{{ $row['label'] }}</td>
                                        @foreach (['view', 'create', 'edit', 'delete', 'extra'] as $col)
                                            @php $perm = $row['permissions'][$col] ?? null; @endphp
                                            <td class="px-2 py-2 text-center">
                                                @if ($perm)
                                                    @php $granted = in_array($perm['key'], $effectivePermissions, true); @endphp
                                                    <span class="inline-flex rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $granted ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-400' }}" title="{{ $perm['label'] }}">
                                                        {{ $granted ? '✓' : '—' }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-200">&mdash;</span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach

            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach ($permissionExtras as $groupName => $items)
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">{{ $groupName }}</h3>
                        <ul class="mt-2.5 space-y-1.5 text-xs">
                            @foreach ($items as $permKey => $permMeta)
                                @php $granted = in_array($permKey, $effectivePermissions, true); @endphp
                                <li class="flex items-center justify-between gap-2">
                                    <span class="{{ $granted ? 'font-semibold text-slate-900' : 'text-slate-400 line-through' }}">{{ $permMeta['label'] }}</span>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $granted ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-400' }}">
                                        {{ $granted ? 'AKTIF' : 'OFF' }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </article>
</section>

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
</section>

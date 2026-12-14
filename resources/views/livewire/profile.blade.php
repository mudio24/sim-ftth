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
            <input id="profile-email" type="email" wire:model="email" autocomplete="email" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
            @error('email') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <span class="block text-sm font-medium text-slate-700">Role</span>
            <div class="mt-2 flex flex-wrap gap-2">
                @forelse ($roles as $role)
                    <span class="rounded-full bg-sky-50 px-3 py-1 text-xs font-semibold capitalize text-sky-800">{{ $role }}</span>
                @empty
                    <span class="text-sm text-slate-500">Belum ada role.</span>
                @endforelse
            </div>
        </div>
        <div class="flex justify-end">
            <button type="submit" class="rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-sky-800">Simpan profil</button>
        </div>
    </form>

    <form wire:submit="changePassword" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-semibold">Ubah kata sandi</h2>
        <div>
            <label for="current-password" class="block text-sm font-medium text-slate-700">Kata sandi saat ini</label>
            <input id="current-password" type="password" wire:model="currentPassword" autocomplete="current-password" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
            @error('current_password') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="new-password" class="block text-sm font-medium text-slate-700">Kata sandi baru</label>
            <input id="new-password" type="password" wire:model="newPassword" autocomplete="new-password" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
            <p class="mt-1 text-xs text-slate-500">Minimal 12 karakter, dengan huruf besar, huruf kecil, dan angka.</p>
            @error('password') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="confirm-password" class="block text-sm font-medium text-slate-700">Konfirmasi kata sandi baru</label>
            <input id="confirm-password" type="password" wire:model="newPasswordConfirmation" autocomplete="new-password" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
        </div>
        <div class="flex justify-end">
            <button type="submit" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-700">Ubah kata sandi</button>
        </div>
    </form>
</section>

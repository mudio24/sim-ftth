<section class="mx-auto max-w-3xl">
    <x-page-header
        eyebrow="Manajemen Pengguna"
        :title="$editing ? 'Edit pengguna' : 'Tambah pengguna'"
        description="Kata sandi tidak pernah ditampilkan atau disimpan dalam bentuk teks."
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

    <form wire:submit="save" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div>
            <label for="name" class="block text-sm font-medium text-slate-700">Nama</label>
            <input id="name" type="text" wire:model="name" autocomplete="name" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
            @error('name') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email" class="block text-sm font-medium text-slate-700">Email</label>
            <input id="email" type="email" wire:model="email" autocomplete="email" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
            @error('email') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="role" class="block text-sm font-medium text-slate-700">Role</label>
            <select id="role" wire:model="role" class="mt-2 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm capitalize focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
                @foreach ($roles as $availableRole)
                    <option value="{{ $availableRole->name }}">{{ ucfirst($availableRole->name) }}</option>
                @endforeach
            </select>
            @error('role') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
            @if ($editing && auth()->id() === $userId)
                <p class="mt-2 text-xs text-amber-700">Role akun sendiri tidak dapat diubah dari halaman ini.</p>
            @endif
        </div>
        <div>
            <span class="block text-sm font-medium text-slate-700">Status akun</span>
            <label class="mt-2 inline-flex items-center gap-2 text-sm text-slate-700">
                <input type="checkbox" wire:model="isActive" class="rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                Akun aktif dan dapat login
            </label>
            @error('is_active') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div class="border-t border-slate-100 pt-5">
            <h2 class="text-sm font-semibold text-slate-800">{{ $editing ? 'Reset kata sandi (opsional)' : 'Kata sandi awal' }}</h2>
            @if ($editing)
                <p class="mt-1 text-xs text-slate-500">Kosongkan jika tidak ingin mengganti kata sandi.</p>
            @endif
        </div>
        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">{{ $editing ? 'Kata sandi baru' : 'Kata sandi' }}</label>
            <input id="password" type="password" wire:model="password" autocomplete="new-password" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
            <p class="mt-1 text-xs text-slate-500">Minimal 12 karakter, dengan huruf besar, huruf kecil, dan angka.</p>
            @error('password') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password-confirmation" class="block text-sm font-medium text-slate-700">Konfirmasi kata sandi</label>
            <input id="password-confirmation" type="password" wire:model="passwordConfirmation" autocomplete="new-password" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
        </div>
        <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
            <a href="{{ route('users.index') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-sky-800">Simpan pengguna</button>
        </div>
    </form>
</section>

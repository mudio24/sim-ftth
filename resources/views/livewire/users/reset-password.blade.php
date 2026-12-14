<section class="mx-auto max-w-xl">
    <x-page-header
        eyebrow="Manajemen Pengguna"
        title="Reset kata sandi"
        :description="'Buat kata sandi baru untuk '.$user->name.' ('.$user->email.').'"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Manajemen pengguna', 'url' => route('users.index')],
            ['label' => $user->name, 'url' => route('users.show', $user)],
            ['label' => 'Reset kata sandi'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('users.show', $user) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Kembali ke detail pengguna</a>
        </x-slot:actions>
    </x-page-header>

    <form wire:submit="resetPassword" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div>
            <label for="password" class="block text-sm font-medium text-slate-700">Kata sandi baru</label>
            <input id="password" type="password" wire:model="password" autocomplete="new-password" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
            <p class="mt-1 text-xs text-slate-500">Minimal 12 karakter, dengan huruf besar, huruf kecil, dan angka.</p>
            @error('password') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password-confirmation" class="block text-sm font-medium text-slate-700">Konfirmasi kata sandi</label>
            <input id="password-confirmation" type="password" wire:model="passwordConfirmation" autocomplete="new-password" class="mt-2 block w-full rounded-xl border border-slate-300 px-3 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
        </div>
        <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
            <a href="{{ route('users.show', $user) }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" class="rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-sky-800">Reset kata sandi</button>
        </div>
    </form>
</section>

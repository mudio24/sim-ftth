<section class="mx-auto max-w-3xl">
    <x-page-header
        eyebrow="Manajemen Wilayah"
        :title="$editing ? 'Edit wilayah' : 'Tambah wilayah'"
        description="Lengkapi identitas wilayah layanan FTTH dengan kode wilayah yang unik."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Wilayah', 'url' => route('areas.index')],
            ['label' => $editing ? 'Edit wilayah' : 'Tambah wilayah'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('areas.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <form wire:submit="save" class="space-y-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-xs sm:p-8">
        <div>
            <label for="area-name" class="block text-sm font-medium text-slate-700">Nama wilayah <span class="text-rose-600">*</span></label>
            <input id="area-name" type="text" wire:model="name" placeholder="Contoh: Rancadaka" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
            @error('name') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="area-code" class="block text-sm font-medium text-slate-700">Kode wilayah <span class="text-rose-600">*</span></label>
            <input id="area-code" type="text" wire:model="code" placeholder="Contoh: RCD" class="mt-2 block min-h-11 w-full rounded-xl border border-slate-300 px-3.5 py-2.5 font-mono text-sm uppercase focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100">
            <p class="mt-1 text-xs text-slate-500">Maksimal 32 karakter dan harus unik.</p>
            @error('code') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="area-description" class="block text-sm font-medium text-slate-700">Deskripsi</label>
            <textarea id="area-description" rows="3" wire:model="description" placeholder="Keterangan cakupan wilayah layanan..." class="mt-2 block w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></textarea>
            @error('description') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div>
            <span class="block text-sm font-medium text-slate-700">Status wilayah</span>
            <label class="mt-2 inline-flex min-h-10 items-center gap-2.5 text-sm text-slate-700">
                <input type="checkbox" wire:model="isActive" class="h-4 w-4 rounded border-slate-300 text-sky-700 focus:ring-sky-600">
                <span>Wilayah aktif melayani</span>
            </label>
            @error('is_active') <p class="mt-1.5 text-sm text-rose-700">{{ $message }}</p> @enderror
        </div>

        <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-100 pt-5 sm:flex-row">
            <a href="{{ route('areas.index') }}" class="inline-flex min-h-11 items-center justify-center rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
            <button type="submit" wire:loading.attr="disabled" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-sky-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-sky-800 disabled:opacity-60">
                {{ $editing ? 'Simpan perubahan' : 'Simpan wilayah' }}
            </button>
        </div>
    </form>
</section>

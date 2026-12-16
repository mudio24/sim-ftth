@props([
    'open' => false,
    'title' => 'Konfirmasi penghapusan',
    'message' => 'Apakah Anda yakin ingin menghapus data ini?',
    'confirmAction' => 'deleteConfirmed',
    'cancelAction' => 'cancelDelete',
    'confirmLabel' => 'Ya, hapus',
])

@if ($open)
    <div
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirm-modal-title"
    >
        <div class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
            <div class="h-1 w-full bg-gradient-to-r from-orange-500 via-amber-400 to-rose-500"></div>
            <div class="p-6">
                <h2 id="confirm-modal-title" class="text-lg font-bold text-slate-900 dark:text-white">{{ $title }}</h2>
                <p class="mt-2 text-sm leading-6 text-slate-600 dark:text-slate-300">{{ $message }}</p>
                <div class="mt-6 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        wire:click="{{ $cancelAction }}"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="{{ $confirmAction }}"
                        wire:loading.attr="disabled"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl bg-gradient-to-r from-orange-600 to-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-md hover:from-orange-500 hover:to-rose-500 disabled:opacity-60"
                    >
                        {{ $confirmLabel }}
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif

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
        class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-[1px]"
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirm-modal-title"
    >
        <div class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-6 shadow-xl">
            <h2 id="confirm-modal-title" class="text-lg font-bold text-slate-900">{{ $title }}</h2>
            <p class="mt-2 text-sm leading-6 text-slate-600">{{ $message }}</p>
            <div class="mt-6 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                <button
                    type="button"
                    wire:click="{{ $cancelAction }}"
                    class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50"
                >
                    Batal
                </button>
                <button
                    type="button"
                    wire:click="{{ $confirmAction }}"
                    wire:loading.attr="disabled"
                    class="inline-flex min-h-10 items-center justify-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800 disabled:opacity-60"
                >
                    {{ $confirmLabel }}
                </button>
            </div>
        </div>
    </div>
@endif

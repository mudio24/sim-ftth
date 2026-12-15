<div class="space-y-6">
    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    {{-- Summary Cards --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs">
            <p class="text-xs font-medium text-slate-500">Total Baris Diproses</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $batch->total_rows }}</p>
            <p class="mt-1 text-xs text-slate-500">{{ $batch->entity_type->label() }} · Sheet {{ $batch->selected_sheet ?? '—' }}</p>
        </div>

        <div class="rounded-2xl border border-emerald-200/80 bg-emerald-50/40 p-5 shadow-xs">
            <p class="text-xs font-medium text-emerald-700">Berhasil Diimport</p>
            <p class="mt-2 text-2xl font-bold text-emerald-800">{{ $batch->imported_rows }}</p>
            <p class="mt-1 text-xs text-emerald-700">Masuk ke database SIM FTTH</p>
        </div>

        <div class="rounded-2xl border border-amber-200/80 bg-amber-50/40 p-5 shadow-xs">
            <p class="text-xs font-medium text-amber-800">Duplikat / Dilewati</p>
            <p class="mt-2 text-2xl font-bold text-amber-900">{{ $batch->skipped_rows }}</p>
            <p class="mt-1 text-xs text-amber-800">Ditolak oleh aturan anti-duplikat</p>
        </div>

        <div class="rounded-2xl border border-rose-200/80 bg-rose-50/40 p-5 shadow-xs">
            <p class="text-xs font-medium text-rose-700">Gagal Validasi / Konflik</p>
            <p class="mt-2 text-2xl font-bold text-rose-800">{{ $batch->failed_rows }}</p>
            <p class="mt-1 text-xs text-rose-700">Tercatat pada laporan kesalahan</p>
        </div>
    </div>

    {{-- Batch Metadata --}}
    <div class="flex flex-col gap-4 rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs sm:flex-row sm:items-center sm:justify-between">
        <div class="space-y-1 text-sm">
            <p class="font-semibold text-slate-900">File: {{ $batch->original_filename }}</p>
            <p class="text-xs text-slate-500">
                Status: <strong>{{ $batch->status->label() }}</strong> ·
                Pelaksana: <strong>{{ $batch->user?->name ?? '—' }}</strong> ·
                Waktu: {{ $batch->finished_at?->format('d M Y H:i:s') ?? $batch->created_at?->format('d M Y H:i:s') }}
            </p>
        </div>

        <div class="flex flex-wrap gap-2">
            @if (($batch->skipped_rows + $batch->failed_rows) > 0)
                <a
                    href="{{ route('import-export.batches.errors', $batch) }}"
                    class="inline-flex min-h-10 items-center rounded-xl bg-rose-600 px-4 py-2 text-xs font-semibold text-white hover:bg-rose-700"
                >
                    Unduh Baris Gagal (.xlsx)
                </a>
            @endif
            <a
                href="{{ route('import-export.import') }}"
                class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50"
            >
                Import Lagi
            </a>
            <a
                href="{{ route('import-export.index') }}"
                class="inline-flex min-h-10 items-center rounded-xl border border-slate-200 bg-slate-50 px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100"
            >
                Kembali ke Riwayat
            </a>
        </div>
    </div>

    {{-- Error Details --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
        <div class="border-b border-slate-200/80 px-6 py-4">
            <h2 class="text-base font-semibold text-slate-900">Laporan Kesalahan Per Baris</h2>
        </div>

        @if ($errors->isEmpty())
            <div class="px-6 py-10 text-center text-sm text-emerald-700">
                Seluruh baris pada batch ini berhasil diimport tanpa kesalahan.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-5 py-3">Baris</th>
                            <th class="px-5 py-3">Jenis</th>
                            <th class="px-5 py-3">Kolom</th>
                            <th class="px-5 py-3">Pesan Error</th>
                            <th class="px-5 py-3">Cuplikan Data</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($errors as $error)
                            <tr>
                                <td class="px-5 py-3 font-mono text-xs text-slate-700">#{{ $error->row_number }}</td>
                                <td class="px-5 py-3">
                                    <span class="rounded-full px-2 py-0.5 text-xs font-semibold {{ $error->error_type === 'duplicate' ? 'bg-amber-50 text-amber-800' : 'bg-rose-50 text-rose-700' }}">
                                        {{ $error->error_type }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 font-mono text-xs text-slate-600">{{ $error->field_name ?? '—' }}</td>
                                <td class="px-5 py-3 text-slate-800">{{ $error->error_message }}</td>
                                <td class="px-5 py-3 text-xs text-slate-500">
                                    {{ collect($error->row_data ?? [])->filter(fn ($v) => $v !== '')->take(4)->map(fn ($v, $k) => "{$k}: {$v}")->implode(' | ') ?: '—' }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($errors->hasPages())
                <div class="border-t border-slate-200/80 px-5 py-4">
                    {{ $errors->links() }}
                </div>
            @endif
        @endif
    </div>
</div>

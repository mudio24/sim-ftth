<div class="space-y-6">
    @if ($errorMessage)
        <div class="rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    @if ($workbookWarnings !== [])
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold">Peringatan Struktur Workbook:</p>
            <ul class="mt-1 list-disc space-y-1 pl-5 text-xs">
                @foreach ($workbookWarnings as $warning)
                    <li>{{ $warning }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Step 1: Pilih Entitas & Upload --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900">1. Pilih Jenis Data &amp; Unggah File Excel</h2>
                <p class="text-xs text-slate-500">File disimpan sementara di penyimpanan privat dan tidak pernah mengeksekusi baris sebelum konfirmasi preview.</p>
            </div>
            @if ($storedPath)
                <button
                    type="button"
                    wire:click="resetWizard"
                    class="inline-flex min-h-9 items-center rounded-xl border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-600 hover:bg-slate-50"
                >
                    Ganti File
                </button>
            @endif
        </div>

        <form wire:submit="processUpload" class="mt-5 grid gap-4 md:grid-cols-3">
            <div>
                <label for="entityType" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Entitas Tujuan</label>
                <select
                    id="entityType"
                    wire:model.live="entityType"
                    class="mt-1.5 min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-sky-500 focus:outline-none"
                >
                    @foreach ($entityTypes as $type)
                        <option value="{{ $type->value }}">{{ $type->label() }}</option>
                    @endforeach
                </select>
                @error('entityType')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="excelUpload" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">File (.xlsx, .xls, .csv)</label>
                <input
                    id="excelUpload"
                    type="file"
                    wire:model="upload"
                    accept=".xlsx,.xls,.csv"
                    class="mt-1.5 block min-h-11 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-sky-50 file:px-3 file:py-1 file:text-xs file:font-semibold file:text-sky-700"
                />
                @error('upload')
                    <p class="mt-1 text-xs text-rose-600">{{ $message }}</p>
                @enderror
                <div wire:loading wire:target="upload" class="mt-1 text-xs text-sky-600">Mengunggah file...</div>
            </div>

            <div class="flex items-end gap-2">
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    wire:target="processUpload,upload"
                    class="inline-flex min-h-11 w-full items-center justify-center rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="processUpload">Baca File &amp; Worksheet</span>
                    <span wire:loading wire:target="processUpload">Membaca workbook...</span>
                </button>
            </div>
        </form>
    </div>

    {{-- Step 2: Sheet Selection & Column Mapping --}}
    @if ($storedPath)
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">2. Pilih Worksheet &amp; Pemetaan Kolom</h2>
                    <p class="text-xs text-slate-500">
                        File aktif: <strong>{{ $originalFilename }}</strong> · Kolom sensitif/kredensial disembunyikan otomatis.
                    </p>
                </div>

                <div class="w-full sm:w-64">
                    <label for="selectedSheet" class="block text-xs font-semibold uppercase tracking-wide text-slate-600">Worksheet</label>
                    <select
                        id="selectedSheet"
                        wire:model.live="selectedSheet"
                        class="mt-1 min-h-10 w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800"
                    >
                        @foreach ($availableSheets as $sheet)
                            <option value="{{ $sheet }}">{{ $sheet }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="mt-5 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($fields as $fieldKey => $meta)
                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5">
                        <div class="flex items-center justify-between gap-2">
                            <label for="map_{{ $fieldKey }}" class="text-xs font-semibold text-slate-800">
                                {{ $meta['label'] }}
                            </label>
                            <span class="rounded-md px-1.5 py-0.5 text-[10px] font-semibold {{ $meta['required'] ? 'bg-rose-50 text-rose-700' : 'bg-slate-200/70 text-slate-600' }}">
                                {{ $meta['required'] ? 'Wajib' : 'Opsional' }}
                            </span>
                        </div>
                        <select
                            id="map_{{ $fieldKey }}"
                            wire:model="columnMapping.{{ $fieldKey }}"
                            class="mt-2 min-h-10 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs text-slate-800"
                        >
                            <option value="">-- Tidak dipetakan --</option>
                            @foreach ($safeHeaders as $header)
                                <option value="{{ $header }}">{{ $header }}</option>
                            @endforeach
                        </select>
                        <p class="mt-1.5 text-[11px] text-slate-500">{{ $meta['description'] }}</p>
                    </div>
                @endforeach
            </div>

            <div class="mt-5 flex flex-wrap items-center justify-end gap-3">
                <a
                    href="{{ route('import-export.template', $currentEntity->value) }}"
                    class="inline-flex min-h-11 items-center rounded-xl border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50"
                >
                    Download Template {{ $currentEntity->label() }}
                </a>
                <button
                    type="button"
                    wire:click="generatePreview"
                    wire:loading.attr="disabled"
                    class="inline-flex min-h-11 items-center rounded-xl bg-sky-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-sky-700 disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="generatePreview">Preview &amp; Validasi Data</span>
                    <span wire:loading wire:target="generatePreview">Memvalidasi baris...</span>
                </button>
            </div>
        </div>
    @endif

    {{-- Step 3: Preview & Confirm Execution --}}
    @if ($isAnalyzed && $previewReport)
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">3. Hasil Preview &amp; Validasi</h2>
                    <p class="text-xs text-slate-500">Menampilkan maksimal 25 baris pertama dari worksheet <strong>{{ $previewReport['sheet_name'] }}</strong>. Baris duplikat dan tidak valid akan dilewati dan dicatat pada laporan error.</p>
                </div>

                <div class="flex flex-wrap items-center gap-2 text-xs font-semibold">
                    <span class="rounded-full bg-slate-100 px-3 py-1 text-slate-700">Total: {{ $previewReport['total_rows'] }}</span>
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-emerald-700">Valid: {{ $previewReport['valid_rows'] }}</span>
                    <span class="rounded-full bg-rose-50 px-3 py-1 text-rose-700">Error/Duplikat: {{ $previewReport['error_rows'] }}</span>
                </div>
            </div>

            @if ($previewReport['preview_rows'] === [])
                <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-4 py-8 text-center text-sm text-slate-500">
                    Tidak ada baris data pada worksheet yang dipilih.
                </div>
            @else
                <div class="mt-4 overflow-x-auto rounded-xl border border-slate-200">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-slate-50 text-[11px] font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-3.5 py-3">Baris</th>
                                <th class="px-3.5 py-3">Status</th>
                                <th class="px-3.5 py-3">Ringkasan Data Terpetakan</th>
                                <th class="px-3.5 py-3">Keterangan Validasi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($previewReport['preview_rows'] as $row)
                                <tr class="{{ $row['status'] === 'valid' ? 'bg-white' : 'bg-rose-50/40' }}">
                                    <td class="px-3.5 py-2.5 font-mono text-slate-600">#{{ $row['row_number'] }}</td>
                                    <td class="px-3.5 py-2.5">
                                        @if ($row['status'] === 'valid')
                                            <span class="inline-flex rounded-full bg-emerald-50 px-2 py-0.5 text-[11px] font-semibold text-emerald-700">Valid</span>
                                        @elseif ($row['error_type'] === 'duplicate')
                                            <span class="inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[11px] font-semibold text-amber-800">Duplikat</span>
                                        @else
                                            <span class="inline-flex rounded-full bg-rose-100 px-2 py-0.5 text-[11px] font-semibold text-rose-700">Error</span>
                                        @endif
                                    </td>
                                    <td class="px-3.5 py-2.5 text-slate-700">
                                        {{ collect($row['mapped'])->filter(fn ($v) => $v !== '')->take(4)->map(fn ($v, $k) => "{$k}: {$v}")->implode(' | ') ?: '—' }}
                                    </td>
                                    <td class="px-3.5 py-2.5 text-slate-600">
                                        {{ $row['message'] ?? 'Siap diimport' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            <div class="mt-5 flex flex-wrap items-center justify-end gap-3">
                <button
                    type="button"
                    wire:click="executeImport"
                    wire:loading.attr="disabled"
                    @disabled($previewReport['total_rows'] === 0)
                    class="inline-flex min-h-11 items-center rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 disabled:opacity-50"
                >
                    <span wire:loading.remove wire:target="executeImport">Konfirmasi &amp; Jalankan Import</span>
                    <span wire:loading wire:target="executeImport">Menyimpan data...</span>
                </button>
            </div>
        </div>
    @endif
</div>

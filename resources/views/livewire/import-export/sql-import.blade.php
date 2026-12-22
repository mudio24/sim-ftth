<section class="space-y-6">
    <x-page-header
        eyebrow="Khusus Admin · Backup &amp; Restore"
        title="Import Backup SQL (.sql)"
        description="Unggah file .sql untuk diperiksa keamanan dan daftar tabelnya terlebih dahulu sebelum dijalankan."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Import/Export', 'url' => route('import-export.index')],
            ['label' => 'Import SQL'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('import-export.index') }}" wire:navigate class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                &larr; Kembali ke Import/Export
            </a>
        </x-slot:actions>
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    @if ($result)
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-6 space-y-3">
            <h2 class="text-base font-bold text-emerald-900">Import SQL Berhasil Dijalankan</h2>
            <p class="text-sm text-emerald-800">
                Sebanyak <strong>{{ $result['executed'] }}</strong> statement berhasil dieksekusi
                ({{ $result['ignored'] }} statement sesi diabaikan) pada <strong>{{ count($result['tables']) }}</strong> tabel.
            </p>
            <div class="flex flex-wrap gap-1.5">
                @foreach ($result['tables'] as $tbl)
                    <span class="rounded-full bg-white px-2.5 py-0.5 font-mono text-xs font-semibold text-emerald-800 ring-1 ring-emerald-200">{{ $tbl }}</span>
                @endforeach
            </div>
            <div class="flex flex-wrap gap-2.5 pt-2">
                <button type="button" wire:click="resetUpload" class="inline-flex min-h-10 items-center rounded-xl border border-emerald-300 bg-white px-4 py-2 text-sm font-semibold text-emerald-800 hover:bg-emerald-100">
                    Import File Lain
                </button>
                <a href="{{ route('dashboard') }}" wire:navigate class="noc-box-blue inline-flex min-h-10 items-center rounded-xl px-4 py-2 text-sm font-bold">
                    Ke Dashboard
                </a>
            </div>
        </div>
    @endif

    {{-- Step 1: Upload Form --}}
    @if (! $analysis && ! $result)
        <form wire:submit="preview" class="noc-card space-y-5 p-6">
            <div>
                <h2 class="text-base font-semibold text-slate-900">1. Unggah File SQL</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Disarankan mengunduh backup SQL terlebih dahulu sebelum melakukan import. Sistem otomatis memblokir perintah berbahaya
                    (<code>GRANT</code>, <code>DROP DATABASE</code>, <code>USE</code>, <code>OUTFILE</code>, komentar <code>/*!...*/</code>, serta tabel sistem seperti <code>migrations</code>/<code>sessions</code>).
                </p>
            </div>

            <div>
                <label for="sql-upload-file" class="block text-sm font-medium text-slate-700">Pilih file .sql (maksimal 20 MB)</label>
                <input
                    id="sql-upload-file"
                    type="file"
                    wire:model="sqlFile"
                    accept=".sql,.txt,text/plain,application/sql"
                    class="mt-2 block w-full text-sm text-slate-600 file:mr-4 file:rounded-xl file:border-0 file:bg-sky-700 file:px-4 file:py-2.5 file:text-xs file:font-semibold file:text-white hover:file:bg-sky-800"
                >
                @error('sqlFile') <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p> @enderror
                <p wire:loading wire:target="sqlFile" class="mt-2 text-xs font-medium text-sky-700">Mengunggah file...</p>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                <a href="{{ route('import-export.sql.export', ['scope' => 'ftth_data', 'include_delete' => 1]) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Cadangkan Data FTTH Dulu (.sql)
                </a>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="noc-box-blue inline-flex min-h-10 items-center rounded-xl px-5 py-2 text-sm font-bold transition hover:brightness-110 disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="preview">Analisis &amp; Preview SQL</span>
                    <span wire:loading wire:target="preview">Menganalisis...</span>
                </button>
            </div>
        </form>
    @endif

    {{-- Step 2: Preview & Execute --}}
    @if ($analysis)
        <div class="space-y-5">
            <div class="noc-card space-y-4 p-6">
                <div class="flex flex-wrap items-start justify-between gap-3 border-b border-slate-200 pb-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">2. Hasil Analisis Keamanan &amp; Preview</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            File: <span class="font-mono font-semibold text-slate-800">{{ $originalFilename }}</span>
                            ({{ number_format(($fileSizeBytes ?? 0) / 1024, 1) }} KB)
                        </p>
                    </div>
                    <button type="button" wire:click="resetUpload" class="inline-flex min-h-9 items-center rounded-xl border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Ganti File
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-medium text-slate-500">Total statement</p>
                        <p class="mt-1 font-mono text-xl font-bold text-slate-900">{{ $analysis['total_statements'] }}</p>
                    </div>
                    <div class="rounded-xl border border-sky-200 bg-sky-50/70 p-4">
                        <p class="text-xs font-medium text-sky-800">Akan dijalankan</p>
                        <p class="mt-1 font-mono text-xl font-bold text-sky-900">{{ $analysis['executable_statements'] }}</p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-medium text-slate-500">Sesi diabaikan</p>
                        <p class="mt-1 font-mono text-xl font-bold text-slate-700">{{ $analysis['ignored_statements'] }}</p>
                    </div>
                </div>

                @if (! empty($analysis['errors']))
                    <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-xs text-rose-800 space-y-1.5">
                        <p class="font-bold">Import diblokir — ditemukan perintah tidak diizinkan:</p>
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach (array_slice($analysis['errors'], 0, 15) as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                        @if (count($analysis['errors']) > 15)
                            <p class="font-medium">...dan {{ count($analysis['errors']) - 15 }} error lainnya.</p>
                        @endif
                    </div>
                @endif

                @if (! empty($analysis['warnings']))
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 space-y-1.5">
                        <p class="font-bold">Perhatian sebelum menjalankan:</p>
                        <ul class="list-disc space-y-1 pl-5">
                            @foreach ($analysis['warnings'] as $warning)
                                <li>{{ $warning }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if (! empty($analysis['tables']))
                    <div class="overflow-x-auto rounded-xl border border-slate-200">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                            <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-4 py-2.5 font-semibold">Tabel</th>
                                    <th class="px-4 py-2.5 font-semibold">Operasi</th>
                                    <th class="px-4 py-2.5 text-right font-semibold">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($analysis['tables'] as $row)
                                    <tr>
                                        <td class="px-4 py-2.5 font-mono font-semibold text-slate-900">{{ $row['name'] }}</td>
                                        <td class="px-4 py-2.5">
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach ($row['counts'] as $verb => $count)
                                                    <span class="rounded-full bg-slate-100 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-700">{{ $verb }}: {{ $count }}</span>
                                                @endforeach
                                            </div>
                                        </td>
                                        <td class="px-4 py-2.5 text-right font-mono font-semibold text-slate-800">{{ $row['total'] }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                @if ($analysis['can_execute'])
                    <form wire:submit="execute" class="space-y-4 border-t border-slate-200 pt-4">
                        <label class="flex items-start gap-2.5 text-xs text-slate-700">
                            <input type="checkbox" wire:model="confirmed" class="mt-0.5 h-4 w-4 rounded border-slate-300 text-sky-600">
                            <span>Saya memahami bahwa import SQL akan mengubah data di database dan sudah memastikan backup saat ini aman.</span>
                        </label>
                        @error('confirmed') <p class="text-xs font-medium text-rose-700">{{ $message }}</p> @enderror

                        <div class="flex flex-wrap justify-end gap-2.5">
                            <button type="button" wire:click="resetUpload" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                Batal
                            </button>
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="inline-flex min-h-10 items-center rounded-xl bg-amber-600 px-5 py-2 text-sm font-bold text-white transition hover:bg-amber-700 disabled:opacity-60"
                            >
                                <span wire:loading.remove wire:target="execute">Jalankan Import SQL</span>
                                <span wire:loading wire:target="execute">Menjalankan...</span>
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif
</section>

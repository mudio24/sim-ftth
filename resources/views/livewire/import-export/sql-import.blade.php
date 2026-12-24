<section class="space-y-6">
    <x-page-header
        eyebrow="Import · Pulihkan data dari file SQL (khusus Admin)"
        title="Import File SQL (.sql)"
        description="Memasukkan isi file cadangan ke database. File diperiksa dulu dan Anda bisa melihat preview sebelum ada data yang berubah."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Import/Export', 'url' => route('import-export.index', ['metode' => 'sql'])],
            ['label' => 'Import SQL'],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('import-export.index', ['metode' => 'sql']) }}" wire:navigate class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                &larr; Kembali ke Export/Import SQL
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Penunjuk langkah --}}
    @php
        $currentStep = $result ? 3 : ($analysis ? 2 : 1);
        $steps = [
            1 => 'Pilih file .sql',
            2 => 'Periksa & preview',
            3 => 'Konfirmasi & jalankan',
        ];
    @endphp
    <ol class="grid gap-2 sm:grid-cols-3" aria-label="Langkah import SQL">
        @foreach ($steps as $number => $label)
            <li
                @class([
                    'flex items-center gap-2.5 rounded-xl border px-4 py-2.5 text-xs font-semibold',
                    'border-amber-300 bg-amber-50 text-amber-900' => $number === $currentStep,
                    'border-emerald-200 bg-emerald-50 text-emerald-800' => $number < $currentStep,
                    'border-slate-200 bg-white text-slate-500' => $number > $currentStep,
                ])
            >
                <span
                    @class([
                        'inline-flex h-6 w-6 shrink-0 items-center justify-center rounded-full text-[11px] font-bold',
                        'bg-amber-500 text-white' => $number === $currentStep,
                        'bg-emerald-500 text-white' => $number < $currentStep,
                        'bg-slate-200 text-slate-600' => $number > $currentStep,
                    ])
                >{{ $number < $currentStep ? '✓' : $number }}</span>
                <span>{{ $label }}</span>
            </li>
        @endforeach
    </ol>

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
            @if (! empty($result['backup_file']))
                <div class="rounded-xl border border-emerald-300 bg-white/80 px-4 py-3 text-xs text-emerald-900">
                    <p>
                        Backup otomatis sebelum import tersimpan sebagai
                        <span class="font-mono font-semibold">{{ $result['backup_file'] }}</span>.
                    </p>
                    <a
                        href="{{ route('import-export.sql.backups.download', $result['backup_file']) }}"
                        class="mt-1.5 inline-flex items-center font-bold text-sky-700 hover:underline"
                    >
                        Unduh backup sebelum import (.sql) &darr;
                    </a>
                </div>
            @endif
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
        <form wire:submit="preview" class="noc-card overflow-hidden">
            <div class="noc-stripe-amber h-1 w-full"></div>
            <div class="space-y-5 p-6">
            <div>
                <span class="inline-flex items-center rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-amber-800">Import · Langkah 1</span>
                <h2 class="mt-2 text-base font-semibold text-slate-900">Pilih File Backup SQL</h2>
                <p class="mt-1 text-xs text-slate-500">
                    Sistem memeriksa isi file terlebih dahulu sebelum data berubah, dan otomatis membuat cadangan data saat ini tepat sebelum proses dijalankan. Perintah berbahaya atau yang menyentuh sistem inti aplikasi akan ditolak otomatis.
                </p>
            </div>

            <div>
                <label for="sql-upload-file" class="block text-sm font-medium text-slate-700">Pilih file .sql (maksimal 20 MB)</label>
                <input
                    id="sql-upload-file"
                    type="file"
                    wire:model="sqlFile"
                    accept=".sql,.txt,text/plain,application/sql"
                    class="mt-2 block w-full text-sm text-slate-600 file:mr-4 file:rounded-xl file:border-0 file:bg-amber-500 file:px-4 file:py-2.5 file:text-xs file:font-bold file:text-slate-950 hover:file:bg-amber-400"
                >
                @error('sqlFile') <p class="mt-1.5 text-xs font-medium text-rose-700">{{ $message }}</p> @enderror
                <p wire:loading wire:target="sqlFile" class="mt-2 text-xs font-medium text-sky-700">Mengunggah file...</p>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-200 pt-4">
                <a href="{{ route('import-export.sql.export', ['scope' => 'ftth_data']) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                    Belum punya backup? Export Data FTTH dulu (.sql)
                </a>
                <button
                    type="submit"
                    wire:loading.attr="disabled"
                    class="inline-flex min-h-10 items-center rounded-xl bg-amber-500 px-5 py-2 text-sm font-bold text-slate-950 transition hover:bg-amber-400 disabled:opacity-60"
                >
                    <span wire:loading.remove wire:target="preview">Periksa &amp; Preview File</span>
                    <span wire:loading wire:target="preview">Memeriksa...</span>
                </button>
            </div>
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
                            <span>
                                @if ($analysis['has_destructive'])
                                    <strong class="text-rose-700">Saya sadar file ini akan MENGHAPUS / MENIMPA data lama</strong> pada tabel yang tercantum di atas. (Sistem juga akan otomatis menyimpan backup penuh database tepat sebelum import dijalankan.)
                                @else
                                    Saya memahami bahwa import SQL akan menambahkan/mengubah data di database. (Sistem otomatis menyimpan backup penuh database tepat sebelum import dijalankan.)
                                @endif
                            </span>
                        </label>
                        @error('confirmed') <p class="text-xs font-medium text-rose-700">{{ $message }}</p> @enderror

                        <div class="flex flex-wrap justify-end gap-2.5">
                            <button type="button" wire:click="resetUpload" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                                Batal
                            </button>
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                class="inline-flex min-h-10 items-center rounded-xl {{ $analysis['has_destructive'] ? 'bg-rose-700 hover:bg-rose-800' : 'bg-amber-600 hover:bg-amber-700' }} px-5 py-2 text-sm font-bold text-white transition disabled:opacity-60"
                            >
                                <span wire:loading.remove wire:target="execute">{{ $analysis['has_destructive'] ? 'Backup Otomatis & Timpa Data' : 'Backup Otomatis & Jalankan Import' }}</span>
                                <span wire:loading wire:target="execute">Membackup &amp; menjalankan...</span>
                            </button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    @endif

    {{-- Auto Safety Backups Created Before Every SQL Import --}}
    <div class="noc-card overflow-hidden">
        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="text-base font-semibold text-slate-900">Backup Otomatis Sebelum Import SQL</h2>
            <p class="mt-0.5 text-xs text-slate-500">
                Setiap kali import SQL dijalankan, sistem otomatis menyimpan salinan penuh database saat itu di server (maks. {{ \App\Services\SqlBackupService::MAX_SAFETY_BACKUPS }} file terbaru) agar Anda bisa memulihkan data bila salah file.
            </p>
        </div>

        @if (empty($safetyBackups))
            <div class="px-6 py-8 text-center text-xs text-slate-500">
                Belum ada backup otomatis. Backup akan dibuat otomatis saat Anda menjalankan import SQL pertama.
            </div>
        @else
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                    <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                        <tr>
                            <th class="px-6 py-3 font-semibold">Nama File Backup</th>
                            <th class="px-6 py-3 font-semibold">Waktu Dibuat</th>
                            <th class="px-6 py-3 font-semibold">Ukuran</th>
                            <th class="px-6 py-3 text-right font-semibold">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($safetyBackups as $backup)
                            <tr>
                                <td class="whitespace-nowrap px-6 py-3 font-mono font-medium text-slate-900">{{ $backup['filename'] }}</td>
                                <td class="whitespace-nowrap px-6 py-3 text-slate-600">{{ date('d M Y H:i:s', $backup['created_at']) }}</td>
                                <td class="whitespace-nowrap px-6 py-3 font-mono text-slate-600">{{ number_format($backup['size_bytes'] / 1024, 1) }} KB</td>
                                <td class="whitespace-nowrap px-6 py-3 text-right">
                                    <a
                                        href="{{ route('import-export.sql.backups.download', $backup['filename']) }}"
                                        class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 font-semibold text-sky-700 hover:border-sky-300 hover:bg-sky-50"
                                    >
                                        Unduh .sql
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>

<div class="space-y-6">
    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    {{-- Pemilih Metode: Excel dan SQL dipisah dalam dua tab --}}
    @php
        $canUseExcel = $canImportData || $canExportData;
    @endphp
    <div class="grid gap-3 md:grid-cols-2" role="tablist" aria-label="Pilih metode import dan export">
        @if ($canUseExcel)
            <button
                type="button"
                role="tab"
                aria-selected="{{ $method === 'excel' ? 'true' : 'false' }}"
                wire:click="setMethod('excel')"
                @class([
                    'noc-card flex items-start gap-3 overflow-hidden p-4 text-left transition',
                    'ring-2 ring-sky-400/70' => $method === 'excel',
                    'opacity-80 hover:opacity-100' => $method !== 'excel',
                ])
            >
                <span class="mt-0.5 rounded-lg bg-sky-50 px-2 py-1 font-mono text-xs font-bold text-sky-700">.xlsx</span>
                <span>
                    <span class="block text-sm font-bold text-slate-900">Metode Excel (.xlsx / .csv)</span>
                    <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">Untuk menambah atau menggabung data baru tanpa menghapus data lama. Ada preview dan cek data dobel.</span>
                </span>
            </button>
        @endif

        @if ($canManageSql)
            <button
                type="button"
                role="tab"
                aria-selected="{{ $method === 'sql' ? 'true' : 'false' }}"
                wire:click="setMethod('sql')"
                @class([
                    'noc-card flex items-start gap-3 overflow-hidden p-4 text-left transition',
                    'ring-2 ring-amber-400/70' => $method === 'sql',
                    'opacity-80 hover:opacity-100' => $method !== 'sql',
                ])
            >
                <span class="mt-0.5 rounded-lg bg-amber-50 px-2 py-1 font-mono text-xs font-bold text-amber-700">.sql</span>
                <span>
                    <span class="block text-sm font-bold text-slate-900">Metode SQL (.sql) · Khusus Admin</span>
                    <span class="mt-0.5 block text-xs leading-relaxed text-slate-500">Untuk backup rutin, pindah ke server baru yang kosong, atau pemulihan penuh.</span>
                </span>
            </button>
        @endif
    </div>

    @if ($canUseExcel && $method === 'excel')

    {{-- ===================================================================== --}}
    {{-- KELOMPOK 1: METODE EXCEL (.xlsx / .csv)                               --}}
    {{-- ===================================================================== --}}
    <section class="noc-card overflow-hidden">
        <div class="noc-stripe-blue h-1 w-full"></div>

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200/80 px-6 py-4">
            <div>
                <span class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-bold text-sky-700">
                    Metode 1 · Excel (.xlsx / .csv)
                </span>
                <h2 class="mt-2 text-lg font-bold text-slate-900">Import, Template, Export &amp; Riwayat Excel</h2>
                <p class="mt-0.5 text-sm text-slate-500">Aman untuk menambah data baru tanpa menghapus data yang sudah ada.</p>
            </div>
        </div>

        <div class="space-y-6 p-6">
            {{-- 1A. Import Wizard & 1B. Download Template --}}
            @if ($canImportData)
            <div class="grid gap-5 lg:grid-cols-3">
                <div class="flex flex-col justify-between rounded-2xl border border-slate-200 bg-slate-50/70 p-5 lg:col-span-1">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-sky-700">1A · Import Data Baru</p>
                        <h3 class="mt-1.5 text-base font-semibold text-slate-900">Import Data Excel</h3>
                        <p class="mt-1 text-xs leading-relaxed text-slate-500">
                            Unggah file <code>.xlsx</code>, <code>.xls</code>, atau <code>.csv</code> dengan preview validasi baris, pemetaan kolom, dan deteksi duplikat otomatis.
                        </p>
                        <div class="mt-4 rounded-xl border border-slate-200 bg-white p-3 text-xs text-slate-600">
                            <p class="font-semibold text-slate-700">Urutan import yang disarankan:</p>
                            <p class="mt-1">Wilayah → OLT → PON → ODP → Pelanggan</p>
                        </div>
                    </div>

                    <div class="mt-4">
                        <a
                            href="{{ route('import-export.import') }}"
                            class="noc-box-blue inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition hover:brightness-110"
                        >
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2M7 10l5-5m0 0l5 5m-5-5v12" />
                            </svg>
                            <span>Buka Wizard Import Excel</span>
                        </a>
                    </div>
                </div>

                <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5 lg:col-span-2">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">1B · Template Resmi</p>
                    <h3 class="mt-1.5 text-base font-semibold text-slate-900">Download Template Excel (.xlsx)</h3>
                    <p class="mt-1 text-xs text-slate-500">
                        Setiap file template berisi sheet <strong>Template</strong> (contoh baris) dan sheet <strong>Panduan</strong> (aturan kolom &amp; format koordinat).
                    </p>

                    <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($entityTypes as $type)
                            <a
                                href="{{ route('import-export.template', $type->value) }}"
                                class="flex min-h-11 items-center justify-between gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-medium text-slate-700 transition hover:border-sky-300 hover:bg-sky-50/70 hover:text-sky-800"
                            >
                                <span>Template {{ $type->label() }}</span>
                                <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2M7 10l5-5m0 0l5 5m-5 5V4" />
                                </svg>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif

            {{-- 1C. Export Data Excel --}}
            @if ($canExportData)
            <div class="{{ $canImportData ? 'border-t border-slate-200/80 pt-6' : '' }}">
                <p class="text-xs font-bold uppercase tracking-wider text-emerald-700">1C · Export Data</p>
                <h3 class="mt-1 text-base font-semibold text-slate-900">Export Data SIM FTTH (.xlsx)</h3>
                <p class="mt-0.5 text-xs text-slate-500">Unduh data infrastruktur jaringan, status port ODP, dan pelanggan ke format spreadsheet Excel.</p>

                <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($exportItems as $item)
                        <a
                            href="{{ route('import-export.export', $item['key']) }}"
                            class="group flex items-start justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4 transition hover:border-emerald-300 hover:bg-emerald-50/40"
                        >
                            <div>
                                <p class="text-sm font-semibold text-slate-900 group-hover:text-emerald-800">{{ $item['label'] }}</p>
                                <p class="mt-1 text-xs text-slate-500">{{ $item['desc'] }}</p>
                            </div>
                            <span class="shrink-0 rounded-lg bg-emerald-50 p-2 text-emerald-700 group-hover:bg-emerald-100">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l4-4m-4 4l-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                                </svg>
                            </span>
                        </a>
                    @endforeach
                </div>
            </div>
            @endif
        </div>

        {{-- 1D. Riwayat Import Excel --}}
        <div class="border-t border-slate-200/80">
            <div class="flex flex-col gap-3 border-b border-slate-200/80 px-6 py-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500">1D · Riwayat Excel</p>
                    <h3 class="mt-0.5 text-base font-semibold text-slate-900">Riwayat Import Data</h3>
                    <p class="text-xs text-slate-500">Daftar batch import beserta statistik baris berhasil, duplikat, dan laporan error.</p>
                </div>

                <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                    <select
                        wire:model.live="entityFilter"
                        class="min-h-10 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-sky-500 focus:outline-none"
                        aria-label="Filter entitas import"
                    >
                        <option value="all">Semua Entitas</option>
                        @foreach ($entityTypes as $type)
                            <option value="{{ $type->value }}">{{ $type->label() }}</option>
                        @endforeach
                    </select>

                    <select
                        wire:model.live="statusFilter"
                        class="min-h-10 rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm text-slate-700 focus:border-sky-500 focus:outline-none"
                        aria-label="Filter status import"
                    >
                        <option value="all">Semua Status</option>
                        @foreach ($batchStatuses as $st)
                            <option value="{{ $st->value }}">{{ $st->label() }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            @if ($batches->isEmpty())
                <div class="px-6 py-10 text-center">
                    <p class="text-sm font-medium text-slate-700">Belum ada riwayat import data Excel.</p>
                    <p class="mt-1 text-xs text-slate-500">Gunakan Wizard Import Excel di atas untuk mengunggah data wilayah, OLT, PON, ODP, atau pelanggan.</p>
                </div>
            @else
                <div class="hidden overflow-x-auto md:block">
                    <table class="w-full text-left text-sm">
                        <thead class="border-b border-slate-200/80 bg-slate-50/70 text-xs font-semibold uppercase tracking-wide text-slate-500">
                            <tr>
                                <th class="px-5 py-3.5">Batch</th>
                                <th class="px-5 py-3.5">Entitas</th>
                                <th class="px-5 py-3.5">File &amp; Sheet</th>
                                <th class="px-5 py-3.5">Ringkasan Baris</th>
                                <th class="px-5 py-3.5">Status</th>
                                <th class="px-5 py-3.5">Pelaksana</th>
                                <th class="px-5 py-3.5 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($batches as $batch)
                                @php
                                    $badgeClass = match ($batch->status) {
                                        \App\Enums\ImportBatchStatus::Completed => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                                        \App\Enums\ImportBatchStatus::CompletedWithErrors => 'bg-amber-50 text-amber-800 ring-amber-200',
                                        \App\Enums\ImportBatchStatus::Failed => 'bg-rose-50 text-rose-700 ring-rose-200',
                                        default => 'bg-slate-100 text-slate-700 ring-slate-200',
                                    };
                                    $hasErrors = ($batch->skipped_rows + $batch->failed_rows) > 0;
                                @endphp
                                <tr class="hover:bg-slate-50/60">
                                    <td class="px-5 py-3.5 font-medium text-slate-900">#{{ $batch->id }}</td>
                                    <td class="px-5 py-3.5">{{ $batch->entity_type->label() }}</td>
                                    <td class="px-5 py-3.5">
                                        <p class="font-medium text-slate-900">{{ $batch->original_filename }}</p>
                                        <p class="text-xs text-slate-500">Sheet: {{ $batch->selected_sheet ?? '—' }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-slate-600">
                                        <span class="font-semibold text-emerald-700">{{ $batch->imported_rows }} masuk</span>
                                        · {{ $batch->skipped_rows }} duplikat
                                        · <span class="{{ $batch->failed_rows > 0 ? 'font-semibold text-rose-700' : '' }}">{{ $batch->failed_rows }} gagal</span>
                                        <div class="text-slate-400">Total {{ $batch->total_rows }} baris</div>
                                    </td>
                                    <td class="px-5 py-3.5">
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold ring-1 ring-inset {{ $badgeClass }}">
                                            {{ $batch->status->label() }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 text-xs text-slate-600">
                                        <p class="font-medium text-slate-800">{{ $batch->user?->name ?? '—' }}</p>
                                        <p>{{ $batch->created_at?->format('d M Y H:i') }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 text-right">
                                        <div class="inline-flex items-center gap-2">
                                            @if ($canImportData && $hasErrors)
                                                <a
                                                    href="{{ route('import-export.batches.errors', $batch) }}"
                                                    class="rounded-lg border border-rose-200 bg-rose-50 px-2.5 py-1.5 text-xs font-medium text-rose-700 hover:bg-rose-100"
                                                >
                                                    Unduh Error
                                                </a>
                                            @endif
                                            <a
                                                href="{{ route('import-export.batches.show', $batch) }}"
                                                class="rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50"
                                            >
                                                Detail
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="divide-y divide-slate-100 md:hidden">
                    @foreach ($batches as $batch)
                        <div class="space-y-2 p-4">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-sm font-semibold text-slate-900">#{{ $batch->id }} · {{ $batch->entity_type->label() }}</span>
                                <span class="text-xs font-medium text-slate-500">{{ $batch->status->label() }}</span>
                            </div>
                            <p class="text-xs text-slate-600">{{ $batch->original_filename }} ({{ $batch->selected_sheet ?? '—' }})</p>
                            <p class="text-xs text-slate-500">
                                {{ $batch->imported_rows }} masuk · {{ $batch->skipped_rows }} duplikat · {{ $batch->failed_rows }} gagal
                            </p>
                            <div class="flex flex-wrap gap-2 pt-1">
                                <a href="{{ route('import-export.batches.show', $batch) }}" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-medium text-slate-700">
                                    Detail
                                </a>
                                @if ($canImportData && ($batch->skipped_rows + $batch->failed_rows) > 0)
                                    <a href="{{ route('import-export.batches.errors', $batch) }}" class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-medium text-rose-700">
                                        Unduh Error (.xlsx)
                                    </a>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($batches->hasPages())
                    <div class="border-t border-slate-200/80 px-5 py-4">
                        {{ $batches->links() }}
                    </div>
                @endif
            @endif
        </div>
    </section>

    @elseif ($canManageSql && $method === 'sql')
        {{-- Metode SQL (.sql) — khusus Admin: dua panel terpisah, EXPORT dan IMPORT --}}
        <section
            x-data="{
                mode: 'safe',
                ftthBaseUrl: @js(route('import-export.sql.export', ['scope' => 'ftth_data'])),
                fullBaseUrl: @js(route('import-export.sql.export', ['scope' => 'full'])),
                get querySuffix() {
                    if (this.mode === 'replace') return '&include_delete=1&include_schema=0';
                    if (this.mode === 'migrate') return '&include_delete=0&include_schema=1';
                    return '&include_delete=0&include_schema=0';
                },
                get ftthUrl() {
                    return this.ftthBaseUrl + this.querySuffix;
                },
                get fullUrl() {
                    return this.fullBaseUrl + this.querySuffix;
                }
            }"
            class="space-y-6"
        >
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <span class="noc-box-amber inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold">Metode SQL (.sql)</span>
                    <span class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-[11px] font-bold text-rose-800">Khusus Admin</span>
                </div>
                <h2 class="mt-2 text-lg font-bold text-slate-900">Export &amp; Import SQL (.sql)</h2>
                <p class="mt-0.5 text-sm text-slate-500">Export untuk menyimpan cadangan ke file. Import untuk memulihkan data dari file cadangan. Keduanya dipisah di bawah ini.</p>
            </div>

            <div class="grid gap-6 lg:grid-cols-3">
                {{-- ============ PANEL EXPORT ============ --}}
                <div class="noc-card overflow-hidden lg:col-span-2">
                    <div class="noc-stripe-blue h-1 w-full"></div>
                    <div class="border-b border-slate-200/80 px-6 py-4">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-sky-700">
                            Export &middot; Unduh dari aplikasi
                        </span>
                        <h3 class="mt-2 text-base font-bold text-slate-900">Export: Simpan Data ke File .sql</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Menghasilkan file cadangan yang diunduh ke komputer Anda. Tidak mengubah data di aplikasi.</p>
                    </div>

                    <div class="space-y-6 p-6">
                        {{-- Langkah 1 --}}
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="flex items-center gap-2 text-sm font-bold text-slate-900">
                                    <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-sky-600 text-xs text-white">1</span>
                                    Pilih isi file backup
                                </p>
                                <span
                                    x-show="mode === 'safe'"
                                    class="inline-flex items-center rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 text-[11px] font-bold text-emerald-800"
                                >
                                    Mode Aman: Tidak menghapus data lama
                                </span>
                                <span
                                    x-show="mode === 'migrate'"
                                    x-cloak
                                    class="inline-flex items-center rounded-full border border-sky-200 bg-sky-50 px-2.5 py-0.5 text-[11px] font-bold text-sky-700"
                                >
                                    Mode Pindah Server: Isi + struktur tabel
                                </span>
                                <span
                                    x-show="mode === 'replace'"
                                    x-cloak
                                    class="inline-flex items-center rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 text-[11px] font-bold text-rose-800"
                                >
                                    Hati-hati: Data lama akan dihapus &amp; diganti!
                                </span>
                            </div>

                            <div class="grid gap-3 md:grid-cols-3" role="radiogroup" aria-label="Pilih mode export SQL">
                                <label
                                    class="flex cursor-pointer items-start gap-2.5 rounded-xl border p-3.5 text-xs transition"
                                    :class="mode === 'safe' ? 'border-emerald-300 bg-emerald-50/60' : 'border-slate-200 bg-white hover:border-slate-300'"
                                >
                                    <input type="radio" name="sql_export_mode" value="safe" x-model="mode" class="mt-0.5 h-4 w-4 border-slate-300 text-emerald-600">
                                    <span>
                                        <span class="block font-bold text-slate-900">1. Tambah Data Saja</span>
                                        <span class="mt-0.5 inline-block text-[10px] font-bold uppercase tracking-wide text-emerald-700">Default · Paling Aman</span>
                                        <span class="mt-1 block text-[11px] leading-relaxed text-slate-500">
                                            Tidak menghapus data lama. Cocok untuk arsip backup rutin (otomatis batal jika ada data dobel saat di-import).
                                        </span>
                                    </span>
                                </label>

                                <label
                                    class="flex cursor-pointer items-start gap-2.5 rounded-xl border p-3.5 text-xs transition"
                                    :class="mode === 'migrate' ? 'border-sky-300 bg-sky-50/60' : 'border-slate-200 bg-white hover:border-slate-300'"
                                >
                                    <input type="radio" name="sql_export_mode" value="migrate" x-model="mode" class="mt-0.5 h-4 w-4 border-slate-300 text-sky-600">
                                    <span>
                                        <span class="block font-bold text-slate-900">2. Pindah ke Server Baru</span>
                                        <span class="mt-0.5 inline-block text-[10px] font-bold uppercase tracking-wide text-sky-700">Database Kosong</span>
                                        <span class="mt-1 block text-[11px] leading-relaxed text-slate-500">
                                            Menyertakan susunan tabel sekaligus isinya. Pakai hanya saat pindah ke database baru yang masih kosong.
                                        </span>
                                    </span>
                                </label>

                                <label
                                    class="flex cursor-pointer items-start gap-2.5 rounded-xl border p-3.5 text-xs transition"
                                    :class="mode === 'replace' ? 'border-rose-300 bg-rose-50/60' : 'border-slate-200 bg-white hover:border-slate-300'"
                                >
                                    <input type="radio" name="sql_export_mode" value="replace" x-model="mode" class="mt-0.5 h-4 w-4 border-slate-300 text-rose-600">
                                    <span>
                                        <span class="block font-bold text-slate-900">3. Ganti Total Data Lama</span>
                                        <span class="mt-0.5 inline-block text-[10px] font-bold uppercase tracking-wide text-rose-700">Hati-hati · Timpa</span>
                                        <span class="mt-1 block text-[11px] leading-relaxed text-slate-500">
                                            Menghapus semua data lama lalu menggantinya dengan isi file ini. Pakai hanya saat ingin reset ke kondisi backup.
                                        </span>
                                    </span>
                                </label>
                            </div>
                        </div>

                        {{-- Langkah 2 --}}
                        <div class="space-y-3 border-t border-slate-200/80 pt-5">
                            <p class="flex items-center gap-2 text-sm font-bold text-slate-900">
                                <span class="inline-flex h-6 w-6 items-center justify-center rounded-full bg-sky-600 text-xs text-white">2</span>
                                Klik tombol unduh sesuai data yang dibutuhkan
                            </p>

                            <div class="grid gap-3 sm:grid-cols-2">
                                <div class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">Backup Data FTTH</p>
                                        <p class="mt-1 text-xs text-slate-500">Data jaringan &amp; pelanggan saja (wilayah, desa, POP, OLT, PON, ODC, ODP, port, pelanggan, riwayat). Akun &amp; password login tidak ikut.</p>
                                    </div>
                                    <a
                                        :href="ftthUrl"
                                        class="noc-box-blue inline-flex min-h-10 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-bold transition hover:brightness-110"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l4-4m-4 4l-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                                        </svg>
                                        <span>Export Data FTTH (.sql)</span>
                                    </a>
                                </div>

                                <div class="flex flex-col justify-between gap-3 rounded-xl border border-slate-200 bg-white p-4">
                                    <div>
                                        <p class="text-sm font-semibold text-slate-900">Backup Semua Data (Full)</p>
                                        <p class="mt-1 text-xs text-slate-500">Semua data sekaligus: jaringan, pelanggan, akun user, hak akses, riwayat aktivitas, dan riwayat import.</p>
                                    </div>
                                    <a
                                        :href="fullUrl"
                                        class="inline-flex min-h-10 items-center justify-center gap-2 rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-sm font-bold text-amber-800 transition hover:bg-amber-100"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l4-4m-4 4l-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                                        </svg>
                                        <span>Export Semua Data (.sql)</span>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- ============ PANEL IMPORT ============ --}}
                <div class="noc-card flex flex-col overflow-hidden lg:col-span-1">
                    <div class="noc-stripe-amber h-1 w-full"></div>
                    <div class="border-b border-slate-200/80 px-6 py-4">
                        <span class="inline-flex items-center gap-1.5 rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 text-[11px] font-bold uppercase tracking-wide text-amber-800">
                            Import &middot; Pulihkan dari file
                        </span>
                        <h3 class="mt-2 text-base font-bold text-slate-900">Import: Pulihkan Data dari File .sql</h3>
                        <p class="mt-0.5 text-xs text-slate-500">Memasukkan isi file cadangan ke database aplikasi. Data di aplikasi bisa berubah.</p>
                    </div>

                    <div class="flex flex-1 flex-col justify-between gap-5 p-6">
                        <ol class="space-y-3 text-xs text-slate-600">
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-500 text-[11px] font-bold text-white">1</span>
                                <span>Pilih file <code>.sql</code> dari komputer Anda.</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-500 text-[11px] font-bold text-white">2</span>
                                <span>Sistem memeriksa isi file dan menampilkan preview (belum ada data yang berubah).</span>
                            </li>
                            <li class="flex items-start gap-2.5">
                                <span class="mt-0.5 inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-500 text-[11px] font-bold text-white">3</span>
                                <span>Centang konfirmasi lalu jalankan. Backup otomatis dibuat sebelum data diubah.</span>
                            </li>
                        </ol>

                        <div class="space-y-3">
                            <a
                                href="{{ route('import-export.sql.import') }}"
                                wire:navigate
                                class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-amber-500 px-4 py-2.5 text-sm font-bold text-slate-950 transition hover:bg-amber-400"
                            >
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2M7 10l5-5m0 0l5 5m-5-5v12" />
                                </svg>
                                <span>Import File SQL</span>
                            </a>
                            <p class="rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 text-[11px] leading-relaxed text-amber-900">
                                <strong>Catatan:</strong> file <code>.sql</code> tidak bisa menggabung data baru antara lokal dan VPS. Untuk menambah data baru tanpa menghapus data lama, pakai tab <strong>Metode Excel</strong>.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            {{-- ============ BACKUP OTOMATIS SEBELUM IMPORT ============ --}}
            <div class="noc-card overflow-hidden">
                <div class="border-b border-slate-200/80 px-6 py-4">
                    <h3 class="text-base font-bold text-slate-900">Backup Otomatis Sebelum Import</h3>
                    <p class="mt-0.5 text-xs text-slate-500">Setiap import SQL otomatis menyimpan salinan database sebelum diubah (maks. {{ \App\Services\SqlBackupService::MAX_SAFETY_BACKUPS }} file terbaru). Unduh jika perlu memulihkan.</p>
                </div>

                @if (empty($safetyBackups))
                    <p class="px-6 py-8 text-center text-xs text-slate-500">Belum ada backup otomatis. File akan muncul setelah import SQL pertama dijalankan.</p>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                            <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                                <tr>
                                    <th class="px-6 py-2.5 font-semibold">Nama File</th>
                                    <th class="px-6 py-2.5 font-semibold">Waktu</th>
                                    <th class="px-6 py-2.5 font-semibold">Ukuran</th>
                                    <th class="px-6 py-2.5 text-right font-semibold">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($safetyBackups as $backup)
                                    <tr>
                                        <td class="whitespace-nowrap px-6 py-2.5 font-mono font-medium text-slate-900">{{ $backup['filename'] }}</td>
                                        <td class="whitespace-nowrap px-6 py-2.5 text-slate-600">{{ date('d M Y H:i:s', $backup['created_at']) }}</td>
                                        <td class="whitespace-nowrap px-6 py-2.5 font-mono text-slate-600">{{ number_format($backup['size_bytes'] / 1024, 1) }} KB</td>
                                        <td class="whitespace-nowrap px-6 py-2.5 text-right">
                                            <a href="{{ route('import-export.sql.backups.download', $backup['filename']) }}" class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-3 py-1 font-semibold text-sky-700 hover:border-sky-300 hover:bg-sky-50">Unduh .sql</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </section>
    @endif
</div>

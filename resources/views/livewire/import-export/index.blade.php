<div class="space-y-6">
    @if (session('status'))
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            {{ session('status') }}
        </div>
    @endif

    {{-- Top Actions: Import Wizard & Template Downloads --}}
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-1">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <span class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-1 text-xs font-semibold text-sky-700">
                        Import Bertahap
                    </span>
                    <h2 class="mt-3 text-lg font-semibold text-slate-900">Import Data Excel</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Unggah file <code>.xlsx</code>, <code>.xls</code>, atau <code>.csv</code> dengan preview validasi baris, pemetaan kolom, dan deteksi duplikat otomatis.
                    </p>
                </div>
            </div>

            <div class="mt-5 rounded-xl border border-slate-100 bg-slate-50 p-3.5 text-xs text-slate-600">
                <p class="font-semibold text-slate-700">Urutan import yang disarankan:</p>
                <p class="mt-1">Wilayah → OLT → PON → ODP → Pelanggan</p>
            </div>

            <div class="mt-5">
                <a
                    href="{{ route('import-export.import') }}"
                    class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-sky-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-sky-700"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2M7 10l5-5m0 0l5 5m-5-5v12" />
                    </svg>
                    <span>Buka Wizard Import Excel</span>
                </a>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs lg:col-span-2">
            <h2 class="text-base font-semibold text-slate-900">Download Template Excel (.xlsx)</h2>
            <p class="mt-1 text-sm text-slate-500">
                Setiap file template berisi sheet <strong>Template</strong> (contoh baris) dan sheet <strong>Panduan</strong> (aturan kolom &amp; format koordinat).
            </p>

            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($entityTypes as $type)
                    <a
                        href="{{ route('import-export.template', $type->value) }}"
                        class="flex min-h-11 items-center justify-between gap-2 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-sm font-medium text-slate-700 transition hover:border-sky-300 hover:bg-sky-50/70 hover:text-sky-800"
                    >
                        <span>Template {{ $type->label() }}</span>
                        <svg class="h-4 w-4 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2M7 10l5 5m0 0l5-5m-5 5V4" />
                        </svg>
                    </a>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Export Data --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white p-6 shadow-xs">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Export Data SIM FTTH (.xlsx)</h2>
                <p class="text-sm text-slate-500">Ekspor seluruh data infrastruktur jaringan, status port ODP, dan pelanggan aktif.</p>
            </div>
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($exportItems as $item)
                <a
                    href="{{ route('import-export.export', $item['key']) }}"
                    class="group flex items-start justify-between gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-emerald-300 hover:bg-emerald-50/40"
                >
                    <div>
                        <p class="text-sm font-semibold text-slate-900 group-hover:text-emerald-800">{{ $item['label'] }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $item['desc'] }}</p>
                    </div>
                    <span class="rounded-lg bg-emerald-50 p-2 text-emerald-700 group-hover:bg-emerald-100">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v12m0 0l4-4m-4 4l-4-4M4 17v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2" />
                        </svg>
                    </span>
                </a>
            @endforeach
        </div>
    </div>

    {{-- SQL Backup & Restore (Admin only) --}}
    @if ($canManageSql)
        <div
            x-data="{
                includeDelete: true,
                includeSchema: true,
                ftthBaseUrl: @js(route('import-export.sql.export', ['scope' => 'ftth_data'])),
                fullBaseUrl: @js(route('import-export.sql.export', ['scope' => 'full'])),
                get ftthUrl() {
                    return this.ftthBaseUrl + (this.includeDelete ? '&include_delete=1' : '&include_delete=0');
                },
                get fullUrl() {
                    return this.fullBaseUrl + (this.includeSchema ? '&include_schema=1' : '&include_schema=0') + (this.includeDelete ? '&include_delete=1' : '&include_delete=0');
                }
            }"
            class="noc-card space-y-4 overflow-hidden p-6"
        >
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <span class="noc-box-amber inline-flex items-center rounded-full px-2.5 py-0.5 text-[11px] font-bold">Khusus Admin</span>
                    <h2 class="mt-2 text-base font-semibold text-slate-900">Export &amp; Import SQL (.sql)</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Cadangkan dan pulihkan database langsung dalam format <code>.sql</code> kompatibel MariaDB/MySQL &amp; phpMyAdmin.</p>
                </div>
                <a
                    href="{{ route('import-export.sql.import') }}"
                    wire:navigate
                    class="noc-box-blue inline-flex min-h-10 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-bold transition hover:brightness-110"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2M7 10l5-5m0 0l5 5m-5-5v12" />
                    </svg>
                    <span>Import File SQL</span>
                </a>
            </div>

            <div class="flex flex-wrap items-center gap-5 rounded-xl border border-slate-200 bg-slate-50/70 px-4 py-3 text-xs text-slate-700">
                <label class="inline-flex cursor-pointer items-center gap-2">
                    <input type="checkbox" x-model="includeDelete" class="h-4 w-4 rounded border-slate-300 text-sky-600">
                    <span>Sertakan <code>DELETE FROM</code> sebelum <code>INSERT</code> (restore bersih tanpa error duplikat)</span>
                </label>
                <label class="inline-flex cursor-pointer items-center gap-2">
                    <input type="checkbox" x-model="includeSchema" class="h-4 w-4 rounded border-slate-300 text-sky-600">
                    <span>Sertakan <code>CREATE TABLE</code> (untuk Full Backup)</span>
                </label>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <a
                    :href="ftthUrl"
                    class="group flex items-start justify-between gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-sky-300 hover:bg-sky-50/40"
                >
                    <div>
                        <p class="text-sm font-semibold text-slate-900 group-hover:text-sky-800">Export SQL Data FTTH</p>
                        <p class="mt-1 text-xs text-slate-500">14 tabel jaringan &amp; pelanggan (wilayah, desa, POP, OLT, PON, ODC, ODP, port, pelanggan, riwayat). Aman tanpa menyentuh tabel akun/login.</p>
                    </div>
                    <span class="shrink-0 rounded-lg bg-sky-50 p-2 font-mono text-xs font-bold text-sky-700 group-hover:bg-sky-100">.sql</span>
                </a>

                <a
                    :href="fullUrl"
                    class="group flex items-start justify-between gap-3 rounded-xl border border-slate-200 p-4 transition hover:border-amber-300 hover:bg-amber-50/40"
                >
                    <div>
                        <p class="text-sm font-semibold text-slate-900 group-hover:text-amber-800">Export SQL Full Backup</p>
                        <p class="mt-1 text-xs text-slate-500">Seluruh tabel aplikasi (data FTTH + user, role, permission, activity log, riwayat import).</p>
                    </div>
                    <span class="shrink-0 rounded-lg bg-amber-50 p-2 font-mono text-xs font-bold text-amber-700 group-hover:bg-amber-100">.sql</span>
                </a>
            </div>
        </div>
    @endif

    {{-- Import History --}}
    <div class="rounded-2xl border border-slate-200/80 bg-white shadow-xs">
        <div class="flex flex-col gap-3 border-b border-slate-200/80 p-5 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Riwayat Import Data</h2>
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
            <div class="px-6 py-12 text-center">
                <p class="text-sm font-medium text-slate-700">Belum ada riwayat import data.</p>
                <p class="mt-1 text-xs text-slate-500">Gunakan Wizard Import Excel untuk mengunggah data wilayah, OLT, PON, ODP, atau pelanggan.</p>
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
                                        @if ($hasErrors)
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
                            @if (($batch->skipped_rows + $batch->failed_rows) > 0)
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
</div>

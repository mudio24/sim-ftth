<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Excel\CustomerLocationSyncService;
use Illuminate\Console\Command;

class SyncCustomerLocationsCommand extends Command
{
    protected $signature = 'ftth:sync-locations
        {path=docs/import-export/LOKASI FTTH ODP.xlsx : Path ke workbook lokasi pelanggan Excel}
        {--actor=admin@noc.com : Email user admin pelaksana sinkronisasi}
        {--dry-run : Simulasikan pencocokan dan validasi tanpa menulis ke database}';

    protected $description = 'Sinkronisasi alamat domisili, koordinat GPS, link Google Maps, dan redaman pelanggan dari workbook LOKASI FTTH ODP.xlsx.';

    public function handle(CustomerLocationSyncService $syncService): int
    {
        $pathArg = (string) $this->argument('path');
        $fullPath = file_exists($pathArg) ? $pathArg : base_path($pathArg);

        if (! file_exists($fullPath)) {
            $this->error("File Excel tidak ditemukan: {$fullPath}");

            return self::FAILURE;
        }

        $actorEmail = (string) $this->option('actor');
        $actor = User::query()->where('email', $actorEmail)->first()
            ?? User::query()->role('admin')->first()
            ?? User::query()->first();

        if (! $actor) {
            $this->error('Tidak ditemukan user pelaksana di tabel users.');

            return self::FAILURE;
        }

        $dryRun = (bool) $this->option('dry-run');
        $this->info($dryRun ? 'Menjalankan simulasi sinkronisasi (dry-run)...' : "Menjalankan sinkronisasi ke database sebagai {$actor->email}...");

        $result = $syncService->sync($fullPath, $actor, $dryRun);

        $this->table(
            ['Metrik', 'Jumlah'],
            [
                ['Baris dipindai', $result['rows_scanned']],
                ['Cocok pelanggan existing', $result['customers_matched']],
                ['Pelanggan existing diperbarui', $result['customers_updated']],
                ['Pelanggan existing sudah lengkap (tanpa ubah)', $result['customers_unchanged']],
                ['Pelanggan baru ditambahkan', $result['customers_created']],
                ['Alamat domisili terisi', $result['addresses_filled']],
                ['Koordinat GPS terisi', $result['coordinates_filled']],
                ['Koordinat GPS terkoreksi (tanda minus Jawa)', $result['coordinates_corrected']],
                ['Link Google Maps ditambahkan', $result['maps_links_added']],
                ['Riwayat redaman dicatat', $result['optical_records_added']],
                ['Duplikat dalam sheet dilewati', $result['duplicates_skipped']],
                ['Ambigu / konflik dilewati', $result['ambiguous_skipped']],
            ],
        );

        if ($result['by_sheet'] !== []) {
            $sheetRows = [];
            foreach ($result['by_sheet'] as $name => $s) {
                $sheetRows[] = [$name, $s['rows'], $s['matched'], $s['updated'], $s['created'], $s['skipped']];
            }
            $this->table(['Sheet', 'Baris', 'Cocok', 'Diperbarui', 'Baru', 'Dilewati'], $sheetRows);
        }

        if ($result['errors'] !== []) {
            $this->warn('Baris dilewati (duplikat / konflik):');
            foreach ($result['errors'] as $err) {
                $sheet = $err['row_data']['sheet'] ?? '-';
                $nama = $err['row_data']['nama_pelanggan'] ?? '-';
                $this->line("  - [{$sheet}!R{$err['row_number']}] {$nama} ({$err['error_type']}): {$err['error_message']}");
            }
        }

        if (isset($result['batch_id'])) {
            $this->info("Batch sinkronisasi tercatat pada ID #{$result['batch_id']} (dapat dilihat di menu Import/Export).");
        }

        return self::SUCCESS;
    }
}

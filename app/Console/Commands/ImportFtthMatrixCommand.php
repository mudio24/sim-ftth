<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Excel\FtthMatrixWorkbookImporter;
use Illuminate\Console\Command;

class ImportFtthMatrixCommand extends Command
{
    protected $signature = 'ftth:import-matrix
        {path=docs/import-export/DATA PELANGGAN FTTH.xlsx : Path ke workbook matrix Excel}
        {--actor=admin@noc.com : Email user admin pelaksana import}
        {--dry-run : Simulasikan pembacaan dan validasi tanpa menulis ke database}';

    protected $description = 'Ekstrak dan import data wilayah, OLT, PON, ODP, port, pelanggan, serta riwayat redaman dari workbook matrix FTTH.';

    public function handle(FtthMatrixWorkbookImporter $importer): int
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
        $this->info($dryRun ? 'Menjalankan simulasi (dry-run)...' : "Menjalankan import ke database sebagai {$actor->email}...");

        $result = $importer->import($fullPath, $actor, $dryRun);

        $this->table(
            ['Metrik', 'Jumlah'],
            [
                ['Wilayah dibuat', $result['areas_created']],
                ['OLT dibuat', $result['olts_created']],
                ['PON dibuat', $result['pons_created']],
                ['ODP dibuat', $result['odps_created']],
                ['ODP memakai splitter tambahan / ekspansi', $result['odps_with_splitter']],
                ['Port ODP digenerate', $result['ports_created']],
                ['Pelanggan diimport', $result['customers_imported']],
                ['Riwayat redaman dicatat', $result['optical_records']],
                ['Duplikat / Konflik dilewati', $result['skipped_errors']],
            ],
        );

        if (isset($result['batch_id'])) {
            $this->info("Batch import tercatat pada ID #{$result['batch_id']} (dapat dilihat di menu Import/Export).");
        }

        return self::SUCCESS;
    }
}

<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDO;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class SqlBackupService
{
    /**
     * Tabel data FTTH dalam urutan parent -> child agar aman terhadap foreign key.
     *
     * @var list<string>
     */
    public const FTTH_TABLES = [
        'areas',
        'area_villages',
        'pops',
        'olts',
        'pons',
        'odcs',
        'odps',
        'odp_ports',
        'odp_notes',
        'odp_photos',
        'odp_capacity_histories',
        'customers',
        'customer_connection_histories',
        'optical_power_histories',
    ];

    /**
     * Tabel aplikasi tambahan untuk mode Full Backup.
     *
     * @var list<string>
     */
    public const SYSTEM_APP_TABLES = [
        'users',
        'permissions',
        'roles',
        'model_has_permissions',
        'model_has_roles',
        'role_has_permissions',
        'activity_logs',
        'import_batches',
        'import_errors',
        'app_settings',
    ];

    /**
     * Tabel runtime/infrastruktur yang selalu diblokir dari import SQL.
     *
     * @var list<string>
     */
    public const HARD_BLOCKED_TABLES = [
        'migrations',
        'password_reset_tokens',
        'sessions',
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
    ];

    public const SAFETY_BACKUP_DIR = 'sql-backups';

    public const MAX_SAFETY_BACKUPS = 15;

    /**
     * Daftar tabel yang akan diekspor berdasarkan cakupan.
     *
     * @return list<string>
     */
    public function tablesForScope(string $scope): array
    {
        $candidates = $scope === 'full'
            ? [...self::SYSTEM_APP_TABLES, ...self::FTTH_TABLES]
            : self::FTTH_TABLES;

        return array_values(array_filter(
            $candidates,
            static fn (string $table): bool => Schema::hasTable($table),
        ));
    }

    /**
     * Daftar tabel yang diizinkan untuk operasi import SQL (admin only).
     *
     * @return list<string>
     */
    public function allowedImportTables(): array
    {
        $all = array_values(array_unique([...self::SYSTEM_APP_TABLES, ...self::FTTH_TABLES]));

        return array_values(array_filter(
            $all,
            static fn (string $table): bool => ! in_array($table, self::HARD_BLOCKED_TABLES, true),
        ));
    }

    /**
     * Buat response streaming download file .sql tanpa membebani memori PHP.
     */
    public function streamExport(
        string $scope = 'ftth_data',
        bool $includeDelete = false,
        bool $includeSchema = false,
        ?User $actor = null,
    ): StreamedResponse {
        $normalizedScope = $scope === 'full' ? 'full' : 'ftth_data';
        $tables = $this->tablesForScope($normalizedScope);
        $filename = sprintf('backup-sim-ftth-%s-%s.sql', $normalizedScope === 'full' ? 'full' : 'ftth', now()->format('Ymd-His'));

        if ($actor) {
            ActivityLog::query()->create([
                'user_id' => $actor->id,
                'action' => 'sql.exported',
                'description' => sprintf(
                    'Mengunduh export SQL %s (%s).',
                    $normalizedScope === 'full' ? 'Full Backup' : 'Data FTTH',
                    $filename,
                ),
                'properties' => [
                    'scope' => $normalizedScope,
                    'include_delete' => $includeDelete,
                    'include_schema' => $includeSchema,
                    'tables_count' => count($tables),
                    'filename' => $filename,
                ],
            ]);
        }

        return response()->streamDownload(function () use ($normalizedScope, $tables, $includeDelete, $includeSchema): void {
            $output = fopen('php://output', 'wb');
            if ($output === false) {
                return;
            }

            $this->writeDumpToStream($output, $normalizedScope, $tables, $includeDelete, $includeSchema);
            fclose($output);
        }, $filename, [
            'Content-Type' => 'application/sql; charset=UTF-8',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    /**
     * Hasilkan dump SQL sebagai string (berguna untuk pengujian & inspeksi).
     */
    public function generateDump(
        string $scope = 'ftth_data',
        bool $includeDelete = false,
        bool $includeSchema = false,
    ): string {
        $normalizedScope = $scope === 'full' ? 'full' : 'ftth_data';
        $tables = $this->tablesForScope($normalizedScope);

        $stream = fopen('php://temp', 'r+b');
        if ($stream === false) {
            throw new DomainException('Gagal membuat buffer sementara untuk export SQL.');
        }

        $this->writeDumpToStream($stream, $normalizedScope, $tables, $includeDelete, $includeSchema);
        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);

        return $content === false ? '' : $content;
    }

    /**
     * Analisis dan validasi keamanan file SQL sebelum dieksekusi.
     *
     * @return array{
     *     total_statements: int,
     *     executable_statements: int,
     *     ignored_statements: int,
     *     tables: list<array{name: string, counts: array<string, int>, total: int}>,
     *     has_ddl: bool,
     *     has_non_create_ddl: bool,
     *     has_destructive: bool,
     *     warnings: list<string>,
     *     errors: list<string>,
     *     can_execute: bool
     * }
     */
    public function analyzeSql(string $sql): array
    {
        $parsed = $this->tokenizeStatements($sql);
        $allowedTables = $this->allowedImportTables();

        $errors = $parsed['errors'];
        $warnings = [];
        $tableStats = [];
        $executableCount = 0;
        $ignoredCount = 0;
        $hasDdl = false;
        $hasNonCreateDdl = false;
        $hasDestructive = false;

        foreach ($parsed['statements'] as $index => $statement) {
            $stmtNo = $index + 1;
            $skeleton = $this->stripQuotedStrings($statement);
            $normalizedSkeleton = trim((string) preg_replace('/\s+/', ' ', $skeleton));

            if ($normalizedSkeleton === '') {
                continue;
            }

            // 1. Guard pola SQL berbahaya di luar string literal.
            $forbiddenReason = $this->detectForbiddenClause($normalizedSkeleton);
            if ($forbiddenReason !== null) {
                $errors[] = "Statement #{$stmtNo} diblokir: {$forbiddenReason}";

                continue;
            }

            // 2. Perintah sesi aman (mis. SET NAMES / FOREIGN_KEY_CHECKS / COMMIT)
            if ($this->isIgnoredSessionStatement($normalizedSkeleton)) {
                $ignoredCount++;

                continue;
            }

            // 3. Perintah DML / DDL yang diizinkan
            $classified = $this->classifyAllowedStatement($normalizedSkeleton);
            if ($classified === null) {
                $snippet = mb_substr($normalizedSkeleton, 0, 80);
                $errors[] = "Statement #{$stmtNo} tidak diizinkan: \"{$snippet}\"";

                continue;
            }

            [$verb, $table, $hasSchemaPrefix] = $classified;

            if ($hasSchemaPrefix) {
                $errors[] = "Statement #{$stmtNo} diblokir: referensi lintas database ({$table}) tidak diizinkan.";

                continue;
            }

            $lowerTable = strtolower($table);
            if (in_array($lowerTable, self::HARD_BLOCKED_TABLES, true)) {
                $errors[] = "Statement #{$stmtNo} diblokir: tabel sistem \"{$table}\" tidak boleh diubah melalui import SQL.";

                continue;
            }

            if (! in_array($lowerTable, $allowedTables, true)) {
                $errors[] = "Statement #{$stmtNo} diblokir: tabel \"{$table}\" tidak termasuk daftar tabel aplikasi SIM FTTH.";

                continue;
            }

            if (in_array($verb, ['CREATE', 'DROP', 'ALTER', 'TRUNCATE'], true)) {
                $hasDdl = true;
            }

            if (in_array($verb, ['DROP', 'ALTER', 'TRUNCATE'], true)) {
                $hasNonCreateDdl = true;
            }

            if (in_array($verb, ['DROP', 'TRUNCATE', 'DELETE'], true)) {
                $hasDestructive = true;
            }

            if (! isset($tableStats[$lowerTable])) {
                $tableStats[$lowerTable] = [
                    'name' => $lowerTable,
                    'counts' => [],
                    'total' => 0,
                ];
            }

            $tableStats[$lowerTable]['counts'][$verb] = ($tableStats[$lowerTable]['counts'][$verb] ?? 0) + 1;
            $tableStats[$lowerTable]['total']++;
            $executableCount++;
        }

        if ($hasDestructive) {
            $warnings[] = 'PERHATIAN — File SQL mengandung perintah penghapusan/timpa total (DELETE / TRUNCATE / DROP). Data lama pada tabel yang tercantum akan DIHAPUS lalu diganti dengan isi file ini. Backup otomatis tetap dibuat sebelum eksekusi.';
        }

        if ($hasNonCreateDdl) {
            $warnings[] = 'File SQL mengandung perintah perubahan struktur tabel (DROP / ALTER / TRUNCATE). Pada MariaDB/MySQL, perintah tersebut bersifat auto-commit sehingga tidak dapat di-rollback penuh jika gagal di tengah jalan.';
        } elseif ($hasDdl) {
            $warnings[] = 'File SQL memuat CREATE TABLE IF NOT EXISTS (dijalankan terpisah sebelum transaksi data sehingga proses DELETE + INSERT tetap terlindungi rollback jika gagal).';
        }

        if (isset($tableStats['users']) || isset($tableStats['roles']) || isset($tableStats['permissions'])) {
            $warnings[] = 'File SQL mengubah tabel akun/hak akses (users/roles/permissions). Pastikan akun Admin Anda tetap aktif agar tidak terkunci keluar.';
        }

        if ($executableCount === 0 && count($errors) === 0) {
            $errors[] = 'Tidak ditemukan perintah SQL yang dapat dijalankan di dalam file.';
        }

        ksort($tableStats);

        return [
            'total_statements' => count($parsed['statements']),
            'executable_statements' => $executableCount,
            'ignored_statements' => $ignoredCount,
            'tables' => array_values($tableStats),
            'has_ddl' => $hasDdl,
            'has_non_create_ddl' => $hasNonCreateDdl,
            'has_destructive' => $hasDestructive,
            'warnings' => $warnings,
            'errors' => array_values(array_unique($errors)),
            'can_execute' => count($errors) === 0 && $executableCount > 0,
        ];
    }

    /**
     * Buat backup otomatis penuh sebelum import SQL dijalankan.
     */
    public function createSafetyBackup(): string
    {
        $disk = Storage::disk('local');
        $filename = 'auto-backup-before-import-'.now()->format('Ymd-His').'-'.Str::lower(Str::random(6)).'.sql';
        $relativePath = self::SAFETY_BACKUP_DIR.'/'.$filename;

        $dump = $this->generateDump('full', true, false);
        $disk->put($relativePath, $dump);

        $this->pruneSafetyBackups();

        return $filename;
    }

    /**
     * Ambil daftar file backup otomatis sebelum import (terbaru di atas).
     *
     * @return list<array{filename: string, size_bytes: int, created_at: int}>
     */
    public function listSafetyBackups(): array
    {
        $disk = Storage::disk('local');
        if (! $disk->exists(self::SAFETY_BACKUP_DIR)) {
            return [];
        }

        $items = [];
        foreach ($disk->files(self::SAFETY_BACKUP_DIR) as $path) {
            $name = basename($path);
            if (! $this->isValidSafetyBackupFilename($name)) {
                continue;
            }

            $items[] = [
                'filename' => $name,
                'size_bytes' => (int) $disk->size($path),
                'created_at' => (int) $disk->lastModified($path),
            ];
        }

        usort($items, static fn (array $a, array $b): int => $b['created_at'] <=> $a['created_at']);

        return $items;
    }

    public function resolveSafetyBackupPath(string $filename): ?string
    {
        $clean = basename($filename);
        if (! $this->isValidSafetyBackupFilename($clean)) {
            return null;
        }

        $relativePath = self::SAFETY_BACKUP_DIR.'/'.$clean;
        $disk = Storage::disk('local');
        if (! $disk->exists($relativePath)) {
            return null;
        }

        return $disk->path($relativePath);
    }

    private function isValidSafetyBackupFilename(string $filename): bool
    {
        return preg_match('/^auto-backup-before-import-\d{8}-\d{6}-[a-z0-9]{6}\.sql$/', $filename) === 1;
    }

    private function pruneSafetyBackups(): void
    {
        $disk = Storage::disk('local');
        $backups = $this->listSafetyBackups();
        $maxKeep = app(AppSettingsService::class)->maxSafetyBackups();
        if (count($backups) <= $maxKeep) {
            return;
        }

        foreach (array_slice($backups, $maxKeep) as $old) {
            $disk->delete(self::SAFETY_BACKUP_DIR.'/'.$old['filename']);
        }
    }

    /**
     * Eksekusi file SQL yang telah lolos validasi keamanan.
     *
     * @return array{executed: int, ignored: int, tables: list<string>, has_ddl: bool, backup_file: string}
     */
    public function executeImport(string $sql, User $actor, string $filename): array
    {
        $analysis = $this->analyzeSql($sql);
        if (! $analysis['can_execute']) {
            throw new DomainException(implode(' ', array_slice($analysis['errors'], 0, 3)));
        }

        // Selalu buat backup otomatis penuh sebelum mengubah data di database.
        $backupFile = $this->createSafetyBackup();

        $parsed = $this->tokenizeStatements($sql);
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();

        $createTableStatements = [];
        $dataStatements = [];
        $ignoredCount = 0;

        foreach ($parsed['statements'] as $statement) {
            $skeleton = trim((string) preg_replace('/\s+/', ' ', $this->stripQuotedStrings($statement)));
            if ($skeleton === '') {
                continue;
            }

            if ($this->isIgnoredSessionStatement($skeleton)) {
                $ignoredCount++;

                continue;
            }

            if (! $analysis['has_non_create_ddl'] && preg_match('/^CREATE\s+TABLE\s+/i', $skeleton) === 1) {
                $createTableStatements[] = $statement;

                continue;
            }

            $dataStatements[] = $statement;
        }

        $executed = 0;
        $runBatch = function (array $statements) use ($pdo, &$executed): void {
            foreach ($statements as $index => $statement) {
                try {
                    $pdo->exec($statement);
                    $executed++;
                } catch (Throwable $exception) {
                    $stmtNo = $index + 1;
                    throw new DomainException(
                        "Import SQL gagal pada statement ke-{$stmtNo} (sudah berjalan: {$executed}): {$exception->getMessage()}",
                        0,
                        $exception,
                    );
                }
            }
        };

        $this->setForeignKeyChecks($driver, $pdo, false);

        try {
            if ($analysis['has_non_create_ddl']) {
                // DROP/ALTER/TRUNCATE menyebabkan auto-commit di MariaDB/MySQL.
                $runBatch($dataStatements);
            } else {
                // Pisahkan CREATE TABLE IF NOT EXISTS dulu, baru jalankan seluruh DML dalam satu transaksi atomik.
                if ($createTableStatements !== []) {
                    $runBatch($createTableStatements);
                }

                if ($dataStatements !== []) {
                    DB::transaction(static fn () => $runBatch($dataStatements));
                }
            }
        } finally {
            $this->setForeignKeyChecks($driver, $pdo, true);
        }

        $touchedTables = array_map(static fn (array $row): string => $row['name'], $analysis['tables']);

        ActivityLog::query()->create([
            'user_id' => $actor->id,
            'action' => 'sql.imported',
            'description' => sprintf('Menjalankan import SQL (%s) — %d statement pada %d tabel.', $filename, $executed, count($touchedTables)),
            'properties' => [
                'filename' => $filename,
                'backup_file' => $backupFile,
                'executed_statements' => $executed,
                'ignored_statements' => $ignoredCount,
                'has_ddl' => $analysis['has_ddl'],
                'has_non_create_ddl' => $analysis['has_non_create_ddl'],
                'has_destructive' => $analysis['has_destructive'],
                'tables' => $touchedTables,
            ],
        ]);

        return [
            'executed' => $executed,
            'ignored' => $ignoredCount,
            'tables' => $touchedTables,
            'has_ddl' => $analysis['has_ddl'],
            'backup_file' => $backupFile,
        ];
    }

    /**
     * @param  resource  $stream
     * @param  list<string>  $tables
     */
    private function writeDumpToStream($stream, string $scope, array $tables, bool $includeDelete, bool $includeSchema): void
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();

        $header = implode("\n", [
            '-- ===========================================================',
            '-- SIM FTTH SQL Backup',
            '-- Generated : '.now()->toDateTimeString(),
            '-- Scope     : '.($scope === 'full' ? 'full (aplikasi + FTTH)' : 'ftth_data (jaringan & pelanggan)'),
            '-- Driver    : '.$driver,
            '-- Tables    : '.implode(', ', $tables),
            '-- ===========================================================',
            '',
            'SET NAMES utf8mb4;',
            'SET FOREIGN_KEY_CHECKS = 0;',
            '',
        ]);

        fwrite($stream, $header);

        if ($includeSchema) {
            fwrite($stream, "-- Struktur Tabel\n");
            foreach ($tables as $table) {
                $createSql = $this->resolveCreateTableSql($driver, $table);
                if ($createSql !== null) {
                    fwrite($stream, $createSql.";\n\n");
                }
            }
        }

        if ($includeDelete) {
            fwrite($stream, "-- Hapus data lama (urutan child -> parent)\n");
            foreach (array_reverse($tables) as $table) {
                fwrite($stream, "DELETE FROM `{$table}`;\n");
            }
            fwrite($stream, "\n");
        }

        foreach ($tables as $table) {
            fwrite($stream, "-- Data tabel `{$table}`\n");
            $rowCount = 0;

            foreach (DB::table($table)->cursor() as $row) {
                $rowArray = (array) $row;
                $columns = array_map(static fn (string $col): string => '`'.str_replace('`', '``', $col).'`', array_keys($rowArray));
                $values = array_map(fn (mixed $value): string => $this->quoteValue($pdo, $value), array_values($rowArray));

                fwrite(
                    $stream,
                    sprintf("INSERT INTO `%s` (%s) VALUES (%s);\n", $table, implode(', ', $columns), implode(', ', $values)),
                );
                $rowCount++;
            }

            fwrite($stream, "-- Total baris `{$table}`: {$rowCount}\n\n");
        }

        fwrite($stream, "SET FOREIGN_KEY_CHECKS = 1;\n");
    }

    private function resolveCreateTableSql(string $driver, string $table): ?string
    {
        $escapedTable = str_replace('`', '``', $table);

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            $result = DB::select("SHOW CREATE TABLE `{$escapedTable}`");
            if (empty($result)) {
                return null;
            }
            $row = (array) $result[0];
            $sql = (string) ($row['Create Table'] ?? '');
            if ($sql === '') {
                return null;
            }

            return (string) preg_replace('/^CREATE\s+TABLE\s+/i', 'CREATE TABLE IF NOT EXISTS ', $sql, 1);
        }

        if ($driver === 'sqlite') {
            $row = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$table]);
            $sql = $row?->sql;
            if (! is_string($sql) || trim($sql) === '') {
                return null;
            }

            return (string) preg_replace('/^CREATE\s+TABLE\s+/i', 'CREATE TABLE IF NOT EXISTS ', trim($sql), 1);
        }

        return null;
    }

    private function quoteValue(PDO $pdo, mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value) || is_float($value)) {
            return (string) $value;
        }

        $quoted = $pdo->quote((string) $value);
        if ($quoted !== false) {
            return $quoted;
        }

        return "'".str_replace(['\\', "'", "\r", "\n"], ['\\\\', "''", '\\r', '\\n'], (string) $value)."'";
    }

    private function setForeignKeyChecks(string $driver, PDO $pdo, bool $enabled): void
    {
        try {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                $pdo->exec('SET FOREIGN_KEY_CHECKS = '.($enabled ? '1' : '0'));
            } elseif ($driver === 'sqlite') {
                $pdo->exec('PRAGMA foreign_keys = '.($enabled ? 'ON' : 'OFF'));
            }
        } catch (Throwable) {
            // Biarkan error eksekusi statement utama yang dilaporkan bila koneksi gagal.
        }
    }

    /**
     * Pecah string SQL menjadi daftar statement dengan memperhatikan quote, escape, dan komentar.
     *
     * @return array{statements: list<string>, errors: list<string>}
     */
    private function tokenizeStatements(string $sql): array
    {
        // Hapus UTF-8 BOM bila ada.
        $sql = (string) preg_replace('/^\xEF\xBB\xBF/', '', $sql);

        $statements = [];
        $errors = [];
        $buffer = '';
        $length = strlen($sql);

        $inSingle = false;
        $inDouble = false;
        $inBacktick = false;

        for ($i = 0; $i < $length; $i++) {
            $ch = $sql[$i];
            $next = $i + 1 < $length ? $sql[$i + 1] : '';

            if ($inSingle) {
                $buffer .= $ch;
                if ($ch === '\\' && $next !== '') {
                    $buffer .= $next;
                    $i++;
                } elseif ($ch === "'") {
                    if ($next === "'") {
                        $buffer .= $next;
                        $i++;
                    } else {
                        $inSingle = false;
                    }
                }

                continue;
            }

            if ($inDouble) {
                $buffer .= $ch;
                if ($ch === '\\' && $next !== '') {
                    $buffer .= $next;
                    $i++;
                } elseif ($ch === '"') {
                    if ($next === '"') {
                        $buffer .= $next;
                        $i++;
                    } else {
                        $inDouble = false;
                    }
                }

                continue;
            }

            if ($inBacktick) {
                $buffer .= $ch;
                if ($ch === '`') {
                    if ($next === '`') {
                        $buffer .= $next;
                        $i++;
                    } else {
                        $inBacktick = false;
                    }
                }

                continue;
            }

            // Komentar baris: -- ... atau # ...
            if ($ch === '#' || ($ch === '-' && $next === '-' && ($i + 2 >= $length || ctype_space($sql[$i + 2])))) {
                while ($i < $length && $sql[$i] !== "\n") {
                    $i++;
                }
                $buffer .= "\n";

                continue;
            }

            // Komentar blok: /* ... */ (tolak conditional executable comment /*! ... */)
            if ($ch === '/' && $next === '*') {
                if (($i + 2 < $length) && $sql[$i + 2] === '!') {
                    $errors[] = 'File SQL mengandung komentar eksekusi MySQL (/*!...*/) yang tidak diizinkan demi keamanan.';
                }

                $endPos = strpos($sql, '*/', $i + 2);
                if ($endPos === false) {
                    $errors[] = 'Komentar blok /* ... */ tidak ditutup dengan benar.';
                    break;
                }

                $i = $endPos + 1;
                $buffer .= ' ';

                continue;
            }

            if ($ch === "'") {
                $inSingle = true;
                $buffer .= $ch;

                continue;
            }

            if ($ch === '"') {
                $inDouble = true;
                $buffer .= $ch;

                continue;
            }

            if ($ch === '`') {
                $inBacktick = true;
                $buffer .= $ch;

                continue;
            }

            if ($ch === ';') {
                $trimmed = trim($buffer);
                if ($trimmed !== '') {
                    $statements[] = $trimmed;
                }
                $buffer = '';

                continue;
            }

            $buffer .= $ch;
        }

        if ($inSingle || $inDouble || $inBacktick) {
            $errors[] = 'File SQL memiliki tanda kutip atau backtick yang tidak tertutup.';
        }

        $tail = trim($buffer);
        if ($tail !== '') {
            $statements[] = $tail;
        }

        return [
            'statements' => $statements,
            'errors' => $errors,
        ];
    }

    /**
     * Ganti seluruh isi string literal ('...' dan "...") dengan token kosong agar keyword guard tidak false-positive.
     */
    private function stripQuotedStrings(string $statement): string
    {
        $out = '';
        $len = strlen($statement);
        $inSingle = false;
        $inDouble = false;

        for ($i = 0; $i < $len; $i++) {
            $ch = $statement[$i];
            $next = $i + 1 < $len ? $statement[$i + 1] : '';

            if ($inSingle) {
                if ($ch === '\\' && $next !== '') {
                    $i++;
                } elseif ($ch === "'") {
                    if ($next === "'") {
                        $i++;
                    } else {
                        $inSingle = false;
                        $out .= "''";
                    }
                }

                continue;
            }

            if ($inDouble) {
                if ($ch === '\\' && $next !== '') {
                    $i++;
                } elseif ($ch === '"') {
                    if ($next === '"') {
                        $i++;
                    } else {
                        $inDouble = false;
                        $out .= '""';
                    }
                }

                continue;
            }

            if ($ch === "'") {
                $inSingle = true;

                continue;
            }

            if ($ch === '"') {
                $inDouble = true;

                continue;
            }

            $out .= $ch;
        }

        return $out;
    }

    private function detectForbiddenClause(string $skeleton): ?string
    {
        $rules = [
            '/\b(DROP|CREATE|ALTER)\s+(DATABASE|SCHEMA)\b/i' => 'perintah modifikasi database/schema tidak diizinkan.',
            '/\bUSE\s+[`\w]/i' => 'perintah USE database tidak diizinkan.',
            '/\b(GRANT|REVOKE)\b/i' => 'perintah GRANT/REVOKE hak akses tidak diizinkan.',
            '/\b(CREATE|ALTER|DROP|RENAME)\s+USER\b/i' => 'perintah manajemen user database tidak diizinkan.',
            '/\bSET\s+(GLOBAL|PERSIST|PASSWORD|@@GLOBAL)/i' => 'perintah konfigurasi global/password database tidak diizinkan.',
            '/\bINTO\s+(OUTFILE|DUMPFILE)\b/i' => 'perintah penulisan file server (OUTFILE/DUMPFILE) tidak diizinkan.',
            '/\bLOAD\s+DATA\b/i' => 'perintah LOAD DATA tidak diizinkan.',
            '/\bLOAD_FILE\s*\(/i' => 'fungsi LOAD_FILE() tidak diizinkan.',
            '/\b(SHUTDOWN|FLUSH|RESET|INSTALL|UNINSTALL|HANDLER|CALL|PREPARE|EXECUTE|DEALLOCATE)\b/i' => 'perintah administratif/eksekusi dinamis tidak diizinkan.',
            '/\b(CREATE|ALTER|DROP)\s+(TRIGGER|PROCEDURE|FUNCTION|EVENT|VIEW)\b/i' => 'perintah trigger/procedure/function/event/view tidak diizinkan.',
            '/\b(INFORMATION_SCHEMA|PERFORMANCE_SCHEMA)\b/i' => 'akses ke schema sistem database tidak diizinkan.',
            '/\b(MYSQL|SYS)\s*\./i' => 'akses lintas database sistem tidak diizinkan.',
            '/\bALTER\s+TABLE\s+.*\bRENAME\s+(TO|AS)\b/i' => 'perintah rename tabel tidak diizinkan.',
        ];

        foreach ($rules as $pattern => $reason) {
            if (preg_match($pattern, $skeleton) === 1) {
                return $reason;
            }
        }

        return null;
    }

    private function isIgnoredSessionStatement(string $skeleton): bool
    {
        $patterns = [
            '/^SET\s+(NAMES|SQL_MODE|TIME_ZONE|FOREIGN_KEY_CHECKS|AUTOCOMMIT|UNIQUE_CHECKS|CHARACTER_SET_CLIENT|CHARACTER_SET_RESULTS|COLLATION_CONNECTION)\b/i',
            '/^SET\s+@OLD_[A-Z0-9_]+\s*=/i',
            '/^(START\s+TRANSACTION|BEGIN|COMMIT|ROLLBACK)$/i',
            '/^(LOCK|UNLOCK)\s+TABLES?\b/i',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $skeleton) === 1) {
                return true;
            }
        }

        return false;
    }

    /**
     * Klasifikasikan statement SQL yang diizinkan dan ekstrak nama tabel target.
     *
     * @return array{0: string, 1: string, 2: bool}|null [VERB, tableName, hasSchemaPrefix]
     */
    private function classifyAllowedStatement(string $skeleton): ?array
    {
        $ident = '(?:`([^`]+)`|([a-zA-Z0-9_]+))';
        $target = "(?:{$ident}\s*\.\s*)?{$ident}";

        $end = '(?=\s|\(|;|$)';
        $patterns = [
            'INSERT' => "/^INSERT\s+(?:IGNORE\s+)?(?:INTO\s+)?{$target}{$end}/i",
            'REPLACE' => "/^REPLACE\s+(?:INTO\s+)?{$target}{$end}/i",
            'UPDATE' => "/^UPDATE\s+(?:IGNORE\s+)?{$target}{$end}/i",
            'DELETE' => "/^DELETE\s+(?:LOW_PRIORITY\s+|QUICK\s+|IGNORE\s+)*FROM\s+{$target}{$end}/i",
            'TRUNCATE' => "/^TRUNCATE\s+(?:TABLE\s+)?{$target}{$end}/i",
            'CREATE' => "/^CREATE\s+TABLE\s+(?:IF\s+NOT\s+EXISTS\s+)?{$target}{$end}/i",
            'DROP' => "/^DROP\s+TABLE\s+(?:IF\s+EXISTS\s+)?{$target}{$end}/i",
            'ALTER' => "/^ALTER\s+TABLE\s+{$target}{$end}/i",
        ];

        foreach ($patterns as $verb => $pattern) {
            if (preg_match($pattern, $skeleton, $matches) === 1) {
                $schema = ($matches[1] ?? '') !== '' ? $matches[1] : ($matches[2] ?? '');
                $table = ($matches[3] ?? '') !== '' ? $matches[3] : ($matches[4] ?? '');

                return [$verb, $table, $schema !== ''];
            }
        }

        return null;
    }
}

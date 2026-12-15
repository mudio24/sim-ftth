<?php

namespace App\Services\Excel;

use App\Enums\CustomerStatus;
use App\Enums\ImportBatchStatus;
use App\Enums\ImportEntityType;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\Customer;
use App\Models\ImportBatch;
use App\Models\ImportError;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\User;
use App\Services\CustomerConnectionService;
use App\Services\NetworkInfrastructureService;
use App\Services\OdpService;
use App\Support\CoordinateParser;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use Throwable;

class EntityImportService
{
    public function __construct(
        private readonly ExcelWorkbookReaderService $readerService,
        private readonly ImportSchemaRegistry $schemaRegistry,
        private readonly NetworkInfrastructureService $networkService,
        private readonly OdpService $odpService,
        private readonly CustomerConnectionService $customerService,
    ) {}

    /**
     * Validate sheet + column mapping and generate a dry-run preview without modifying master/customer tables.
     *
     * @param  array<string, string|null>  $columnMapping
     * @return array{
     *     sheet_name: string,
     *     headers: list<string>,
     *     warnings: list<string>,
     *     total_rows: int,
     *     valid_rows: int,
     *     error_rows: int,
     *     preview_rows: list<array{
     *         row_number: int,
     *         mapped: array<string, mixed>,
     *         status: string,
     *         error_type: string|null,
     *         field_name: string|null,
     *         message: string|null
     *     }>
     * }
     */
    public function analyze(
        ImportEntityType $entityType,
        string $storedPath,
        ?string $sheetName,
        array $columnMapping,
        int $previewLimit = 25,
    ): array {
        $this->assertSafeMapping($columnMapping);

        $sheetData = $this->readerService->readSheet($storedPath, $sheetName);
        $warnings = $this->schemaRegistry->detectWorkbookWarnings(
            $entityType,
            $sheetData['sheet_name'],
            $sheetData['headers'],
            $sheetData['raw_sample_rows'],
        );

        $seen = $this->initSeenTracker();
        $validCount = 0;
        $errorCount = 0;
        $previewRows = [];

        foreach ($sheetData['rows'] as $row) {
            $mapped = $this->extractMappedRow($entityType, $row['data'], $columnMapping);
            $result = $this->validateRow($entityType, $mapped, $seen);

            if ($result['ok']) {
                $validCount++;
            } else {
                $errorCount++;
            }

            if (count($previewRows) < $previewLimit) {
                $previewRows[] = [
                    'row_number' => $row['row_number'],
                    'mapped' => $mapped,
                    'status' => $result['ok'] ? 'valid' : 'error',
                    'error_type' => $result['error_type'] ?? null,
                    'field_name' => $result['field_name'] ?? null,
                    'message' => $result['message'] ?? null,
                ];
            }
        }

        return [
            'sheet_name' => $sheetData['sheet_name'],
            'headers' => $sheetData['headers'],
            'warnings' => $warnings,
            'total_rows' => count($sheetData['rows']),
            'valid_rows' => $validCount,
            'error_rows' => $errorCount,
            'preview_rows' => $previewRows,
        ];
    }

    /**
     * Persist batch metadata after preview and confirm/execute the import row-by-row inside DB transactions.
     *
     * @param  array<string, string|null>  $columnMapping
     */
    public function execute(
        ImportEntityType $entityType,
        string $originalFilename,
        string $storedPath,
        string $sheetName,
        array $columnMapping,
        User $actor,
    ): ImportBatch {
        $this->assertSafeMapping($columnMapping);

        $sheetData = $this->readerService->readSheet($storedPath, $sheetName);
        $warnings = $this->schemaRegistry->detectWorkbookWarnings(
            $entityType,
            $sheetData['sheet_name'],
            $sheetData['headers'],
            $sheetData['raw_sample_rows'],
        );

        $batch = ImportBatch::query()->create([
            'user_id' => $actor->id,
            'entity_type' => $entityType,
            'status' => ImportBatchStatus::Processing,
            'original_filename' => $originalFilename,
            'stored_path' => $storedPath,
            'selected_sheet' => $sheetData['sheet_name'],
            'column_mapping' => $columnMapping,
            'duplicate_strategy' => 'reject',
            'total_rows' => count($sheetData['rows']),
            'valid_rows' => 0,
            'imported_rows' => 0,
            'skipped_rows' => 0,
            'failed_rows' => 0,
            'summary' => ['warnings' => $warnings],
            'started_at' => now(),
        ]);

        $seen = $this->initSeenTracker();
        $imported = 0;
        $skipped = 0;
        $failed = 0;
        $valid = 0;

        foreach ($sheetData['rows'] as $row) {
            $mapped = $this->extractMappedRow($entityType, $row['data'], $columnMapping);
            $validation = $this->validateRow($entityType, $mapped, $seen);

            if (! $validation['ok']) {
                $errorType = $validation['error_type'] ?? 'validation';
                if ($errorType === 'duplicate') {
                    $skipped++;
                } else {
                    $failed++;
                }

                ImportError::query()->create([
                    'import_batch_id' => $batch->id,
                    'row_number' => $row['row_number'],
                    'field_name' => $validation['field_name'] ?? null,
                    'error_type' => $errorType,
                    'error_message' => $validation['message'] ?? 'Baris tidak valid.',
                    'row_data' => $row['data'],
                ]);

                continue;
            }

            $valid++;

            try {
                DB::transaction(function () use ($entityType, $validation, $actor, $batch): void {
                    $this->persistPreparedRow($entityType, $validation['prepared'], $actor, $batch);
                });

                $imported++;
            } catch (ValidationException $e) {
                $failed++;
                $field = array_key_first($e->errors());
                $message = collect($e->errors())->flatten()->first() ?? $e->getMessage();

                ImportError::query()->create([
                    'import_batch_id' => $batch->id,
                    'row_number' => $row['row_number'],
                    'field_name' => is_string($field) ? $field : null,
                    'error_type' => 'conflict',
                    'error_message' => (string) $message,
                    'row_data' => $row['data'],
                ]);
            } catch (Throwable $e) {
                $failed++;

                ImportError::query()->create([
                    'import_batch_id' => $batch->id,
                    'row_number' => $row['row_number'],
                    'field_name' => null,
                    'error_type' => 'system',
                    'error_message' => $e->getMessage(),
                    'row_data' => $row['data'],
                ]);
            }
        }

        $totalErrors = $skipped + $failed;
        $status = match (true) {
            $imported === 0 && $totalErrors > 0 => ImportBatchStatus::Failed,
            $totalErrors > 0 => ImportBatchStatus::CompletedWithErrors,
            default => ImportBatchStatus::Completed,
        };

        $batch->update([
            'status' => $status,
            'valid_rows' => $valid,
            'imported_rows' => $imported,
            'skipped_rows' => $skipped,
            'failed_rows' => $failed,
            'finished_at' => now(),
            'summary' => [
                'warnings' => $warnings,
                'entity_label' => $entityType->label(),
            ],
        ]);

        ActivityLog::query()->create([
            'user_id' => $actor->id,
            'action' => 'import.executed',
            'subject_type' => ImportBatch::class,
            'subject_id' => $batch->id,
            'description' => sprintf(
                'Menjalankan import %s dari "%s" (%d berhasil, %d duplikat/dilewati, %d gagal).',
                $entityType->label(),
                $originalFilename,
                $imported,
                $skipped,
                $failed,
            ),
            'properties' => [
                'entity_type' => $entityType->value,
                'sheet' => $sheetData['sheet_name'],
                'total_rows' => $batch->total_rows,
                'imported_rows' => $imported,
                'skipped_rows' => $skipped,
                'failed_rows' => $failed,
            ],
        ]);

        return $batch->fresh(['user', 'errors']);
    }

    /**
     * @param  array<string, string|null>  $columnMapping
     */
    private function assertSafeMapping(array $columnMapping): void
    {
        foreach ($columnMapping as $targetField => $excelHeader) {
            if (! is_string($excelHeader) || trim($excelHeader) === '') {
                continue;
            }

            if ($this->schemaRegistry->isSensitiveCredentialHeader($excelHeader)) {
                throw ValidationException::withMessages([
                    'column_mapping' => "Kolom \"{$excelHeader}\" yang dipetakan ke \"{$targetField}\" terindikasi berisi kredensial sensitif dan dilarang diimport.",
                ]);
            }
        }
    }

    /**
     * @param  array<string, string>  $rawRow
     * @param  array<string, string|null>  $columnMapping
     * @return array<string, string>
     */
    private function extractMappedRow(ImportEntityType $entityType, array $rawRow, array $columnMapping): array
    {
        $fields = array_keys($this->schemaRegistry->fieldsFor($entityType));
        $result = [];

        foreach ($fields as $field) {
            $header = $columnMapping[$field] ?? null;

            if (is_string($header) && $header !== '' && array_key_exists($header, $rawRow)) {
                $result[$field] = trim((string) $rawRow[$header]);
            } else {
                $result[$field] = '';
            }
        }

        return $result;
    }

    /**
     * @return array<string, array<string, true>>
     */
    private function initSeenTracker(): array
    {
        return [
            'area_codes' => [],
            'olt_codes' => [],
            'pon_keys' => [],
            'odp_codes' => [],
            'customer_identities' => [],
            'onu_serials' => [],
            'port_assignments' => [],
        ];
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, array<string, true>>  $seen
     * @return array{ok: bool, prepared?: array<string, mixed>, error_type?: string, field_name?: string, message?: string}
     */
    private function validateRow(ImportEntityType $entityType, array $row, array &$seen): array
    {
        return match ($entityType) {
            ImportEntityType::Areas => $this->validateAreaRow($row, $seen),
            ImportEntityType::Olts => $this->validateOltRow($row, $seen),
            ImportEntityType::Pons => $this->validatePonRow($row, $seen),
            ImportEntityType::Odps => $this->validateOdpRow($row, $seen),
            ImportEntityType::Customers => $this->validateCustomerRow($row, $seen),
        };
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, array<string, true>>  $seen
     * @return array{ok: bool, prepared?: array<string, mixed>, error_type?: string, field_name?: string, message?: string}
     */
    private function validateAreaRow(array $row, array &$seen): array
    {
        $code = strtoupper($row['code'] ?? '');
        $name = $row['name'] ?? '';

        if ($code === '') {
            return $this->error('validation', 'code', 'Kode wilayah wajib diisi.');
        }

        if (mb_strlen($code) > 32) {
            return $this->error('validation', 'code', 'Kode wilayah maksimal 32 karakter.');
        }

        if ($name === '') {
            return $this->error('validation', 'name', 'Nama wilayah wajib diisi.');
        }

        if (mb_strlen($name) > 120) {
            return $this->error('validation', 'name', 'Nama wilayah maksimal 120 karakter.');
        }

        $isActive = $this->parseBooleanFlag($row['is_active'] ?? '', true);
        if ($isActive === null) {
            return $this->error('validation', 'is_active', 'Nilai status aktif tidak valid (gunakan aktif/nonaktif atau 1/0).');
        }

        if (isset($seen['area_codes'][$code]) || Area::query()->where('code', $code)->exists()) {
            return $this->error('duplicate', 'code', "Duplikat: kode wilayah \"{$code}\" sudah ada.");
        }

        $seen['area_codes'][$code] = true;

        return [
            'ok' => true,
            'prepared' => [
                'code' => $code,
                'name' => $name,
                'description' => $this->nullableString($row['description'] ?? ''),
                'is_active' => $isActive,
            ],
        ];
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, array<string, true>>  $seen
     * @return array{ok: bool, prepared?: array<string, mixed>, error_type?: string, field_name?: string, message?: string}
     */
    private function validateOltRow(array $row, array &$seen): array
    {
        $areaRef = $row['area_code'] ?? '';
        $code = strtoupper($row['code'] ?? '');
        $name = $row['name'] ?? '';

        if ($areaRef === '') {
            return $this->error('validation', 'area_code', 'Kode wilayah induk wajib diisi.');
        }

        $area = $this->resolveArea($areaRef);
        if (! $area) {
            return $this->error('validation', 'area_code', "Wilayah \"{$areaRef}\" tidak ditemukan di database.");
        }

        if ($code === '') {
            return $this->error('validation', 'code', 'Kode OLT wajib diisi.');
        }

        if (mb_strlen($code) > 64) {
            return $this->error('validation', 'code', 'Kode OLT maksimal 64 karakter.');
        }

        if ($name === '') {
            return $this->error('validation', 'name', 'Nama OLT wajib diisi.');
        }

        if (mb_strlen($name) > 150) {
            return $this->error('validation', 'name', 'Nama OLT maksimal 150 karakter.');
        }

        $ip = $this->nullableString($row['ip_address'] ?? '');
        if ($ip !== null && filter_var($ip, FILTER_VALIDATE_IP) === false) {
            return $this->error('validation', 'ip_address', "Format IP address \"{$ip}\" tidak valid.");
        }

        $coords = $this->resolveCoordinates($row);
        if (! $coords['ok']) {
            return $coords;
        }

        $isActive = $this->parseBooleanFlag($row['is_active'] ?? '', true);
        if ($isActive === null) {
            return $this->error('validation', 'is_active', 'Nilai status aktif OLT tidak valid (gunakan aktif/nonaktif atau 1/0).');
        }

        if (isset($seen['olt_codes'][$code]) || Olt::query()->where('code', $code)->exists()) {
            return $this->error('duplicate', 'code', "Duplikat: kode OLT \"{$code}\" sudah terdaftar.");
        }

        $seen['olt_codes'][$code] = true;

        return [
            'ok' => true,
            'prepared' => [
                'area_id' => $area->id,
                'code' => $code,
                'name' => $name,
                'brand' => $this->nullableString($row['brand'] ?? ''),
                'model' => $this->nullableString($row['model'] ?? ''),
                'ip_address' => $ip,
                'address' => $this->nullableString($row['address'] ?? ''),
                'latitude' => $coords['latitude'],
                'longitude' => $coords['longitude'],
                'description' => $this->nullableString($row['description'] ?? ''),
                'is_active' => $isActive,
            ],
        ];
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, array<string, true>>  $seen
     * @return array{ok: bool, prepared?: array<string, mixed>, error_type?: string, field_name?: string, message?: string}
     */
    private function validatePonRow(array $row, array &$seen): array
    {
        $oltRef = $row['olt_code'] ?? '';
        $ponNumber = trim($row['pon_number'] ?? '');

        if ($oltRef === '') {
            return $this->error('validation', 'olt_code', 'Kode OLT induk wajib diisi.');
        }

        $olt = $this->resolveOlt($oltRef);
        if (! $olt) {
            return $this->error('validation', 'olt_code', "OLT \"{$oltRef}\" tidak ditemukan di database.");
        }

        if ($ponNumber === '') {
            return $this->error('validation', 'pon_number', 'Nomor PON wajib diisi.');
        }

        if (mb_strlen($ponNumber) > 32) {
            return $this->error('validation', 'pon_number', 'Nomor PON maksimal 32 karakter.');
        }

        $isActive = $this->parseBooleanFlag($row['is_active'] ?? '', true);
        if ($isActive === null) {
            return $this->error('validation', 'is_active', 'Nilai status aktif PON tidak valid.');
        }

        $compositeKey = $olt->id.'::'.strtolower($ponNumber);
        if (isset($seen['pon_keys'][$compositeKey]) || Pon::query()->where('olt_id', $olt->id)->where('pon_number', $ponNumber)->exists()) {
            return $this->error('duplicate', 'pon_number', "Duplikat: nomor PON \"{$ponNumber}\" sudah terdaftar pada OLT \"{$olt->code}\".");
        }

        $seen['pon_keys'][$compositeKey] = true;

        return [
            'ok' => true,
            'prepared' => [
                'olt_id' => $olt->id,
                'pon_number' => $ponNumber,
                'label' => $this->nullableString($row['label'] ?? ''),
                'description' => $this->nullableString($row['description'] ?? ''),
                'is_active' => $isActive,
            ],
        ];
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, array<string, true>>  $seen
     * @return array{ok: bool, prepared?: array<string, mixed>, error_type?: string, field_name?: string, message?: string}
     */
    private function validateOdpRow(array $row, array &$seen): array
    {
        $oltRef = $row['olt_code'] ?? '';
        $ponNumber = trim($row['pon_number'] ?? '');
        $code = strtoupper($row['code'] ?? '');
        $name = $row['name'] ?? '';
        $capacityRaw = trim($row['port_capacity'] ?? '');

        if ($oltRef === '') {
            return $this->error('validation', 'olt_code', 'Kode OLT induk wajib diisi.');
        }

        $olt = $this->resolveOlt($oltRef);
        if (! $olt) {
            return $this->error('validation', 'olt_code', "OLT \"{$oltRef}\" tidak ditemukan di database.");
        }

        if ($ponNumber === '') {
            return $this->error('validation', 'pon_number', 'Nomor PON induk wajib diisi.');
        }

        $pon = Pon::query()
            ->where('olt_id', $olt->id)
            ->where('pon_number', $ponNumber)
            ->first();

        if (! $pon) {
            return $this->error('validation', 'pon_number', "PON \"{$ponNumber}\" pada OLT \"{$olt->code}\" tidak ditemukan.");
        }

        if ($code === '') {
            return $this->error('validation', 'code', 'Kode ODP wajib diisi.');
        }

        if (mb_strlen($code) > 64) {
            return $this->error('validation', 'code', 'Kode ODP maksimal 64 karakter.');
        }

        if ($name === '') {
            return $this->error('validation', 'name', 'Nama ODP wajib diisi.');
        }

        if ($capacityRaw === '' || ! ctype_digit($capacityRaw)) {
            return $this->error('validation', 'port_capacity', 'Kapasitas port harus berupa bilangan bulat antara 1 sampai 64.');
        }

        $portCapacity = (int) $capacityRaw;
        if ($portCapacity < 1 || $portCapacity > 64) {
            return $this->error('validation', 'port_capacity', 'Kapasitas port harus antara 1 sampai 64.');
        }

        $status = $this->parseOdpStatus($row['status'] ?? '');
        if ($status === null) {
            return $this->error('validation', 'status', 'Status ODP tidak valid (gunakan: active, maintenance, atau inactive).');
        }

        $coords = $this->resolveCoordinates($row);
        if (! $coords['ok']) {
            return $coords;
        }

        if (isset($seen['odp_codes'][$code]) || Odp::query()->where('code', $code)->exists()) {
            return $this->error('duplicate', 'code', "Duplikat: kode ODP \"{$code}\" sudah terdaftar.");
        }

        $seen['odp_codes'][$code] = true;

        return [
            'ok' => true,
            'prepared' => [
                'pon_id' => $pon->id,
                'code' => $code,
                'name' => $name,
                'port_capacity' => $portCapacity,
                'status' => $status->value,
                'address' => $this->nullableString($row['address'] ?? ''),
                'location_hint' => $this->nullableString($row['location_hint'] ?? ''),
                'latitude' => $coords['latitude'],
                'longitude' => $coords['longitude'],
                'description' => $this->nullableString($row['description'] ?? ''),
            ],
        ];
    }

    /**
     * @param  array<string, string>  $row
     * @param  array<string, array<string, true>>  $seen
     * @return array{ok: bool, prepared?: array<string, mixed>, error_type?: string, field_name?: string, message?: string}
     */
    private function validateCustomerRow(array $row, array &$seen): array
    {
        $name = $row['name'] ?? '';
        $phone = $this->nullableString($row['phone'] ?? '');
        $email = $this->nullableString($row['email'] ?? '');
        $address = $row['address'] ?? '';
        $areaRef = $row['area_code'] ?? '';
        $odpRef = strtoupper(trim($row['odp_code'] ?? ''));
        $portRaw = trim($row['port_number'] ?? '');
        $onuSerial = $this->nullableString($row['onu_serial_number'] ?? '');
        $macAddress = $this->nullableString($row['mac_address'] ?? '');
        $notes = $this->nullableString($row['notes'] ?? '');

        if ($name === '') {
            return $this->error('validation', 'name', 'Nama pelanggan wajib diisi.');
        }

        if (mb_strlen($name) > 150) {
            return $this->error('validation', 'name', 'Nama pelanggan maksimal 150 karakter.');
        }

        if ($address === '') {
            return $this->error('validation', 'address', 'Alamat pemasangan wajib diisi.');
        }

        if ($email !== null && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return $this->error('validation', 'email', "Format email \"{$email}\" tidak valid.");
        }

        $coords = $this->resolveCoordinates($row);
        if (! $coords['ok']) {
            return $coords;
        }

        $installedAt = $this->parseDateValue($row['installed_at'] ?? '');
        if (($row['installed_at'] ?? '') !== '' && $installedAt === null) {
            return $this->error('validation', 'installed_at', 'Format tanggal pemasangan tidak valid (gunakan YYYY-MM-DD).');
        }

        if ($notes !== null && $this->containsSensitiveNotes($notes)) {
            return $this->error('credential', 'notes', 'Kolom catatan terindikasi mengandung kata kunci password/kredensial dan ditolak.');
        }

        if (($odpRef !== '' && $portRaw === '') || ($odpRef === '' && $portRaw !== '')) {
            return $this->error('validation', 'port_number', 'Kode ODP dan Nomor Port harus diisi berpasangan untuk menghubungkan pelanggan.');
        }

        $area = null;
        if ($areaRef !== '') {
            $area = $this->resolveArea($areaRef);
            if (! $area) {
                return $this->error('validation', 'area_code', "Wilayah \"{$areaRef}\" tidak ditemukan di database.");
            }
        }

        $port = null;
        $hasPortTarget = $odpRef !== '' && $portRaw !== '';

        if ($hasPortTarget) {
            if (! ctype_digit($portRaw)) {
                return $this->error('validation', 'port_number', 'Nomor port harus berupa angka bulat.');
            }

            $portNumber = (int) $portRaw;
            $odp = Odp::query()->with('pon.olt')->where('code', $odpRef)->first();
            if (! $odp) {
                return $this->error('validation', 'odp_code', "ODP \"{$odpRef}\" tidak ditemukan di database.");
            }

            if ($area === null) {
                $areaId = $odp->pon?->olt?->area_id;
                $area = $areaId ? Area::query()->find($areaId) : null;
            } elseif ($odp->pon?->olt?->area_id !== $area->id) {
                return $this->error('validation', 'area_code', "ODP \"{$odpRef}\" tidak berada pada wilayah \"{$area->code}\".");
            }

            $port = OdpPort::query()
                ->where('odp_id', $odp->id)
                ->where('port_number', $portNumber)
                ->first();

            if (! $port) {
                return $this->error('validation', 'port_number', "Port {$portNumber} tidak ditemukan pada ODP \"{$odpRef}\".");
            }

            if ($port->status !== OdpPortStatus::Available || Customer::query()->where('odp_port_id', $port->id)->exists()) {
                return $this->error('conflict', 'port_number', "Port {$portNumber} pada ODP \"{$odpRef}\" tidak tersedia (status: {$port->status->label()}).");
            }

            $portKey = $odp->id.'::'.$port->port_number;
            if (isset($seen['port_assignments'][$portKey])) {
                return $this->error('conflict', 'port_number', "Konflik dalam file: Port {$portNumber} pada ODP \"{$odpRef}\" dipakai oleh lebih dari satu baris.");
            }
        }

        if ($area === null) {
            return $this->error('validation', 'area_code', 'Kode wilayah wajib diisi apabila ODP belum ditentukan.');
        }

        $parsedStatus = $this->parseCustomerStatus($row['status'] ?? '', $hasPortTarget);
        if ($parsedStatus === null) {
            return $this->error('validation', 'status', 'Status pelanggan tidak valid (gunakan: active, pending, isolated, inactive).');
        }

        if ($hasPortTarget && $parsedStatus !== CustomerStatus::Active) {
            return $this->error('validation', 'status', 'Pelanggan yang langsung dihubungkan ke port ODP harus berstatus active.');
        }

        $identityKey = $this->buildCustomerIdentityKey($area->id, $name, $phone, $address);
        if (isset($seen['customer_identities'][$identityKey]) || $this->customerIdentityExists($area->id, $name, $phone, $address)) {
            return $this->error('duplicate', 'name', "Duplikat: pelanggan \"{$name}\" pada wilayah \"{$area->code}\" sudah terdaftar.");
        }

        if ($onuSerial !== null) {
            $normalizedOnu = strtoupper($onuSerial);
            if (isset($seen['onu_serials'][$normalizedOnu]) || Customer::query()->where('onu_serial_number', $onuSerial)->exists()) {
                return $this->error('duplicate', 'onu_serial_number', "Duplikat: SN ONU \"{$onuSerial}\" sudah digunakan pelanggan lain.");
            }
            $seen['onu_serials'][$normalizedOnu] = true;
        }

        $seen['customer_identities'][$identityKey] = true;
        if ($port !== null) {
            $seen['port_assignments'][$port->odp_id.'::'.$port->port_number] = true;
        }

        return [
            'ok' => true,
            'prepared' => [
                'area_id' => $area->id,
                'name' => $name,
                'phone' => $phone,
                'email' => $email,
                'address' => $address,
                'latitude' => $coords['latitude'],
                'longitude' => $coords['longitude'],
                'service_package' => $this->nullableString($row['service_package'] ?? ''),
                'status' => $hasPortTarget ? CustomerStatus::Pending->value : $parsedStatus->value,
                'installed_at' => $installedAt,
                'onu_serial_number' => $onuSerial,
                'mac_address' => $macAddress,
                'notes' => $notes,
                'connect_port_id' => $port?->id,
            ],
        ];
    }

    /**
     * @param  array<string, mixed>  $prepared
     */
    private function persistPreparedRow(ImportEntityType $entityType, array $prepared, User $actor, ImportBatch $batch): void
    {
        match ($entityType) {
            ImportEntityType::Areas => $this->networkService->saveArea(null, $prepared, $actor),
            ImportEntityType::Olts => $this->networkService->saveOlt(null, $prepared, $actor),
            ImportEntityType::Pons => $this->networkService->savePon(null, $prepared, $actor),
            ImportEntityType::Odps => $this->odpService->saveOdp(
                null,
                collect($prepared)->except(['port_capacity'])->all(),
                (int) $prepared['port_capacity'],
                $actor,
            ),
            ImportEntityType::Customers => $this->persistCustomerRow($prepared, $actor, $batch),
        };
    }

    /**
     * @param  array<string, mixed>  $prepared
     */
    private function persistCustomerRow(array $prepared, User $actor, ImportBatch $batch): void
    {
        $portId = $prepared['connect_port_id'] ?? null;
        $customerData = collect($prepared)->except(['connect_port_id'])->all();

        $customer = $this->customerService->saveCustomer(null, $customerData, $actor);

        if (is_int($portId)) {
            $port = OdpPort::query()->whereKey($portId)->lockForUpdate()->firstOrFail();

            $this->customerService->connect(
                $customer,
                $port,
                'Import Excel',
                'Koneksi otomatis dari batch import #'.$batch->id,
                $actor,
            );
        }
    }

    /**
     * @param  array<string, string>  $row
     * @return array{ok: bool, latitude?: ?string, longitude?: ?string, error_type?: string, field_name?: string, message?: string}
     */
    private function resolveCoordinates(array $row): array
    {
        $combined = trim($row['coordinates'] ?? '');
        $latRaw = trim($row['latitude'] ?? '');
        $lngRaw = trim($row['longitude'] ?? '');

        if ($combined !== '') {
            try {
                $parsed = CoordinateParser::parse($combined, false);

                return [
                    'ok' => true,
                    'latitude' => $parsed['latitude'],
                    'longitude' => $parsed['longitude'],
                ];
            } catch (ValidationException $e) {
                $msg = collect($e->errors())->flatten()->first() ?? 'Format koordinat tidak valid.';

                return $this->error('validation', 'coordinates', (string) $msg);
            }
        }

        if ($latRaw === '' && $lngRaw === '') {
            return [
                'ok' => true,
                'latitude' => null,
                'longitude' => null,
            ];
        }

        if ($latRaw === '' || $lngRaw === '') {
            return $this->error('validation', 'coordinates', 'Latitude dan longitude harus diisi berpasangan.');
        }

        try {
            $parsed = CoordinateParser::parse("{$latRaw}, {$lngRaw}", false);

            return [
                'ok' => true,
                'latitude' => $parsed['latitude'],
                'longitude' => $parsed['longitude'],
            ];
        } catch (ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? 'Koordinat latitude/longitude tidak valid.';

            return $this->error('validation', 'coordinates', (string) $msg);
        }
    }

    private function resolveArea(string $ref): ?Area
    {
        $clean = trim($ref);
        $upper = strtoupper($clean);

        return Area::query()
            ->where('code', $upper)
            ->orWhereRaw('LOWER(name) = ?', [strtolower($clean)])
            ->first();
    }

    private function resolveOlt(string $ref): ?Olt
    {
        $clean = trim($ref);
        $upper = strtoupper($clean);

        return Olt::query()
            ->where('code', $upper)
            ->orWhereRaw('LOWER(name) = ?', [strtolower($clean)])
            ->first();
    }

    private function customerIdentityExists(int $areaId, string $name, ?string $phone, string $address): bool
    {
        $query = Customer::query()
            ->where('area_id', $areaId)
            ->whereRaw('LOWER(TRIM(name)) = ?', [strtolower(trim($name))]);

        if ($phone !== null) {
            return $query->whereRaw('TRIM(phone) = ?', [trim($phone)])->exists();
        }

        return $query->whereRaw('LOWER(TRIM(address)) = ?', [strtolower(trim($address))])->exists();
    }

    private function buildCustomerIdentityKey(int $areaId, string $name, ?string $phone, string $address): string
    {
        $namePart = strtolower(trim($name));

        if ($phone !== null) {
            return "{$areaId}::{$namePart}::phone::".strtolower(trim($phone));
        }

        return "{$areaId}::{$namePart}::addr::".strtolower(trim($address));
    }

    private function parseBooleanFlag(string $value, bool $default): ?bool
    {
        $norm = strtolower(trim($value));

        if ($norm === '') {
            return $default;
        }

        return match ($norm) {
            '1', 'true', 'yes', 'ya', 'aktif', 'active' => true,
            '0', 'false', 'no', 'tidak', 'nonaktif', 'inactive' => false,
            default => null,
        };
    }

    private function parseOdpStatus(string $value): ?OdpStatus
    {
        $norm = strtolower(trim($value));

        if ($norm === '' || $norm === 'aktif') {
            return OdpStatus::Active;
        }

        if ($norm === 'nonaktif') {
            return OdpStatus::Inactive;
        }

        return OdpStatus::tryFrom($norm);
    }

    private function parseCustomerStatus(string $value, bool $hasPortTarget): ?CustomerStatus
    {
        $norm = strtolower(trim($value));

        if ($norm === '') {
            return $hasPortTarget ? CustomerStatus::Active : CustomerStatus::Pending;
        }

        return match ($norm) {
            'aktif' => CustomerStatus::Active,
            'terisolir' => CustomerStatus::Isolated,
            'nonaktif' => CustomerStatus::Inactive,
            'menunggu', 'menunggu pemasangan' => CustomerStatus::Pending,
            default => CustomerStatus::tryFrom($norm),
        };
    }

    private function parseDateValue(string $value): ?string
    {
        $clean = trim($value);
        if ($clean === '') {
            return null;
        }

        if (is_numeric($clean) && (float) $clean >= 25000 && (float) $clean <= 80000) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $clean)->format('Y-m-d');
            } catch (Throwable) {
                return null;
            }
        }

        try {
            return CarbonImmutable::parse($clean)->format('Y-m-d');
        } catch (Throwable) {
            return null;
        }
    }

    private function containsSensitiveNotes(string $notes): bool
    {
        $lower = strtolower($notes);

        foreach (['superadmin', 'password mikrotik', 'default pabrik'] as $keyword) {
            if (str_contains($lower, $keyword)) {
                return true;
            }
        }

        return false;
    }

    private function nullableString(string $value): ?string
    {
        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    /**
     * @return array{ok: false, error_type: string, field_name: string, message: string}
     */
    private function error(string $errorType, string $fieldName, string $message): array
    {
        return [
            'ok' => false,
            'error_type' => $errorType,
            'field_name' => $fieldName,
            'message' => $message,
        ];
    }
}

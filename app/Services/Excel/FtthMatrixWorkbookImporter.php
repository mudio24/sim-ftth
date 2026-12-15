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
use App\Services\OpticalPowerService;
use App\Support\CoordinateParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class FtthMatrixWorkbookImporter
{
    /**
     * Definisi konsolidasi sheet OLT ke Area & OLT fisik (tidak memisahkan 1 OLT fisik yang dibagi per PON sheet).
     *
     * @var array<string, array{
     *     area_code: string,
     *     area_name: string,
     *     olt_code: string,
     *     olt_name: string,
     *     brand: ?string,
     *     model: ?string,
     *     ip_address: ?string
     * }>
     */
    private const SHEET_TO_INFRA = [
        'PONBAL HSGQ' => [
            'area_code' => 'PNB',
            'area_name' => 'Pondok Bali',
            'olt_code' => 'OLT-PNB-HSGQ',
            'olt_name' => 'OLT Ponbal HSGQ',
            'brand' => 'HSGQ',
            'model' => null,
            'ip_address' => null,
        ],
        'PONBAL HIOSO' => [
            'area_code' => 'PNB',
            'area_name' => 'Pondok Bali',
            'olt_code' => 'OLT-PNB-HIOSO',
            'olt_name' => 'OLT Ponbal Hioso',
            'brand' => 'HIOSO',
            'model' => null,
            'ip_address' => '192.168.89.104',
        ],
        'PONBAL GPON' => [
            'area_code' => 'PNB',
            'area_name' => 'Pondok Bali',
            'olt_code' => 'OLT-PNB-GPON',
            'olt_name' => 'OLT Ponbal HSGQ GPON',
            'brand' => 'HSGQ',
            'model' => 'GPON',
            'ip_address' => null,
        ],
        'RANCADAKA OLT 1' => [
            'area_code' => 'RCD',
            'area_name' => 'Rancadaka',
            'olt_code' => 'OLT-RCD-01',
            'olt_name' => 'OLT Rancadaka 1 Hioso Lama',
            'brand' => 'HIOSO',
            'model' => null,
            'ip_address' => null,
        ],
        'SARMAJA OLT 2' => [
            'area_code' => 'SRM',
            'area_name' => 'Sarmaja',
            'olt_code' => 'OLT-SRM-02',
            'olt_name' => 'OLT Sarmaja 2 Hioso Baru',
            'brand' => 'HIOSO',
            'model' => null,
            'ip_address' => null,
        ],
        'KALIMUKTI' => [
            'area_code' => 'KLM',
            'area_name' => 'Kalimukti-Pangarengan',
            'olt_code' => 'OLT-KLM-HSGQ',
            'olt_name' => 'OLT Kalimukti HSGQ',
            'brand' => 'HSGQ',
            'model' => null,
            'ip_address' => null,
        ],
        'PMK G1 PON 1 - 8' => [
            'area_code' => 'PMK',
            'area_name' => 'Pamanukan',
            'olt_code' => 'OLT-PMK-G1',
            'olt_name' => 'OLT Pamanukan ZTE G1 Slot 1',
            'brand' => 'ZTE',
            'model' => 'GTGH 16',
            'ip_address' => null,
        ],
        'PMK G1 PON 9-16' => [
            'area_code' => 'PMK',
            'area_name' => 'Pamanukan',
            'olt_code' => 'OLT-PMK-G1',
            'olt_name' => 'OLT Pamanukan ZTE G1 Slot 1',
            'brand' => 'ZTE',
            'model' => 'GTGH 16',
            'ip_address' => null,
        ],
        'PMK G2 PON 1-8' => [
            'area_code' => 'PMK',
            'area_name' => 'Pamanukan',
            'olt_code' => 'OLT-PMK-G2',
            'olt_name' => 'OLT Pamanukan ZTE G2 Slot 2',
            'brand' => 'ZTE',
            'model' => 'GTGO 8',
            'ip_address' => null,
        ],
        'PUSAKA G1 PON 1-8' => [
            'area_code' => 'PSK',
            'area_name' => 'Pusaka',
            'olt_code' => 'OLT-PSK-G1',
            'olt_name' => 'OLT Pusaka ZTE G1',
            'brand' => 'ZTE',
            'model' => 'GTGH',
            'ip_address' => null,
        ],
        'PUSAKA G1 PON 9-16' => [
            'area_code' => 'PSK',
            'area_name' => 'Pusaka',
            'olt_code' => 'OLT-PSK-G1',
            'olt_name' => 'OLT Pusaka ZTE G1',
            'brand' => 'ZTE',
            'model' => 'GTGH',
            'ip_address' => null,
        ],
        'HSGQ BONDAN 2 IJAL' => [
            'area_code' => 'BND',
            'area_name' => 'Bondan 2',
            'olt_code' => 'OLT-BND-HSGQ',
            'olt_name' => 'OLT Bondan 2 HSGQ GPON',
            'brand' => 'HSGQ',
            'model' => 'GPON',
            'ip_address' => null,
        ],
    ];

    public function __construct(
        private readonly NetworkInfrastructureService $networkService,
        private readonly OdpService $odpService,
        private readonly CustomerConnectionService $customerService,
        private readonly OpticalPowerService $opticalService,
    ) {}

    /**
     * Parse workbook matrix FTTH dan entri ke database (atau dry-run untuk audit hasil).
     *
     * @return array<string, mixed>
     */
    public function import(string $filePath, User $actor, bool $dryRun = false): array
    {
        $spreadsheet = IOFactory::load($filePath);

        $stats = [
            'areas_created' => 0,
            'olts_created' => 0,
            'pons_created' => 0,
            'odps_created' => 0,
            'odps_with_splitter' => 0,
            'ports_created' => 0,
            'customers_imported' => 0,
            'optical_records' => 0,
            'skipped_errors' => 0,
            'errors' => [],
        ];

        try {
            $areaDescs = $this->extractAreaDescriptionsFromAlamat($spreadsheet->getSheetByName('ALAMAT'));

            $areasByCode = [];
            $oltsByCode = [];
            $ponsByKey = [];
            $seenOlts = [];
            $seenPons = [];
            $seenMacs = Customer::query()
                ->whereNotNull('mac_address')
                ->pluck('mac_address')
                ->mapWithKeys(static fn (string $mac): array => [strtoupper(str_replace('-', ':', trim($mac))) => true])
                ->all();

            // 1. Ensure areas from ALAMAT + matrix OLTs (so partial workbooks without ALAMAT still resolve parent areas)
            $defaultAreas = [
                'PMK' => ['name' => 'Pamanukan', 'description' => null],
                'PSK' => ['name' => 'Pusaka', 'description' => null],
                'PNB' => ['name' => 'Pondok Bali', 'description' => null],
                'RCD' => ['name' => 'Rancadaka', 'description' => null],
                'SRM' => ['name' => 'Sarmaja', 'description' => null],
                'KLM' => ['name' => 'Kalimukti-Pangarengan', 'description' => null],
                'BND' => ['name' => 'Bondan 2', 'description' => null],
            ];
            $areaSeeds = array_merge($defaultAreas, $areaDescs);

            foreach ($areaSeeds as $code => $meta) {
                $existingArea = Area::query()->where('code', $code)->first();
                if (! $existingArea && ! $dryRun) {
                    $existingArea = $this->networkService->saveArea(null, [
                        'code' => $code,
                        'name' => $meta['name'],
                        'description' => $meta['description'],
                        'is_active' => true,
                    ], $actor);
                    $stats['areas_created']++;
                } elseif (! $existingArea) {
                    $stats['areas_created']++;
                }

                if ($existingArea) {
                    $areasByCode[$code] = $existingArea;
                }
            }

            $odpSeqPerPon = [];

            // 2. Process all 12 OLT matrix sheets
            foreach (self::SHEET_TO_INFRA as $sheetName => $infra) {
                $ws = $spreadsheet->getSheetByName($sheetName);
                if (! $ws) {
                    continue;
                }

                $area = $areasByCode[$infra['area_code']] ?? Area::query()->where('code', $infra['area_code'])->first();
                $olt = $oltsByCode[$infra['olt_code']] ?? Olt::query()->where('code', $infra['olt_code'])->first();

                if (! $olt && ! isset($seenOlts[$infra['olt_code']])) {
                    if (! $dryRun && $area) {
                        $olt = $this->networkService->saveOlt(null, [
                            'area_id' => $area->id,
                            'code' => $infra['olt_code'],
                            'name' => $infra['olt_name'],
                            'brand' => $infra['brand'],
                            'model' => $infra['model'],
                            'ip_address' => $infra['ip_address'],
                            'address' => null,
                            'latitude' => null,
                            'longitude' => null,
                            'description' => 'Diimport dari workbook DATA PELANGGAN FTTH.xlsx',
                            'is_active' => true,
                        ], $actor);
                    }
                    $seenOlts[$infra['olt_code']] = true;
                    $stats['olts_created']++;
                }

                if ($olt) {
                    $oltsByCode[$infra['olt_code']] = $olt;
                }

                $ponMap = $this->detectPonColumns($ws, $sheetName);
                $summaryPortsByPonAndIndex = $this->extractSummaryCapacities($ws);
                $ponDusunLabels = $this->extractPonLabels($ws);

                $blocks = $this->extractOdpBlocks($ws, $sheetName, $ponMap);

                foreach ($blocks as $block) {
                    $ponNum = $block['pon_number'];
                    $ponKey = $infra['olt_code'].'::'.$ponNum;
                    $ponSeq = ($odpSeqPerPon[$ponKey] ?? 0) + 1;
                    $odpSeqPerPon[$ponKey] = $ponSeq;

                    $pon = $ponsByKey[$ponKey] ?? ($olt ? Pon::query()->where('olt_id', $olt->id)->where('pon_number', $ponNum)->first() : null);

                    if (! $pon && ! isset($seenPons[$ponKey])) {
                        $ponLabel = $ponDusunLabels[$ponNum] ?? ("PON {$ponNum}");
                        if (! $dryRun && $olt) {
                            $pon = $this->networkService->savePon(null, [
                                'olt_id' => $olt->id,
                                'pon_number' => $ponNum,
                                'label' => $ponLabel,
                                'sfp_type' => null,
                                'sfp_tx_power_dbm' => null,
                                'description' => null,
                                'is_active' => true,
                            ], $actor);
                        }
                        $seenPons[$ponKey] = true;
                        $stats['pons_created']++;
                    }

                    if ($pon) {
                        $ponsByKey[$ponKey] = $pon;
                    }

                    $summaryCap = $summaryPortsByPonAndIndex[$ponNum][$ponSeq] ?? null;
                    $actualSlots = count($block['rows']);
                    $filledCustomerCount = count(array_filter(
                        $block['rows'],
                        static fn (array $r): bool => $r['customer_name'] !== ''
                    ));

                    $portCapacity = max($actualSlots, $summaryCap ?? 0, 1);
                    $isOverCapacity = ($summaryCap !== null && ($filledCustomerCount > $summaryCap || $actualSlots > $summaryCap))
                        || stripos($block['raw_header'], 'ODC') !== false;

                    $odpCode = sprintf('%s-P%d-ODP%02d', $infra['olt_code'], $ponNum, $ponSeq);
                    $odpName = $block['location_hint'] !== null
                        ? sprintf('ODP %d PON %d — %s', $ponSeq, $ponNum, $block['location_hint'])
                        : sprintf('ODP %d PON %d (%s)', $ponSeq, $ponNum, $block['raw_header']);

                    $odp = Odp::query()->where('code', $odpCode)->first();
                    $odpInPower = $this->medianDbm(array_column($block['rows'], 'odp_in_dbm'));
                    $odpOutPower = $this->medianDbm(array_column($block['rows'], 'odp_out_dbm'));

                    if (! $odp) {
                        if ($isOverCapacity) {
                            $stats['odps_with_splitter']++;
                        }

                        if (! $dryRun && $pon) {
                            $odp = $this->odpService->saveOdp(null, [
                                'pon_id' => $pon->id,
                                'name' => mb_substr($odpName, 0, 250),
                                'code' => $odpCode,
                                'address' => null,
                                'location_hint' => $block['location_hint'],
                                'latitude' => null,
                                'longitude' => null,
                                'status' => OdpStatus::Active->value,
                                'in_power_dbm' => $odpInPower,
                                'out_power_dbm' => $odpOutPower,
                                'has_additional_splitter' => $isOverCapacity,
                                'additional_splitter_ratio' => $isOverCapacity ? 'Lainnya' : null,
                                'additional_splitter_notes' => $isOverCapacity
                                    ? sprintf('Terindikasi splitter tambahan / ekspansi dari Excel (%d slot aktual pada ODP dasar %d port)', $actualSlots, $summaryCap ?? $actualSlots)
                                    : null,
                                'description' => "Sumber sheet: {$sheetName} ({$block['raw_header']})",
                            ], $portCapacity, $actor);
                        }
                        $stats['odps_created']++;
                        $stats['ports_created'] += $portCapacity;
                    }

                    // 3. Process customer rows inside this ODP block
                    foreach ($block['rows'] as $row) {
                        if ($row['customer_name'] === '') {
                            continue;
                        }

                        if ($row['mac_address'] !== null) {
                            if (isset($seenMacs[$row['mac_address']])) {
                                $stats['skipped_errors']++;
                                $stats['errors'][] = [
                                    'row_number' => $row['excel_row'],
                                    'field_name' => 'mac_address',
                                    'error_type' => 'duplicate',
                                    'error_message' => "Duplikat MAC Address \"{$row['mac_address']}\" untuk pelanggan \"{$row['customer_name']}\" pada {$sheetName} ({$odpCode} Port {$row['port_number']}).",
                                    'row_data' => [
                                        'sheet' => $sheetName,
                                        'odp_code' => $odpCode,
                                        'port' => $row['port_number'],
                                        'nama_pelanggan' => $row['customer_name'],
                                        'mac_address' => $row['mac_address'],
                                    ],
                                ];

                                continue;
                            }
                            $seenMacs[$row['mac_address']] = true;
                        }

                        if ($dryRun) {
                            $stats['customers_imported']++;
                            if ($row['customer_rx_dbm'] !== null || $row['odp_in_dbm'] !== null || $row['odp_out_dbm'] !== null) {
                                $stats['optical_records']++;
                            }

                            continue;
                        }

                        if (! $odp || ! $area) {
                            continue;
                        }

                        try {
                            DB::transaction(function () use ($row, $area, $odp, $pon, $actor, &$stats): void {
                                $port = OdpPort::query()
                                    ->where('odp_id', $odp->id)
                                    ->where('port_number', $row['port_number'])
                                    ->lockForUpdate()
                                    ->first();

                                if (! $port || $port->status !== OdpPortStatus::Available || Customer::query()->where('odp_port_id', $port->id)->exists()) {
                                    throw ValidationException::withMessages([
                                        'port' => "Port {$row['port_number']} pada ODP {$odp->code} sudah terpakai.",
                                    ]);
                                }

                                $customer = $this->customerService->saveCustomer(null, [
                                    'area_id' => $area->id,
                                    'name' => $row['customer_name'],
                                    'phone' => null,
                                    'email' => null,
                                    'address' => null,
                                    'latitude' => $row['latitude'],
                                    'longitude' => $row['longitude'],
                                    'service_package' => null,
                                    'status' => CustomerStatus::Pending->value,
                                    'installed_at' => null,
                                    'onu_serial_number' => null,
                                    'onu_type' => $row['onu_type'],
                                    'rx_power_dbm' => $row['customer_rx_dbm'],
                                    'mac_address' => $row['mac_address'],
                                    'notes' => $row['notes'],
                                ], $actor);

                                $this->customerService->connect(
                                    $customer,
                                    $port,
                                    'Import Excel Data FTTH',
                                    "Otomatis dari sheet {$row['sheet']} ({$odp->code} Port {$port->port_number})",
                                    $actor,
                                );

                                if (
                                    $row['customer_rx_dbm'] !== null ||
                                    $row['odp_in_dbm'] !== null ||
                                    $row['odp_out_dbm'] !== null ||
                                    $row['onu_type'] !== null
                                ) {
                                    $this->opticalService->recordMeasurement([
                                        'pon_id' => $pon->id,
                                        'odp_id' => $odp->id,
                                        'odp_port_id' => $port->id,
                                        'customer_id' => $customer->id,
                                        'odp_in_dbm' => $row['odp_in_dbm'],
                                        'odp_out_dbm' => $row['odp_out_dbm'],
                                        'customer_rx_dbm' => $row['customer_rx_dbm'],
                                        'onu_type' => $row['onu_type'],
                                        'source' => 'excel_import',
                                        'notes' => $row['optical_note'],
                                    ], $actor, false);

                                    $stats['optical_records']++;
                                }

                                $stats['customers_imported']++;
                            });
                        } catch (Throwable $e) {
                            $stats['skipped_errors']++;
                            $stats['errors'][] = [
                                'row_number' => $row['excel_row'],
                                'field_name' => 'port_number',
                                'error_type' => 'conflict',
                                'error_message' => $e->getMessage(),
                                'row_data' => [
                                    'sheet' => $sheetName,
                                    'odp_code' => $odpCode,
                                    'port' => $row['port_number'],
                                    'nama_pelanggan' => $row['customer_name'],
                                ],
                            ];
                        }
                    }
                }
            }

            // 4. Process sheet RINCIK (loose pending customers)
            $rincikSheet = $spreadsheet->getSheetByName('RINCIK');
            if ($rincikSheet) {
                $pusakaArea = $areasByCode['PSK'] ?? Area::query()->where('code', 'PSK')->first();
                for ($r = 1; $r <= $rincikSheet->getHighestRow(); $r++) {
                    $name = trim((string) ($rincikSheet->getCell('A'.$r)->getValue() ?? ''));
                    if ($name === '') {
                        continue;
                    }

                    $maps = trim((string) ($rincikSheet->getCell('B'.$r)->getValue() ?? ''));
                    $desa = trim((string) ($rincikSheet->getCell('C'.$r)->getValue() ?? ''));
                    $noteParts = array_filter([
                        $desa !== '' ? "Desa/Lokasi: {$desa}" : null,
                        $maps !== '' ? "Link Google Maps: {$maps}" : null,
                        'Sumber: Sheet RINCIK',
                    ]);

                    $already = $pusakaArea && Customer::query()
                        ->where('area_id', $pusakaArea->id)
                        ->where('name', $name)
                        ->exists();

                    if ($already) {
                        continue;
                    }

                    if (! $dryRun && $pusakaArea) {
                        $this->customerService->saveCustomer(null, [
                            'area_id' => $pusakaArea->id,
                            'name' => $name,
                            'phone' => null,
                            'email' => null,
                            'address' => null,
                            'latitude' => null,
                            'longitude' => null,
                            'service_package' => null,
                            'status' => CustomerStatus::Pending->value,
                            'installed_at' => null,
                            'onu_serial_number' => null,
                            'onu_type' => null,
                            'rx_power_dbm' => null,
                            'mac_address' => null,
                            'notes' => implode(' | ', $noteParts),
                        ], $actor);
                    }

                    $stats['customers_imported']++;
                }
            }

            // 5. Record ImportBatch & ImportError audit logs when executing
            if (! $dryRun) {
                $batch = ImportBatch::query()->create([
                    'user_id' => $actor->id,
                    'entity_type' => ImportEntityType::Customers,
                    'status' => $stats['skipped_errors'] > 0
                        ? ImportBatchStatus::CompletedWithErrors
                        : ImportBatchStatus::Completed,
                    'original_filename' => basename($filePath),
                    'stored_path' => $filePath,
                    'selected_sheet' => 'FULL MATRIX (16 SHEETS)',
                    'column_mapping' => ['mode' => 'ftth_matrix_importer'],
                    'duplicate_strategy' => 'reject',
                    'total_rows' => $stats['customers_imported'] + $stats['skipped_errors'],
                    'valid_rows' => $stats['customers_imported'],
                    'imported_rows' => $stats['customers_imported'],
                    'skipped_rows' => $stats['skipped_errors'],
                    'failed_rows' => 0,
                    'summary' => collect($stats)->except('errors')->all(),
                    'started_at' => now(),
                    'finished_at' => now(),
                ]);

                foreach ($stats['errors'] as $error) {
                    ImportError::query()->create([
                        'import_batch_id' => $batch->id,
                        'row_number' => $error['row_number'],
                        'field_name' => $error['field_name'],
                        'error_type' => $error['error_type'],
                        'error_message' => $error['error_message'],
                        'row_data' => $error['row_data'],
                    ]);
                }

                ActivityLog::query()->create([
                    'user_id' => $actor->id,
                    'action' => 'import.executed',
                    'subject_type' => ImportBatch::class,
                    'subject_id' => $batch->id,
                    'description' => sprintf(
                        'Import matrix "%s": %d wilayah, %d OLT, %d PON, %d ODP, %d pelanggan (%d error/duplikat dilewati). Kredensial ODP FULL diblokir.',
                        basename($filePath),
                        $stats['areas_created'],
                        $stats['olts_created'],
                        $stats['pons_created'],
                        $stats['odps_created'],
                        $stats['customers_imported'],
                        $stats['skipped_errors'],
                    ),
                    'properties' => collect($stats)->except('errors')->all(),
                ]);

                $stats['batch_id'] = $batch->id;
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        return $stats;
    }

    /**
     * @return array<string, array{name: string, description: string}>
     */
    private function extractAreaDescriptionsFromAlamat(?Worksheet $ws): array
    {
        if (! $ws) {
            return [];
        }

        $labelMap = [
            'PAMANUKAN' => ['code' => 'PMK', 'name' => 'Pamanukan'],
            'PUSAKA' => ['code' => 'PSK', 'name' => 'Pusaka'],
            'PONBAL' => ['code' => 'PNB', 'name' => 'Pondok Bali'],
            'PATROL' => ['code' => 'PTR', 'name' => 'Patrol'],
        ];

        $groupedDesas = [];

        for ($r = 4; $r <= $ws->getHighestRow(); $r++) {
            $label = strtoupper(trim((string) ($ws->getCell('D'.$r)->getValue() ?? '')));
            $kec = trim((string) ($ws->getCell('E'.$r)->getValue() ?? ''));
            $desa = trim((string) ($ws->getCell('F'.$r)->getValue() ?? ''));

            if (! isset($labelMap[$label]) || $desa === '') {
                continue;
            }

            $code = $labelMap[$label]['code'];
            $groupedDesas[$code][] = $kec !== '' ? "{$desa} ({$kec})" : $desa;
        }

        $result = [];
        foreach ($labelMap as $meta) {
            $code = $meta['code'];
            $desas = array_unique($groupedDesas[$code] ?? []);
            $result[$code] = [
                'name' => $meta['name'],
                'description' => $desas !== [] ? 'Cakupan desa: '.implode(', ', $desas) : null,
            ];
        }

        return $result;
    }

    /**
     * Map starting column index of each PON group in the sheet's lower matrix.
     *
     * @return array<int, int> [colIndex => ponNumber]
     */
    private function detectPonColumns(Worksheet $ws, string $sheetName): array
    {
        if ($sheetName === 'HSGQ BONDAN 2 IJAL') {
            return [9 => 1];
        }

        $hc = Coordinate::columnIndexFromString($ws->getHighestColumn());
        $map = [];

        // Scan row 16..19 for PON / GPON PORT headers
        for ($r = 16; $r <= 20; $r++) {
            for ($c = 1; $c <= $hc; $c++) {
                $v = trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c).$r)->getValue() ?? ''));
                if ($v === '' || preg_match('/^OD[PC]/i', $v)) {
                    continue;
                }
                if (preg_match('/(?:GPON\s*PORT|PON)\s*(\d+)/i', $v, $m)) {
                    $ponNum = (int) $m[1];
                    $normCol = $this->snapToBlockStartColumn($ws, $c);
                    $map[$normCol] = $ponNum;
                }
            }
        }

        // Fill any missing column groups from top summary PON headers (row 3..6)
        for ($r = 3; $r <= 6; $r++) {
            for ($c = 1; $c <= $hc; $c++) {
                $v = trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c).$r)->getValue() ?? ''));
                if (preg_match('/^PON\s*(\d+)$/i', $v, $m)) {
                    $ponNum = (int) $m[1];
                    $normCol = $this->snapToBlockStartColumn($ws, max(1, $c - 1));
                    if (! isset($map[$normCol])) {
                        $map[$normCol] = $ponNum;
                    }
                }
            }
        }

        ksort($map);

        return $map;
    }

    private function snapToBlockStartColumn(Worksheet $ws, int $approxCol): int
    {
        foreach ([0, -1, 1] as $offset) {
            $col = $approxCol + $offset;
            if ($col < 1) {
                continue;
            }
            $colLetter = Coordinate::stringFromColumnIndex($col);
            foreach ([17, 19, 20, 21] as $checkRow) {
                $val = strtoupper(trim((string) ($ws->getCell($colLetter.$checkRow)->getValue() ?? '')));
                if ($val === 'PORT') {
                    return $col;
                }
            }
        }

        return $approxCol;
    }

    /**
     * @return array<int, string> [ponNumber => label]
     */
    private function extractPonLabels(Worksheet $ws): array
    {
        $hc = Coordinate::columnIndexFromString($ws->getHighestColumn());
        $labels = [];

        for ($c = 1; $c <= $hc; $c++) {
            $col = Coordinate::stringFromColumnIndex($c);
            $r4 = trim((string) ($ws->getCell($col.'4')->getValue() ?? ''));
            if (preg_match('/^PON\s*(\d+)$/i', $r4, $m)) {
                $ponNum = (int) $m[1];
                $l1 = trim((string) ($ws->getCell($col.'2')->getValue() ?? ''));
                $l2 = trim((string) ($ws->getCell($col.'3')->getValue() ?? ''));
                $joined = implode(' / ', array_filter([$l1, $l2], static fn (string $s): bool => $s !== '' && strtoupper($s) !== 'JUMLAH'));
                if ($joined !== '') {
                    $labels[$ponNum] = $joined;
                }
            }
        }

        return $labels;
    }

    /**
     * @return array<int, array<int, int>> [ponNumber => [odpSeq => portCount]]
     */
    private function extractSummaryCapacities(Worksheet $ws): array
    {
        $hc = Coordinate::columnIndexFromString($ws->getHighestColumn());
        $result = [];

        for ($r = 3; $r <= 15; $r++) {
            for ($c = 1; $c <= $hc; $c++) {
                $v = trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c).$r)->getValue() ?? ''));
                if (preg_match('/^PON\s*(\d+)$/i', $v, $m)) {
                    $ponNum = (int) $m[1];
                    $seq = 0;
                    for ($rr = $r; $rr <= 16; $rr++) {
                        $odpLabel = trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 1).$rr)->getValue() ?? ''));
                        if (! preg_match('/^OD[PC]/i', $odpLabel)) {
                            continue;
                        }
                        $seq++;
                        $ports = (int) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 2).$rr)->getCalculatedValue() ?? 0);
                        if ($ports > 0) {
                            $result[$ponNum][$seq] = $ports;
                        }
                    }
                }
            }
        }

        return $result;
    }

    /**
     * @param  array<int, int>  $ponMap
     * @return list<array<string, mixed>>
     */
    private function extractOdpBlocks(Worksheet $ws, string $sheetName, array $ponMap): array
    {
        $hr = $ws->getHighestRow();
        $hc = Coordinate::columnIndexFromString($ws->getHighestColumn());
        $minRow = $sheetName === 'HSGQ BONDAN 2 IJAL' ? 4 : 15;
        $blocks = [];

        for ($c = 1; $c <= $hc; $c++) {
            $colLetter = Coordinate::stringFromColumnIndex($c);

            for ($r = $minRow; $r <= $hr; $r++) {
                $cellVal = strtoupper(trim((string) ($ws->getCell($colLetter.$r)->getValue() ?? '')));
                if ($cellVal !== 'PORT') {
                    continue;
                }

                $odpHeader = trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 1).$r)->getValue() ?? ''));
                if (! preg_match('/(ODP|ODC)/i', $odpHeader)) {
                    continue;
                }

                $ponNumber = $this->resolvePonNumberForColumn($c, $odpHeader, $ponMap);

                $h3 = strtoupper(trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 2).$r)->getValue() ?? '')));
                $h4 = strtoupper(trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 3).$r)->getValue() ?? '')));
                $h5 = strtoupper(trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 4).$r)->getValue() ?? '')));
                $h6 = strtoupper(trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 5).$r)->getValue() ?? '')));
                $h7 = trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 6).$r)->getValue() ?? ''));
                $h8 = trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 7).$r)->getValue() ?? ''));

                $locationHint = $h7 !== '' ? $h7 : ($h8 !== '' ? $h8 : null);

                $rows = [];
                for ($rr = $r + 1; $rr <= $hr; $rr++) {
                    $portStr = trim((string) ($ws->getCell($colLetter.$rr)->getValue() ?? ''));
                    if ($portStr === '' || ! ctype_digit($portStr)) {
                        break;
                    }

                    $portNum = (int) $portStr;
                    $custName = trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 1).$rr)->getValue() ?? ''));
                    $v3 = trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 2).$rr)->getValue() ?? ''));
                    $v4 = trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 3).$rr)->getValue() ?? ''));
                    $v5 = trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 4).$rr)->getValue() ?? ''));
                    $v6 = trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 5).$rr)->getValue() ?? ''));
                    $v7 = trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 6).$rr)->getValue() ?? ''));
                    $v8 = trim((string) ($ws->getCell(Coordinate::stringFromColumnIndex($c + 7).$rr)->getValue() ?? ''));

                    $odpIn = null;
                    $odpOut = null;
                    $custRx = null;
                    $onuType = null;
                    $opticalAnomalies = [];

                    $pairs = [
                        [$h3, $v3],
                        [$h4, $v4],
                        [$h5, $v5],
                        [$h6, $v6],
                    ];

                    foreach ($pairs as [$hdr, $val]) {
                        if ($val === '') {
                            continue;
                        }
                        if ($hdr === 'IN ODP' || $hdr === 'DB AWAL') {
                            $parsed = $this->parseDbmValue($val);
                            $odpIn = $parsed['dbm'];
                            if ($parsed['note'] !== null) {
                                $opticalAnomalies[] = "{$hdr}: {$parsed['note']}";
                            }
                        } elseif ($hdr === 'OUT ODP') {
                            $parsed = $this->parseDbmValue($val);
                            $odpOut = $parsed['dbm'];
                            if ($parsed['note'] !== null) {
                                $opticalAnomalies[] = "{$hdr}: {$parsed['note']}";
                            }
                        } elseif ($hdr === 'OUT PL' || $hdr === 'DB AKHIR') {
                            $parsed = $this->parseDbmValue($val);
                            $custRx = $parsed['dbm'];
                            if ($parsed['note'] !== null) {
                                $opticalAnomalies[] = "{$hdr}: {$parsed['note']}";
                            }
                        } elseif ($hdr === 'TYPE ONU') {
                            $onuType = $val;
                        }
                    }

                    // Scan trailing columns (c+5..c+7) for MAC Address, GPS coordinates, or Maps link
                    $macAddress = null;
                    $latitude = null;
                    $longitude = null;
                    $noteParts = [];

                    foreach ([$v6, $v7, $v8] as $extra) {
                        if ($extra === '' || $extra === $onuType) {
                            continue;
                        }
                        if (preg_match('/^([0-9a-f]{2}[:\-]){5}[0-9a-f]{2}$/i', $extra)) {
                            $macAddress = strtoupper(str_replace('-', ':', $extra));
                        } elseif (preg_match('/^-?\d{1,2}\.\d{4,}\s*,\s*-?\d{1,3}\.\d{4,}$/', $extra)) {
                            try {
                                $coords = CoordinateParser::parse($extra, false);
                                $latitude = $coords['latitude'];
                                $longitude = $coords['longitude'];
                            } catch (ValidationException) {
                                $noteParts[] = "Koordinat mentah: {$extra}";
                            }
                        } elseif (stripos($extra, 'http') === 0 || stripos($extra, 'maps.') !== false) {
                            $noteParts[] = "Link Google Maps: {$extra}";
                        } elseif (! preg_match('/^-\d/', $extra) && $extra !== $v6) {
                            $noteParts[] = $extra;
                        }
                    }

                    if ($opticalAnomalies !== []) {
                        $noteParts[] = 'Nilai redaman mentah: '.implode('; ', $opticalAnomalies);
                    }

                    $rows[] = [
                        'excel_row' => $rr,
                        'sheet' => $sheetName,
                        'port_number' => $portNum,
                        'customer_name' => $custName,
                        'odp_in_dbm' => $odpIn,
                        'odp_out_dbm' => $odpOut,
                        'customer_rx_dbm' => $custRx,
                        'onu_type' => $onuType,
                        'mac_address' => $macAddress,
                        'latitude' => $latitude,
                        'longitude' => $longitude,
                        'notes' => $noteParts !== [] ? implode(' | ', $noteParts) : null,
                        'optical_note' => $opticalAnomalies !== [] ? implode('; ', $opticalAnomalies) : "Import {$sheetName}",
                    ];
                }

                $blocks[] = [
                    'pon_number' => $ponNumber,
                    'raw_header' => $odpHeader,
                    'location_hint' => $locationHint,
                    'rows' => $rows,
                ];
            }
        }

        return $blocks;
    }

    /**
     * @param  array<int, int>  $ponMap
     */
    private function resolvePonNumberForColumn(int $colIndex, string $odpHeader, array $ponMap): int
    {
        if (isset($ponMap[$colIndex])) {
            return $ponMap[$colIndex];
        }

        $matchedPon = null;
        foreach ($ponMap as $startCol => $ponNum) {
            if ($startCol <= $colIndex) {
                $matchedPon = $ponNum;
            }
        }

        if ($matchedPon !== null) {
            return $matchedPon;
        }

        if (preg_match('/(?:PON|G\d+P)\s*(\d+)/i', $odpHeader, $m)) {
            return (int) $m[1];
        }

        return 1;
    }

    /**
     * @return array{dbm: ?string, note: ?string}
     */
    private function parseDbmValue(string $raw): array
    {
        $clean = trim($raw);
        if ($clean === '') {
            return ['dbm' => null, 'note' => null];
        }

        // Handle two comma-separated negative readings like "-23.01,-23.97"
        if (preg_match('/^(-?\d+(?:\.\d+)?)\s*,\s*(-\d+(?:\.\d+)?)$/', $clean, $m)) {
            return ['dbm' => number_format((float) $m[2], 2, '.', ''), 'note' => $clean];
        }

        // Handle Indonesian comma decimal like "-21,43"
        $normalized = str_replace(',', '.', $clean);

        if (preg_match('/^-?\d+(?:\.\d+)?$/', $normalized)) {
            $num = (float) $normalized;
            if ($num >= -60 && $num <= 30) {
                return ['dbm' => number_format($num, 2, '.', ''), 'note' => null];
            }
        }

        // Invalid syntax such as "--7.38"
        return ['dbm' => null, 'note' => $clean];
    }

    /**
     * @param  list<string|null>  $values
     */
    private function medianDbm(array $values): ?string
    {
        $nums = array_values(array_map('floatval', array_filter($values, static fn ($v): bool => $v !== null)));
        if ($nums === []) {
            return null;
        }

        sort($nums);
        $mid = intdiv(count($nums), 2);

        return number_format($nums[$mid], 2, '.', '');
    }
}

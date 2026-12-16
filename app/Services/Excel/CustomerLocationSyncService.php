<?php

namespace App\Services\Excel;

use App\Enums\CustomerStatus;
use App\Enums\ImportBatchStatus;
use App\Enums\ImportEntityType;
use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\Customer;
use App\Models\ImportBatch;
use App\Models\ImportError;
use App\Models\OpticalPowerHistory;
use App\Models\User;
use App\Services\OpticalPowerService;
use App\Support\CoordinateParser;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use Throwable;

class CustomerLocationSyncService
{
    /**
     * Pemetaan sheet pada workbook lokasi ke kode wilayah DB.
     *
     * @var array<string, array{default_area: string, area_codes: list<string>}>
     */
    private const SHEET_CONFIG = [
        'PAMANUKAN' => ['default_area' => 'PMK', 'area_codes' => ['PMK']],
        'PONBAL' => ['default_area' => 'PNB', 'area_codes' => ['PNB', 'KLM']],
        'PUSAKA' => ['default_area' => 'PSK', 'area_codes' => ['PSK', 'RCD', 'SRM', 'BND']],
        'PATROL' => ['default_area' => 'PTR', 'area_codes' => ['PTR']],
    ];

    /**
     * Kata umum pada nama ODP yang tidak cukup spesifik untuk disambiguasi sendiri.
     *
     * @var list<string>
     */
    private const ODP_STOPWORDS = [
        'ODP', 'ODC', 'PON', 'OLT', 'GPON', 'EPON', 'DEPAN', 'BLOK', 'DEKAT', 'RUMAH',
        'GANG', 'JALAN', 'DUSUN', 'DESA', 'MASUK', 'UJUNG', 'BARU', 'LAMA', 'KANTOR',
    ];

    public function __construct(
        private readonly OpticalPowerService $opticalService,
    ) {}

    /**
     * Sinkronisasi data alamat, GPS, link Google Maps, dan redaman pelanggan
     * dari workbook lokasi AppSheet (LOKASI FTTH ODP.xlsx) ke database.
     *
     * @return array<string, mixed>
     */
    public function sync(string $filePath, User $actor, bool $dryRun = false): array
    {
        $spreadsheet = IOFactory::load($filePath);

        $stats = [
            'rows_scanned' => 0,
            'customers_matched' => 0,
            'customers_updated' => 0,
            'customers_unchanged' => 0,
            'customers_created' => 0,
            'addresses_filled' => 0,
            'coordinates_filled' => 0,
            'coordinates_corrected' => 0,
            'maps_links_added' => 0,
            'optical_records_added' => 0,
            'duplicates_skipped' => 0,
            'ambiguous_skipped' => 0,
            'by_sheet' => [],
            'errors' => [],
        ];

        $areasByCode = Area::query()->get()->keyBy('code');

        /** @var Collection<int, Customer> $existingCustomers */
        $existingCustomers = Customer::query()
            ->with(['area:id,code,name', 'odpPort.odp.pon.olt'])
            ->get();

        $index = $this->buildCustomerIndex($existingCustomers->all());

        try {
            foreach (self::SHEET_CONFIG as $sheetName => $config) {
                $ws = $spreadsheet->getSheetByName($sheetName);
                if (! $ws instanceof Worksheet) {
                    continue;
                }

                $sheetStats = [
                    'rows' => 0,
                    'matched' => 0,
                    'updated' => 0,
                    'created' => 0,
                    'skipped' => 0,
                ];

                $columns = $this->detectColumns($ws);
                $seenInSheet = [];
                $defaultArea = $areasByCode->get($config['default_area']);

                $highestRow = $ws->getHighestRow();
                for ($r = 2; $r <= $highestRow; $r++) {
                    $rawName = $this->cellText($ws, $columns['name'], $r);
                    if ($rawName === '') {
                        continue;
                    }

                    $stats['rows_scanned']++;
                    $sheetStats['rows']++;

                    $normName = $this->normalizeName($rawName);
                    if (isset($seenInSheet[$normName])) {
                        $stats['duplicates_skipped']++;
                        $sheetStats['skipped']++;
                        $stats['errors'][] = [
                            'row_number' => $r,
                            'field_name' => 'name',
                            'error_type' => 'duplicate',
                            'error_message' => "Duplikat baris dalam sheet {$sheetName} (sama dengan baris {$seenInSheet[$normName]}).",
                            'row_data' => [
                                'sheet' => $sheetName,
                                'nama_pelanggan' => $rawName,
                            ],
                        ];

                        continue;
                    }
                    $seenInSheet[$normName] = $r;

                    $address = $this->cleanAddress($this->cellText($ws, $columns['address'], $r));
                    $odpHint = $this->cellText($ws, $columns['odp'], $r);
                    $rawRedaman = $columns['redaman'] !== null ? $this->cellText($ws, $columns['redaman'], $r) : '';
                    $rawMaps = $columns['maps'] !== null ? $this->cellText($ws, $columns['maps'], $r) : '';
                    $rawLatLng = $columns['latlng'] !== null ? $this->cellText($ws, $columns['latlng'], $r) : '';

                    $mapsUrl = $this->sanitizeMapsUrl($rawMaps);
                    $rxPower = $this->parseRedaman($rawRedaman);
                    $coords = $this->extractCoordinates($rawLatLng, $mapsUrl);

                    if ($coords['corrected']) {
                        $stats['coordinates_corrected']++;
                    }

                    $matchResult = $this->matchExistingCustomer(
                        $rawName,
                        $mapsUrl,
                        $odpHint,
                        $config['area_codes'],
                        $index,
                    );

                    if ($matchResult['status'] === 'ambiguous' || $matchResult['status'] === 'conflict') {
                        $stats['ambiguous_skipped']++;
                        $sheetStats['skipped']++;
                        $stats['errors'][] = [
                            'row_number' => $r,
                            'field_name' => 'name',
                            'error_type' => $matchResult['status'] === 'conflict' ? 'conflict' : 'validation',
                            'error_message' => $matchResult['reason'],
                            'row_data' => [
                                'sheet' => $sheetName,
                                'nama_pelanggan' => $rawName,
                                'letak_odp' => $odpHint,
                                'lokasi_pelanggan' => $rawMaps,
                            ],
                        ];

                        continue;
                    }

                    if ($matchResult['status'] === 'matched') {
                        /** @var Customer $customer */
                        $customer = $matchResult['customer'];
                        $stats['customers_matched']++;
                        $sheetStats['matched']++;

                        $delta = $this->enrichExistingCustomer(
                            $customer,
                            $address,
                            $coords['latitude'],
                            $coords['longitude'],
                            $mapsUrl,
                            $odpHint,
                            $rxPower,
                            $sheetName,
                            $actor,
                            $dryRun,
                        );

                        if ($delta['changed']) {
                            $stats['customers_updated']++;
                            $sheetStats['updated']++;
                        } else {
                            $stats['customers_unchanged']++;
                        }

                        if ($delta['address_filled']) {
                            $stats['addresses_filled']++;
                        }
                        if ($delta['coords_filled']) {
                            $stats['coordinates_filled']++;
                        }
                        if ($delta['maps_added']) {
                            $stats['maps_links_added']++;
                        }
                        if ($delta['optical_added']) {
                            $stats['optical_records_added']++;
                        }

                        continue;
                    }

                    // Unmatched -> create new customer (pending or inactive if OFF)
                    if (! $defaultArea instanceof Area) {
                        $stats['ambiguous_skipped']++;
                        $sheetStats['skipped']++;
                        $stats['errors'][] = [
                            'row_number' => $r,
                            'field_name' => 'area_code',
                            'error_type' => 'validation',
                            'error_message' => "Wilayah default {$config['default_area']} tidak ditemukan di database.",
                            'row_data' => [
                                'sheet' => $sheetName,
                                'nama_pelanggan' => $rawName,
                            ],
                        ];

                        continue;
                    }

                    $isOff = strtoupper($odpHint) === 'OFF';
                    $notes = $this->buildNewCustomerNotes($odpHint, $mapsUrl, $sheetName);

                    if (! $dryRun) {
                        $created = DB::transaction(function () use (
                            $defaultArea,
                            $rawName,
                            $address,
                            $coords,
                            $isOff,
                            $rxPower,
                            $notes,
                            $sheetName,
                            $actor
                        ): Customer {
                            $customer = Customer::query()->create([
                                'area_id' => $defaultArea->id,
                                'odp_port_id' => null,
                                'name' => $rawName,
                                'phone' => null,
                                'email' => null,
                                'address' => $address,
                                'latitude' => $coords['latitude'],
                                'longitude' => $coords['longitude'],
                                'service_package' => null,
                                'status' => $isOff ? CustomerStatus::Inactive : CustomerStatus::Pending,
                                'installed_at' => null,
                                'onu_serial_number' => null,
                                'onu_type' => null,
                                'rx_power_dbm' => $rxPower,
                                'mac_address' => null,
                                'notes' => $notes,
                            ]);

                            $customer->setRelation('area', $defaultArea);

                            if ($rxPower !== null) {
                                $this->opticalService->recordMeasurement([
                                    'customer_id' => $customer->id,
                                    'customer_rx_dbm' => $rxPower,
                                    'source' => 'excel_sync',
                                    'notes' => "Sinkronisasi sheet {$sheetName} (LOKASI FTTH ODP.xlsx)",
                                ], $actor, false);
                            }

                            return $customer;
                        });

                        $this->addCustomerToIndex($created, $index);
                    }

                    $stats['customers_created']++;
                    $sheetStats['created']++;
                    if ($address !== null) {
                        $stats['addresses_filled']++;
                    }
                    if ($coords['latitude'] !== null && $coords['longitude'] !== null) {
                        $stats['coordinates_filled']++;
                    }
                    if ($mapsUrl !== null) {
                        $stats['maps_links_added']++;
                    }
                    if ($rxPower !== null) {
                        $stats['optical_records_added']++;
                    }
                }

                $stats['by_sheet'][$sheetName] = $sheetStats;
            }

            if (! $dryRun) {
                $totalSkipped = $stats['duplicates_skipped'] + $stats['ambiguous_skipped'];
                $processedOk = $stats['customers_updated'] + $stats['customers_created'];

                $batch = ImportBatch::query()->create([
                    'user_id' => $actor->id,
                    'entity_type' => ImportEntityType::Customers,
                    'status' => $totalSkipped > 0
                        ? ImportBatchStatus::CompletedWithErrors
                        : ImportBatchStatus::Completed,
                    'original_filename' => basename($filePath),
                    'stored_path' => $filePath,
                    'selected_sheet' => 'SYNC LOKASI (4 SHEETS)',
                    'column_mapping' => ['mode' => 'customer_location_sync'],
                    'duplicate_strategy' => 'skip',
                    'total_rows' => $stats['rows_scanned'],
                    'valid_rows' => $stats['rows_scanned'] - $totalSkipped,
                    'imported_rows' => $processedOk,
                    'skipped_rows' => $totalSkipped + $stats['customers_unchanged'],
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
                        'Sinkronisasi lokasi "%s": %d pelanggan diperbarui, %d pelanggan baru, %d alamat terisi, %d koordinat GPS terisi (%d dilewati).',
                        basename($filePath),
                        $stats['customers_updated'],
                        $stats['customers_created'],
                        $stats['addresses_filled'],
                        $stats['coordinates_filled'],
                        $totalSkipped,
                    ),
                    'properties' => [
                        'batch_id' => $batch->id,
                        'updated' => $stats['customers_updated'],
                        'created' => $stats['customers_created'],
                        'addresses_filled' => $stats['addresses_filled'],
                        'coordinates_filled' => $stats['coordinates_filled'],
                        'skipped' => $totalSkipped,
                    ],
                ]);

                $stats['batch_id'] = $batch->id;
            }
        } finally {
            $spreadsheet->disconnectWorksheets();
        }

        return $stats;
    }

    /**
     * @param  list<Customer>  $customers
     * @return array{
     *     by_norm: array<string, list<Customer>>,
     *     by_paren: array<string, list<Customer>>,
     *     by_base: array<string, list<Customer>>,
     *     by_url: array<string, list<Customer>>,
     *     by_area: array<string, list<Customer>>
     * }
     */
    private function buildCustomerIndex(array $customers): array
    {
        $index = [
            'by_norm' => [],
            'by_paren' => [],
            'by_base' => [],
            'by_url' => [],
            'by_area' => [],
        ];

        foreach ($customers as $customer) {
            $this->addCustomerToIndex($customer, $index);
        }

        return $index;
    }

    /**
     * @param  array{
     *     by_norm: array<string, list<Customer>>,
     *     by_paren: array<string, list<Customer>>,
     *     by_base: array<string, list<Customer>>,
     *     by_url: array<string, list<Customer>>,
     *     by_area: array<string, list<Customer>>
     * }  $index
     */
    private function addCustomerToIndex(Customer $customer, array &$index): void
    {
        $norm = $this->normalizeName($customer->name);
        if ($norm !== '') {
            $index['by_norm'][$norm][] = $customer;
        }

        $paren = $this->stripParenthetical($customer->name);
        if ($paren !== '') {
            $index['by_paren'][$paren][] = $customer;
        }

        $base = $this->stripBinBinti($customer->name);
        if ($base !== '') {
            $index['by_base'][$base][] = $customer;
        }

        $areaCode = $customer->area?->code ?? 'NONE';
        $index['by_area'][$areaCode][] = $customer;

        foreach ($this->extractUrlsFromText((string) $customer->notes) as $urlKey) {
            $index['by_url'][$urlKey][] = $customer;
        }
    }

    /**
     * @param  list<string>  $allowedAreaCodes
     * @param  array{
     *     by_norm: array<string, list<Customer>>,
     *     by_paren: array<string, list<Customer>>,
     *     by_base: array<string, list<Customer>>,
     *     by_url: array<string, list<Customer>>,
     *     by_area: array<string, list<Customer>>
     * }  $index
     * @return array{status: 'matched'|'unmatched'|'ambiguous'|'conflict', customer?: Customer, reason?: string}
     */
    private function matchExistingCustomer(
        string $rawName,
        ?string $mapsUrl,
        string $odpHint,
        array $allowedAreaCodes,
        array $index,
    ): array {
        $norm = $this->normalizeName($rawName);
        $urlKey = $mapsUrl !== null ? $this->normalizeUrlKey($mapsUrl) : null;

        $inAllowedArea = static fn (Customer $c): bool => in_array($c->area?->code, $allowedAreaCodes, true);
        $isCrossAreaConfirmed = fn (Customer $c): bool => ($urlKey !== null && $this->customerHasUrl($c, $urlKey))
            || ($odpHint !== '' && $this->odpHintMatchesCustomer($odpHint, $c));

        // Tier 1: Exact normalized name (prefer compatible area group; allow cross-area if confirmed by URL or ODP)
        $allExactCands = $index['by_norm'][$norm] ?? [];
        $exactCands = array_values(array_filter($allExactCands, $inAllowedArea));
        if ($exactCands === [] && $allExactCands !== []) {
            $crossConfirmed = array_values(array_filter($allExactCands, $isCrossAreaConfirmed));
            if (count($crossConfirmed) === 1) {
                return ['status' => 'matched', 'customer' => $crossConfirmed[0]];
            }
            if (count($allExactCands) === 1 && $odpHint === '' && str_contains($norm, ' ')) {
                return ['status' => 'matched', 'customer' => $allExactCands[0]];
            }
        }
        if (count($exactCands) === 1) {
            return ['status' => 'matched', 'customer' => $exactCands[0]];
        }

        if (count($exactCands) > 1) {
            $urlMatches = $urlKey !== null
                ? array_values(array_filter($exactCands, fn (Customer $c): bool => $this->customerHasUrl($c, $urlKey)))
                : [];
            $odpMatches = $odpHint !== ''
                ? array_values(array_filter($exactCands, fn (Customer $c): bool => $this->odpHintMatchesCustomer($odpHint, $c)))
                : [];

            if (count($urlMatches) === 1 && count($odpMatches) === 1 && $urlMatches[0]->id !== $odpMatches[0]->id) {
                return [
                    'status' => 'conflict',
                    'reason' => "Nama '{$rawName}' cocok ke beberapa pelanggan dan link Maps (#{$urlMatches[0]->id}) bertentangan dengan LETAK ODP (#{$odpMatches[0]->id}).",
                ];
            }

            if (count($urlMatches) === 1) {
                return ['status' => 'matched', 'customer' => $urlMatches[0]];
            }

            if (count($odpMatches) === 1) {
                return ['status' => 'matched', 'customer' => $odpMatches[0]];
            }

            $connected = array_values(array_filter($exactCands, static fn (Customer $c): bool => $c->odp_port_id !== null));
            if (count($connected) === 1) {
                return ['status' => 'matched', 'customer' => $connected[0]];
            }

            return [
                'status' => 'ambiguous',
                'reason' => 'Ditemukan '.count($exactCands)." pelanggan bernama '{$rawName}' pada wilayah yang sama tanpa penentu unik.",
            ];
        }

        // Tier 2: Parenthetical-stripped name match (e.g., "RASDIKA" vs "RASDIKA (SIDIK JAYA)")
        $paren = $this->stripParenthetical($rawName);
        $allParenCands = $index['by_paren'][$paren] ?? [];
        $parenCands = array_values(array_filter($allParenCands, $inAllowedArea));
        if ($parenCands === [] && $allParenCands !== []) {
            $parenCands = array_values(array_filter($allParenCands, $isCrossAreaConfirmed));
        }
        if (count($parenCands) === 1 && strlen($paren) >= 4) {
            $cand = $parenCands[0];
            $urlOk = $urlKey !== null && $this->customerHasUrl($cand, $urlKey);
            $odpOk = $odpHint === '' || $this->odpHintMatchesCustomer($odpHint, $cand);

            if ($urlOk || $odpOk) {
                return ['status' => 'matched', 'customer' => $cand];
            }
        }

        // Tier 3: Exact Google Maps URL match (prefer compatible area, fallback to global exact URL)
        if ($urlKey !== null && isset($index['by_url'][$urlKey])) {
            $allUrlCands = $index['by_url'][$urlKey];
            $urlCands = array_values(array_filter($allUrlCands, $inAllowedArea));
            if ($urlCands === []) {
                $urlCands = $allUrlCands;
            }

            if (count($urlCands) === 1) {
                $cand = $urlCands[0];
                if (
                    $this->sharesNameToken($rawName, $cand->name)
                    || ($odpHint !== '' && $this->odpHintMatchesCustomer($odpHint, $cand))
                    || ($inAllowedArea($cand) && $odpHint === '')
                ) {
                    return ['status' => 'matched', 'customer' => $cand];
                }
            } elseif (count($urlCands) > 1) {
                $tokenMatched = array_values(array_filter(
                    $urlCands,
                    fn (Customer $c): bool => $this->sharesNameToken($rawName, $c->name, 3)
                ));
                if (count($tokenMatched) === 1) {
                    return ['status' => 'matched', 'customer' => $tokenMatched[0]];
                }
            }
        }

        // Tier 4: BIN/BINTI/BT stripped or tight spelling typo (levenshtein <= 2) ONLY when confirmed by ODP hint
        if ($odpHint !== '' && strtoupper($odpHint) !== 'OFF') {
            $base = $this->stripBinBinti($rawName);
            if (strlen($base) >= 4) {
                $baseCands = array_values(array_filter(
                    $index['by_base'][$base] ?? [],
                    fn (Customer $c): bool => $this->odpHintMatchesCustomer($odpHint, $c)
                ));
                if (count($baseCands) === 1) {
                    return ['status' => 'matched', 'customer' => $baseCands[0]];
                }
            }

            if (strlen($norm) >= 9) {
                $fuzzyHits = [];
                foreach ($index['by_area'] as $areaCustomers) {
                    foreach ($areaCustomers as $cand) {
                        $candNorm = $this->normalizeName($cand->name);
                        if (abs(strlen($norm) - strlen($candNorm)) > 2) {
                            continue;
                        }
                        if (substr($norm, 0, 2) !== substr($candNorm, 0, 2)) {
                            continue;
                        }
                        if (levenshtein($norm, $candNorm) <= 2 && $this->odpHintMatchesCustomer($odpHint, $cand)) {
                            $fuzzyHits[] = $cand;
                        }
                    }
                }
                if (count($fuzzyHits) === 1) {
                    return ['status' => 'matched', 'customer' => $fuzzyHits[0]];
                }
            }
        }

        return ['status' => 'unmatched'];
    }

    /**
     * Perkaya pelanggan existing secara non-destruktif tanpa memutus koneksi port ODP aktif.
     *
     * @return array{changed: bool, address_filled: bool, coords_filled: bool, maps_added: bool, optical_added: bool}
     */
    private function enrichExistingCustomer(
        Customer $customer,
        ?string $address,
        ?string $latitude,
        ?string $longitude,
        ?string $mapsUrl,
        string $odpHint,
        ?string $rxPower,
        string $sheetName,
        User $actor,
        bool $dryRun,
    ): array {
        $result = [
            'changed' => false,
            'address_filled' => false,
            'coords_filled' => false,
            'maps_added' => false,
            'optical_added' => false,
        ];

        $updates = [];

        if (($customer->address === null || trim((string) $customer->address) === '') && $address !== null) {
            $updates['address'] = $address;
            $result['address_filled'] = true;
        }

        if (($customer->latitude === null || $customer->longitude === null) && $latitude !== null && $longitude !== null) {
            $updates['latitude'] = $latitude;
            $updates['longitude'] = $longitude;
            $result['coords_filled'] = true;
        }

        $currentNotes = trim((string) ($customer->notes ?? ''));
        $noteAdditions = [];

        if ($mapsUrl !== null && ! $this->customerHasUrl($customer, $this->normalizeUrlKey($mapsUrl))) {
            $noteAdditions[] = "Link Google Maps: {$mapsUrl}";
            $result['maps_added'] = true;
        }

        if ($customer->odp_port_id === null && $odpHint !== '' && strtoupper($odpHint) !== 'OFF') {
            if (! str_contains(strtolower($currentNotes), strtolower($odpHint))) {
                $noteAdditions[] = "Referensi ODP (Sheet Lokasi): {$odpHint}";
            }
        }

        if (strtoupper($odpHint) === 'OFF' && ! str_contains(strtolower($currentNotes), 'sheet lokasi: off')) {
            $noteAdditions[] = 'Catatan Sheet Lokasi: OFF';
        }

        if ($noteAdditions !== []) {
            $updates['notes'] = $currentNotes !== ''
                ? $currentNotes.' | '.implode(' | ', $noteAdditions)
                : implode(' | ', $noteAdditions);
        }

        $shouldRecordOptical = false;
        if ($rxPower !== null && $customer->rx_power_dbm === null) {
            $updates['rx_power_dbm'] = $rxPower;
            $shouldRecordOptical = true;
        } elseif ($rxPower !== null) {
            $alreadyRecorded = OpticalPowerHistory::query()
                ->where('customer_id', $customer->id)
                ->where('source', 'excel_sync')
                ->where('customer_rx_dbm', $rxPower)
                ->exists();
            if (! $alreadyRecorded && number_format((float) $customer->rx_power_dbm, 2, '.', '') !== $rxPower) {
                $shouldRecordOptical = true;
            }
        }

        if ($updates === [] && ! $shouldRecordOptical) {
            return $result;
        }

        $result['changed'] = true;
        if ($shouldRecordOptical) {
            $result['optical_added'] = true;
        }

        if (! $dryRun) {
            DB::transaction(function () use ($customer, $updates, $shouldRecordOptical, $rxPower, $sheetName, $actor): void {
                if ($updates !== []) {
                    $customer->fill($updates)->save();
                }

                if ($shouldRecordOptical && $rxPower !== null) {
                    $this->opticalService->recordMeasurement([
                        'customer_id' => $customer->id,
                        'customer_rx_dbm' => $rxPower,
                        'source' => 'excel_sync',
                        'notes' => "Sinkronisasi sheet {$sheetName} (LOKASI FTTH ODP.xlsx)",
                    ], $actor, false);
                }
            });
        } else {
            if ($updates !== []) {
                $customer->fill($updates);
            }
        }

        return $result;
    }

    /**
     * @return array{name: int, address: int, odp: int, redaman: ?int, maps: ?int, latlng: ?int}
     */
    private function detectColumns(Worksheet $ws): array
    {
        $headers = [];
        for ($c = 1; $c <= 12; $c++) {
            $headers[$c] = strtoupper(trim((string) ($ws->getCell([$c, 1])->getValue() ?? '')));
        }

        $findCol = static function (array $headers, array $needles): ?int {
            foreach ($headers as $col => $text) {
                foreach ($needles as $needle) {
                    if ($text !== '' && str_contains($text, $needle)) {
                        return $col;
                    }
                }
            }

            return null;
        };

        return [
            'name' => $findCol($headers, ['NAMA LENGKAP', 'NAMA PELANGGAN', 'NAMA']) ?? 1,
            'address' => $findCol($headers, ['TEMPAT TINGGAL', 'DOMISILI', 'ALAMAT']) ?? 2,
            'odp' => $findCol($headers, ['LETAK ODP']) ?? 3,
            'redaman' => $findCol($headers, ['REDAMAN']),
            'maps' => $findCol($headers, ['LOKASI PELANGGAN']),
            'latlng' => $findCol($headers, ['LATITUDE']),
        ];
    }

    private function cellText(Worksheet $ws, int $col, int $row): string
    {
        $val = $ws->getCell([$col, $row])->getValue();

        return trim(preg_replace('/\s+/', ' ', (string) ($val ?? '')) ?? '');
    }

    private function cleanAddress(string $value): ?string
    {
        $v = trim($value);
        if ($v === '' || in_array(strtoupper($v), ['-', '0', 'NO', 'TIDAK ADA'], true)) {
            return null;
        }

        return $v;
    }

    private function sanitizeMapsUrl(string $raw): ?string
    {
        $v = trim($raw);
        if ($v === '') {
            return null;
        }

        // Prefix scheme when user omitted https:// on google.com/maps or maps.app.goo.gl links
        if (preg_match('#^(google\.com/maps|maps\.google\.com|maps\.app\.goo\.gl|goo\.gl/maps)\b#i', $v)) {
            $v = 'https://'.$v;
        }

        if (! preg_match('#^https?://[^\s]+$#i', $v)) {
            return null;
        }

        if (filter_var($v, FILTER_VALIDATE_URL) === false) {
            return null;
        }

        $host = strtolower((string) parse_url($v, PHP_URL_HOST));
        if ($host === '' || ! str_contains($host, '.')) {
            return null;
        }

        return $v;
    }

    private function parseRedaman(string $raw): ?string
    {
        $v = trim($raw);
        if ($v === '') {
            return null;
        }

        if (! preg_match('/^(-?\d+(?:[.,]\d+)?)\s*(?:dbm)?$/i', $v, $m)) {
            return null;
        }

        $num = (float) str_replace(',', '.', $m[1]);
        if ($num < -60.0 || $num > 10.0) {
            return null;
        }

        return number_format($num, 2, '.', '');
    }

    /**
     * @return array{latitude: ?string, longitude: ?string, corrected: bool}
     */
    private function extractCoordinates(string $rawLatLng, ?string $mapsUrl): array
    {
        $urlCoords = null;
        if ($mapsUrl !== null && preg_match('/(?:[?&]q=|@)(-?\d+\.\d+)\s*,\s*(-?\d+\.\d+)/', $mapsUrl, $m)) {
            try {
                $urlCoords = CoordinateParser::parse("{$m[1]}, {$m[2]}", false);
            } catch (Throwable) {
                $urlCoords = null;
            }
        }

        if ($rawLatLng !== '') {
            try {
                $parsed = CoordinateParser::parse($rawLatLng, false);
                if ($parsed['latitude'] !== null && $parsed['longitude'] !== null) {
                    $lat = (float) $parsed['latitude'];
                    $lng = (float) $parsed['longitude'];

                    // Guard missing minus sign on Subang/Java latitude (e.g. 6.214570, 107.822948 -> -6.214570)
                    if ($lat >= 5.0 && $lat <= 9.0 && $lng >= 105.0 && $lng <= 115.0) {
                        if ($urlCoords !== null && $urlCoords['latitude'] !== null && (float) $urlCoords['latitude'] < 0) {
                            return [
                                'latitude' => $urlCoords['latitude'],
                                'longitude' => $urlCoords['longitude'],
                                'corrected' => true,
                            ];
                        }

                        return [
                            'latitude' => number_format(-$lat, 7, '.', ''),
                            'longitude' => $parsed['longitude'],
                            'corrected' => true,
                        ];
                    }

                    return [
                        'latitude' => $parsed['latitude'],
                        'longitude' => $parsed['longitude'],
                        'corrected' => false,
                    ];
                }
            } catch (Throwable) {
                // Fallback to URL coordinates if present
            }
        }

        if ($urlCoords !== null && $urlCoords['latitude'] !== null && $urlCoords['longitude'] !== null) {
            return [
                'latitude' => $urlCoords['latitude'],
                'longitude' => $urlCoords['longitude'],
                'corrected' => false,
            ];
        }

        return ['latitude' => null, 'longitude' => null, 'corrected' => false];
    }

    private function buildNewCustomerNotes(string $odpHint, ?string $mapsUrl, string $sheetName): string
    {
        $parts = [];
        if ($odpHint !== '') {
            $parts[] = strtoupper($odpHint) === 'OFF'
                ? 'Status Sheet Lokasi: OFF'
                : "Referensi ODP: {$odpHint}";
        }
        if ($mapsUrl !== null) {
            $parts[] = "Link Google Maps: {$mapsUrl}";
        }
        $parts[] = "Sumber: LOKASI FTTH ODP.xlsx ({$sheetName})";

        return implode(' | ', $parts);
    }

    private function normalizeName(string $name): string
    {
        $clean = preg_replace('/[.,\/\-_]+/', ' ', strtoupper($name)) ?? strtoupper($name);

        return trim(preg_replace('/\s+/', ' ', $clean) ?? '');
    }

    private function stripParenthetical(string $name): string
    {
        $without = preg_replace('/\([^)]*\)/', ' ', $name) ?? $name;

        return $this->normalizeName($without);
    }

    private function stripBinBinti(string $name): string
    {
        $without = preg_replace('/\([^)]*\)/', ' ', $name) ?? $name;
        $without = preg_replace('/\b(BIN|BINTI|BT\.?)\b.*$/i', '', $without) ?? $without;

        return $this->normalizeName($without);
    }

    /**
     * @return list<string>
     */
    private function extractUrlsFromText(string $text): array
    {
        if ($text === '' || ! preg_match_all('#https?://[^\s|]+#i', $text, $matches)) {
            return [];
        }

        return array_values(array_unique(array_map(
            fn (string $u): string => $this->normalizeUrlKey($u),
            $matches[0]
        )));
    }

    private function normalizeUrlKey(string $url): string
    {
        return strtolower(rtrim(trim($url), '/'));
    }

    private function customerHasUrl(Customer $customer, string $urlKey): bool
    {
        return in_array($urlKey, $this->extractUrlsFromText((string) $customer->notes), true);
    }

    private function sharesNameToken(string $nameA, string $nameB, int $minLen = 3): bool
    {
        $tokensA = array_filter(explode(' ', $this->normalizeName($nameA)), static fn (string $t): bool => strlen($t) >= $minLen);
        $tokensB = array_filter(explode(' ', $this->normalizeName($nameB)), static fn (string $t): bool => strlen($t) >= $minLen);

        return array_intersect($tokensA, $tokensB) !== [];
    }

    private function odpHintMatchesCustomer(string $odpHint, Customer $customer): bool
    {
        $odp = $customer->odpPort?->odp;
        if (! $odp) {
            return false;
        }

        $haystack = $this->normalizeName($odp->code.' '.$odp->name.' '.($odp->address ?? ''));
        $hintTokens = array_filter(
            explode(' ', $this->normalizeName($odpHint)),
            static fn (string $t): bool => strlen($t) >= 4
                && ! in_array($t, self::ODP_STOPWORDS, true)
                && ! preg_match('/^G\d+P\d+$/', $t)
                && ! ctype_digit($t)
        );

        foreach ($hintTokens as $token) {
            if (str_contains($haystack, $token)) {
                return true;
            }
        }

        // Also match explicit ODP + PON numbers when both appear (e.g., "ODP 2 G8P3" or "ODP 5 PON 3")
        if (
            preg_match('/ODP\s*(\d+)/i', $odpHint, $mOdp)
            && preg_match('/(?:PON\s*|G\d+P|P)(\d+)/i', $odpHint, $mPon)
        ) {
            $expectedOdp = 'ODP '.(int) $mOdp[1];
            $expectedPon = 'PON '.(int) $mPon[1];

            if (str_contains($haystack, $expectedOdp) && str_contains($haystack, $expectedPon)) {
                return true;
            }
        }

        return false;
    }
}

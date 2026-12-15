<?php

namespace App\Services\Excel;

use App\Enums\ImportEntityType;

class ImportSchemaRegistry
{
    /**
     * Header keywords indicating sensitive device credentials that must never be imported.
     *
     * @var list<string>
     */
    private const CREDENTIAL_HEADER_KEYWORDS = [
        'password',
        'pass ',
        'pwd',
        'superadmin',
        'default pabrik',
        'default_pabrik',
        'mikrotik',
        'user pelanggan',
        'user_pelanggan',
        'secret',
        'remot',
        'remote_password',
    ];

    /**
     * Keywords indicating non-normalized recap sheets (e.g. ALL ODP / ODP FULL) instead of master/customer tables.
     *
     * @var list<string>
     */
    private const RECAP_SHEET_PATTERNS = [
        'all odp',
        'odp full',
        'rekap',
        'statistik',
    ];

    /**
     * @return array<string, array{
     *     label: string,
     *     required: bool,
     *     description: string,
     *     example: string,
     *     aliases: list<string>
     * }>
     */
    public function fieldsFor(ImportEntityType $entityType): array
    {
        return match ($entityType) {
            ImportEntityType::Areas => [
                'code' => [
                    'label' => 'Kode Wilayah',
                    'required' => true,
                    'description' => 'Kode unik wilayah, maksimal 32 karakter (otomatis uppercase).',
                    'example' => 'MGL-UTR',
                    'aliases' => ['kode_wilayah', 'kode', 'code', 'area_code'],
                ],
                'name' => [
                    'label' => 'Nama Wilayah',
                    'required' => true,
                    'description' => 'Nama resmi area/kecamatan/wilayah layanan.',
                    'example' => 'Magelang Utara',
                    'aliases' => ['nama_wilayah', 'wilayah', 'nama', 'name', 'area_name', 'area'],
                ],
                'description' => [
                    'label' => 'Deskripsi',
                    'required' => false,
                    'description' => 'Catatan cakupan area layanan (opsional).',
                    'example' => 'Wilayah layanan Magelang bagian utara',
                    'aliases' => ['deskripsi', 'keterangan', 'description', 'catatan'],
                ],
                'is_active' => [
                    'label' => 'Status Aktif',
                    'required' => false,
                    'description' => 'aktif/nonaktif atau 1/0 (default: aktif).',
                    'example' => 'aktif',
                    'aliases' => ['status_aktif', 'status', 'is_active', 'aktif'],
                ],
            ],
            ImportEntityType::Olts => [
                'area_code' => [
                    'label' => 'Kode Wilayah',
                    'required' => true,
                    'description' => 'Harus cocok dengan kode wilayah (atau nama wilayah) yang sudah terdaftar.',
                    'example' => 'MGL-UTR',
                    'aliases' => ['kode_wilayah', 'area_code', 'wilayah', 'area'],
                ],
                'code' => [
                    'label' => 'Kode OLT',
                    'required' => true,
                    'description' => 'Kode unik perangkat OLT, maksimal 64 karakter (uppercase).',
                    'example' => 'OLT-MGL-01',
                    'aliases' => ['kode_olt', 'olt_code', 'kode', 'code'],
                ],
                'name' => [
                    'label' => 'Nama OLT',
                    'required' => true,
                    'description' => 'Nama identifikasi OLT.',
                    'example' => 'OLT Sentral Magelang Utara',
                    'aliases' => ['nama_olt', 'olt_name', 'nama', 'name'],
                ],
                'brand' => [
                    'label' => 'Merek',
                    'required' => false,
                    'description' => 'Merek perangkat OLT, misalnya ZTE, Huawei, FiberHome.',
                    'example' => 'ZTE',
                    'aliases' => ['merek', 'brand', 'merk'],
                ],
                'model' => [
                    'label' => 'Model',
                    'required' => false,
                    'description' => 'Tipe atau seri perangkat OLT.',
                    'example' => 'C320',
                    'aliases' => ['model', 'tipe', 'type'],
                ],
                'ip_address' => [
                    'label' => 'IP Address',
                    'required' => false,
                    'description' => 'Alamat IP manajemen OLT (format IPv4/IPv6 valid, opsional).',
                    'example' => '10.10.1.10',
                    'aliases' => ['ip_address', 'ip', 'alamat_ip'],
                ],
                'address' => [
                    'label' => 'Alamat Lokasi',
                    'required' => false,
                    'description' => 'Alamat fisik penempatan perangkat OLT.',
                    'example' => 'Jl. A. Yani No. 12, Magelang',
                    'aliases' => ['alamat', 'alamat_lokasi', 'address', 'lokasi'],
                ],
                'coordinates' => [
                    'label' => 'Koordinat GPS',
                    'required' => false,
                    'description' => 'Salinan koordinat Google Maps format "lat, lng" (opsional).',
                    'example' => '-7.470560, 110.217780',
                    'aliases' => ['koordinat', 'coordinates', 'kordinat', 'gps', 'lat_lng', 'titik_koordinat'],
                ],
                'latitude' => [
                    'label' => 'Latitude (Opsional jika Koordinat kosong)',
                    'required' => false,
                    'description' => 'Latitude (-90 s.d. 90) bila dipisah dari longitude.',
                    'example' => '-7.470560',
                    'aliases' => ['latitude', 'lat'],
                ],
                'longitude' => [
                    'label' => 'Longitude (Opsional jika Koordinat kosong)',
                    'required' => false,
                    'description' => 'Longitude (-180 s.d. 180) bila dipisah dari latitude.',
                    'example' => '110.217780',
                    'aliases' => ['longitude', 'lng', 'lon', 'long'],
                ],
                'description' => [
                    'label' => 'Deskripsi',
                    'required' => false,
                    'description' => 'Catatan teknis tambahan (opsional).',
                    'example' => 'OLT utama distribusi utara',
                    'aliases' => ['deskripsi', 'keterangan', 'description'],
                ],
                'is_active' => [
                    'label' => 'Status Aktif',
                    'required' => false,
                    'description' => 'aktif/nonaktif atau 1/0 (default: aktif).',
                    'example' => 'aktif',
                    'aliases' => ['status_aktif', 'status', 'is_active', 'aktif'],
                ],
            ],
            ImportEntityType::Pons => [
                'olt_code' => [
                    'label' => 'Kode OLT',
                    'required' => true,
                    'description' => 'Kode OLT induk yang sudah terdaftar di sistem.',
                    'example' => 'OLT-MGL-01',
                    'aliases' => ['kode_olt', 'olt_code', 'olt', 'nama_olt'],
                ],
                'pon_number' => [
                    'label' => 'Nomor PON',
                    'required' => true,
                    'description' => 'Nomor atau kode slot PON (unik per OLT), misal PON-1 atau 1.',
                    'example' => 'PON-1',
                    'aliases' => ['nomor_pon', 'pon_number', 'no_pon', 'pon'],
                ],
                'label' => [
                    'label' => 'Label PON',
                    'required' => false,
                    'description' => 'Nama/label jalur distribusi PON.',
                    'example' => 'PON 1 Jalur Kramat',
                    'aliases' => ['label_pon', 'label', 'nama_pon', 'nama', 'name'],
                ],
                'description' => [
                    'label' => 'Deskripsi',
                    'required' => false,
                    'description' => 'Keterangan jalur feeder PON (opsional).',
                    'example' => 'Feeder menuju Kelurahan Kramat Utara',
                    'aliases' => ['deskripsi', 'keterangan', 'description'],
                ],
                'is_active' => [
                    'label' => 'Status Aktif',
                    'required' => false,
                    'description' => 'aktif/nonaktif atau 1/0 (default: aktif).',
                    'example' => 'aktif',
                    'aliases' => ['status_aktif', 'status', 'is_active', 'aktif'],
                ],
            ],
            ImportEntityType::Odps => [
                'olt_code' => [
                    'label' => 'Kode OLT',
                    'required' => true,
                    'description' => 'Kode OLT induk untuk membedakan nomor PON lintas OLT.',
                    'example' => 'OLT-MGL-01',
                    'aliases' => ['kode_olt', 'olt_code', 'olt'],
                ],
                'pon_number' => [
                    'label' => 'Nomor PON',
                    'required' => true,
                    'description' => 'Nomor PON pada OLT induk yang sudah terdaftar.',
                    'example' => 'PON-1',
                    'aliases' => ['nomor_pon', 'pon_number', 'no_pon', 'pon'],
                ],
                'code' => [
                    'label' => 'Kode ODP',
                    'required' => true,
                    'description' => 'Kode unik ODP, maksimal 64 karakter (otomatis uppercase).',
                    'example' => 'ODP-KRM-01',
                    'aliases' => ['kode_odp', 'odp_code', 'odp', 'kode', 'code'],
                ],
                'name' => [
                    'label' => 'Nama ODP',
                    'required' => true,
                    'description' => 'Nama atau label identifikasi ODP.',
                    'example' => 'ODP Kramat RT 02',
                    'aliases' => ['nama_odp', 'odp_name', 'nama', 'name'],
                ],
                'port_capacity' => [
                    'label' => 'Kapasitas Port',
                    'required' => true,
                    'description' => 'Jumlah port fisik (1 s.d. 64), sistem otomatis membuat record port.',
                    'example' => '8',
                    'aliases' => ['kapasitas_port', 'port_capacity', 'kapasitas', 'jumlah_port', 'capacity'],
                ],
                'status' => [
                    'label' => 'Status ODP',
                    'required' => false,
                    'description' => 'active, maintenance, atau inactive (default: active).',
                    'example' => 'active',
                    'aliases' => ['status_odp', 'status'],
                ],
                'address' => [
                    'label' => 'Alamat Lokasi',
                    'required' => false,
                    'description' => 'Alamat atau patokan tiang lokasi ODP.',
                    'example' => 'Jl. Pahlawan Gang 3, Tiang PLN No. 4',
                    'aliases' => ['alamat', 'alamat_lokasi', 'address', 'lokasi'],
                ],
                'location_hint' => [
                    'label' => 'Petunjuk Lokasi',
                    'required' => false,
                    'description' => 'Patokan lapangan tambahan (opsional).',
                    'example' => 'Dekat pos kamling',
                    'aliases' => ['petunjuk_lokasi', 'location_hint', 'patokan'],
                ],
                'coordinates' => [
                    'label' => 'Koordinat GPS',
                    'required' => false,
                    'description' => 'Salinan koordinat Google Maps format "lat, lng" (opsional).',
                    'example' => '-7.468210, 110.219450',
                    'aliases' => ['koordinat', 'coordinates', 'kordinat', 'gps', 'lat_lng', 'titik_koordinat'],
                ],
                'latitude' => [
                    'label' => 'Latitude (Opsional)',
                    'required' => false,
                    'description' => 'Latitude (-90 s.d. 90) bila dipisah dari longitude.',
                    'example' => '-7.468210',
                    'aliases' => ['latitude', 'lat'],
                ],
                'longitude' => [
                    'label' => 'Longitude (Opsional)',
                    'required' => false,
                    'description' => 'Longitude (-180 s.d. 180) bila dipisah dari latitude.',
                    'example' => '110.219450',
                    'aliases' => ['longitude', 'lng', 'lon', 'long'],
                ],
                'description' => [
                    'label' => 'Deskripsi',
                    'required' => false,
                    'description' => 'Catatan tambahan tentang ODP (opsional).',
                    'example' => 'Splitter 1:8 pemasangan tahap 1',
                    'aliases' => ['deskripsi', 'keterangan', 'description'],
                ],
            ],
            ImportEntityType::Customers => [
                'area_code' => [
                    'label' => 'Kode Wilayah',
                    'required' => false,
                    'description' => 'Kode wilayah pelanggan (wajib jika ODP belum diisi; jika terhubung ODP akan mengikuti wilayah ODP).',
                    'example' => 'MGL-UTR',
                    'aliases' => ['kode_wilayah', 'area_code', 'wilayah', 'area'],
                ],
                'name' => [
                    'label' => 'Nama Lengkap',
                    'required' => true,
                    'description' => 'Nama lengkap pelanggan.',
                    'example' => 'Budi Santoso',
                    'aliases' => ['nama_lengkap', 'nama_pelanggan', 'pelanggan', 'nama', 'name', 'customer_name'],
                ],
                'phone' => [
                    'label' => 'Nomor HP',
                    'required' => false,
                    'description' => 'Nomor telepon/WhatsApp pelanggan.',
                    'example' => '081234567890',
                    'aliases' => ['nomor_hp', 'no_hp', 'hp', 'telepon', 'telp', 'phone', 'wa'],
                ],
                'email' => [
                    'label' => 'Email',
                    'required' => false,
                    'description' => 'Alamat email valid pelanggan (opsional).',
                    'example' => 'budi@contoh.id',
                    'aliases' => ['email', 'surel'],
                ],
                'address' => [
                    'label' => 'Alamat Pemasangan',
                    'required' => true,
                    'description' => 'Alamat lengkap lokasi rumah/tempat pelanggan.',
                    'example' => 'Perum Kramat Indah Blok B-12',
                    'aliases' => ['alamat_pemasangan', 'alamat', 'address', 'lokasi'],
                ],
                'coordinates' => [
                    'label' => 'Koordinat GPS',
                    'required' => false,
                    'description' => 'Salinan koordinat Google Maps format "lat, lng" (opsional).',
                    'example' => '-7.468500, 110.219800',
                    'aliases' => ['koordinat', 'coordinates', 'kordinat', 'gps', 'lat_lng', 'titik_koordinat'],
                ],
                'latitude' => [
                    'label' => 'Latitude (Opsional)',
                    'required' => false,
                    'description' => 'Latitude (-90 s.d. 90) bila dipisah dari longitude.',
                    'example' => '-7.468500',
                    'aliases' => ['latitude', 'lat'],
                ],
                'longitude' => [
                    'label' => 'Longitude (Opsional)',
                    'required' => false,
                    'description' => 'Longitude (-180 s.d. 180) bila dipisah dari latitude.',
                    'example' => '110.219800',
                    'aliases' => ['longitude', 'lng', 'lon', 'long'],
                ],
                'service_package' => [
                    'label' => 'Paket Layanan',
                    'required' => false,
                    'description' => 'Nama paket internet pelanggan (opsional).',
                    'example' => '20 Mbps Home',
                    'aliases' => ['paket_layanan', 'paket', 'service_package', 'bandwidth'],
                ],
                'status' => [
                    'label' => 'Status Pelanggan',
                    'required' => false,
                    'description' => 'active, pending, isolated, atau inactive (default: active jika isi ODP & port, pending jika tanpa port).',
                    'example' => 'active',
                    'aliases' => ['status_pelanggan', 'status'],
                ],
                'installed_at' => [
                    'label' => 'Tanggal Pasang',
                    'required' => false,
                    'description' => 'Format YYYY-MM-DD (opsional).',
                    'example' => '2026-12-01',
                    'aliases' => ['tanggal_pasang', 'tanggal_pemasangan', 'installed_at', 'tgl_pasang'],
                ],
                'odp_code' => [
                    'label' => 'Kode ODP',
                    'required' => false,
                    'description' => 'Kode ODP tujuan koneksi (wajib jika menghubungkan ke port ODP).',
                    'example' => 'ODP-KRM-01',
                    'aliases' => ['kode_odp', 'odp_code', 'odp'],
                ],
                'port_number' => [
                    'label' => 'Nomor Port ODP',
                    'required' => false,
                    'description' => 'Nomor port available pada ODP tujuan (1 s.d. 64).',
                    'example' => '1',
                    'aliases' => ['nomor_port', 'port_number', 'no_port', 'port'],
                ],
                'onu_serial_number' => [
                    'label' => 'SN ONU/ONT',
                    'required' => false,
                    'description' => 'Serial number perangkat ONU/ONT (unik, opsional).',
                    'example' => 'ZTEGC1234567',
                    'aliases' => ['sn_onu', 'onu_serial_number', 'sn', 'serial_number', 'mac_sn'],
                ],
                'mac_address' => [
                    'label' => 'MAC Address',
                    'required' => false,
                    'description' => 'MAC address perangkat pelanggan (opsional).',
                    'example' => 'AA:BB:CC:DD:EE:01',
                    'aliases' => ['mac_address', 'mac'],
                ],
                'notes' => [
                    'label' => 'Catatan',
                    'required' => false,
                    'description' => 'Catatan pemasangan non-rahasia (jangan isi password/kredensial).',
                    'example' => 'Pemasangan dropcore 75m',
                    'aliases' => ['catatan', 'keterangan', 'notes'],
                ],
            ],
        };
    }

    /**
     * Fields shown in downloadable Excel templates (combined `coordinates` instead of split lat/lng columns).
     *
     * @return array<string, array{
     *     label: string,
     *     required: bool,
     *     description: string,
     *     example: string,
     *     aliases: list<string>
     * }>
     */
    public function templateFieldsFor(ImportEntityType $entityType): array
    {
        return collect($this->fieldsFor($entityType))
            ->except(['latitude', 'longitude'])
            ->all();
    }

    /**
     * Suggest default column mapping between target field keys and Excel header labels.
     *
     * @param  list<string>  $headers
     * @return array<string, string|null>
     */
    public function suggestMapping(ImportEntityType $entityType, array $headers): array
    {
        $normalizedHeaders = [];

        foreach ($headers as $header) {
            if ($this->isSensitiveCredentialHeader($header)) {
                continue;
            }

            $normalizedHeaders[$this->normalizeHeader($header)] = $header;
        }

        $mapping = [];

        foreach ($this->fieldsFor($entityType) as $field => $meta) {
            $matched = null;
            $candidates = array_unique(array_merge(
                [$field, $meta['label']],
                $meta['aliases'],
            ));

            foreach ($candidates as $candidate) {
                $norm = $this->normalizeHeader($candidate);

                if (isset($normalizedHeaders[$norm])) {
                    $matched = $normalizedHeaders[$norm];
                    break;
                }
            }

            $mapping[$field] = $matched;
        }

        return $mapping;
    }

    public function isSensitiveCredentialHeader(string $header): bool
    {
        $normalized = strtolower(trim(str_replace('_', ' ', $header)));

        if ($normalized === '') {
            return false;
        }

        foreach (self::CREDENTIAL_HEADER_KEYWORDS as $keyword) {
            if (str_contains($normalized, trim($keyword))) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<array<string, string>>  $rawSampleRows
     * @return list<string>
     */
    public function detectWorkbookWarnings(ImportEntityType $entityType, string $sheetName, array $headers, array $rawSampleRows = []): array
    {
        $warnings = [];
        $sheetLower = strtolower(trim($sheetName));

        foreach (self::RECAP_SHEET_PATTERNS as $pattern) {
            if (str_contains($sheetLower, $pattern)) {
                $warnings[] = "Sheet \"{$sheetName}\" terdeteksi sebagai sheet rekapitulasi/operasional ({$pattern}). Pastikan bukan menimpa master data dengan sheet rekap angka.";
                break;
            }
        }

        if ($entityType === ImportEntityType::Customers && str_contains($sheetLower, 'odp')) {
            $warnings[] = "Anda memilih import Pelanggan pada sheet \"{$sheetName}\". Pastikan sheet ini benar-benar berisi daftar pelanggan per baris, bukan rekap kapasitas ODP.";
        }

        $blockedHeaders = [];

        foreach ($headers as $header) {
            if ($this->isSensitiveCredentialHeader($header)) {
                $blockedHeaders[] = $header;
            }
        }

        if ($blockedHeaders !== []) {
            $list = implode(', ', $blockedHeaders);
            $warnings[] = "Kolom kredensial sensitif terdeteksi ({$list}) dan diblokir otomatis demi keamanan sesuai PRD.";
        }

        foreach ($rawSampleRows as $row) {
            $joined = strtolower(implode(' ', array_values($row)));

            if (str_contains($joined, 'data statistik berdasarkan angka') || str_contains($joined, 'superadmin onu')) {
                $warnings[] = 'Baris awal file tampak berisi header statistik/rekap atau kredensial perangkat. Periksa kembali sheet yang dipilih.';
                break;
            }
        }

        return $warnings;
    }

    public function normalizeHeader(string $value): string
    {
        $clean = strtolower(trim($value));
        $clean = preg_replace('/[^a-z0-9]+/', '_', $clean) ?? '';

        return trim($clean, '_');
    }
}

<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\ImportBatchStatus;
use App\Enums\ImportEntityType;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Livewire\ImportExport\ImportWizard;
use App\Livewire\ImportExport\Index as ImportExportIndex;
use App\Livewire\ImportExport\ShowBatch;
use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\Customer;
use App\Models\CustomerConnectionHistory;
use App\Models\ImportBatch;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\User;
use App\Services\Excel\EntityImportService;
use App\Services\OdpCapacityService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class ImportAndExportTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $teknisi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->admin = $this->createUserWithRole('admin', 'admin@simftth.test');
        $this->operator = $this->createUserWithRole('operator', 'operator@simftth.test');
        $this->teknisi = $this->createUserWithRole('teknisi', 'teknisi@simftth.test');
    }

    public function test_rbac_restricts_import_export_routes_and_components_to_authorized_roles(): void
    {
        $this->get(route('import-export.index'))->assertRedirect(route('login'));

        $this->actingAs($this->operator)
            ->get(route('import-export.index'))
            ->assertForbidden();

        $this->actingAs($this->teknisi)
            ->get(route('import-export.index'))
            ->assertForbidden();

        $this->actingAs($this->operator)
            ->get(route('import-export.template', 'areas'))
            ->assertForbidden();

        $this->actingAs($this->teknisi)
            ->get(route('import-export.export', 'customers'))
            ->assertForbidden();

        Livewire::actingAs($this->operator)
            ->test(ImportWizard::class)
            ->assertForbidden();

        $this->actingAs($this->admin)
            ->get(route('import-export.index'))
            ->assertOk()
            ->assertSee('Import dan Export Data Excel');
    }

    public function test_admin_can_download_valid_templates_for_all_entities(): void
    {
        foreach (ImportEntityType::cases() as $entity) {
            $response = $this->actingAs($this->admin)
                ->get(route('import-export.template', $entity->value));

            $response->assertOk();
            $spreadsheet = $this->loadSpreadsheetFromResponse($response);

            $this->assertSame(['Template', 'Panduan'], $spreadsheet->getSheetNames());

            $headers = $spreadsheet->getSheetByName('Template')->toArray()[0] ?? [];
            $this->assertNotContains('customer_code', $headers);
            $this->assertNotContains('latitude', $headers);
            $this->assertNotContains('longitude', $headers);

            if (in_array($entity, [ImportEntityType::Olts, ImportEntityType::Odps, ImportEntityType::Customers], true)) {
                $this->assertContains('coordinates', $headers);
            }
        }
    }

    public function test_wizard_preview_does_not_write_data_and_execution_imports_master_hierarchy_with_duplicate_rejection(): void
    {
        Storage::fake('local');

        Area::query()->create([
            'code' => 'EXISTING-01',
            'name' => 'Wilayah Existing',
            'is_active' => true,
        ]);

        // 1. Import Areas via Livewire Wizard
        $areaWorkbook = $this->makeUploadedWorkbook('areas.xlsx', [
            'Wilayah' => [
                ['kode_wilayah', 'nama_wilayah', 'deskripsi', 'status'],
                ['MGL-UTR', 'Magelang Utara', 'Cluster utara', 'aktif'],
                ['MGL-SLT', 'Magelang Selatan', 'Cluster selatan', 'aktif'],
                ['EXISTING-01', 'Duplikat DB', 'Harus ditolak', 'aktif'],
                ['MGL-UTR', 'Duplikat File', 'Harus ditolak', 'aktif'],
                ['', 'Tanpa Kode', 'Harus gagal validasi', 'aktif'],
            ],
        ]);

        $wizard = Livewire::actingAs($this->admin)
            ->test(ImportWizard::class)
            ->set('entityType', ImportEntityType::Areas->value)
            ->set('upload', $areaWorkbook)
            ->call('processUpload')
            ->assertSet('availableSheets', ['Wilayah'])
            ->assertSet('selectedSheet', 'Wilayah')
            ->call('generatePreview')
            ->assertSet('isAnalyzed', true)
            ->assertSet('previewReport.total_rows', 5)
            ->assertSet('previewReport.valid_rows', 2)
            ->assertSet('previewReport.error_rows', 3);

        // Dry-run preview MUST NOT persist anything yet
        $this->assertDatabaseMissing('areas', ['code' => 'MGL-UTR']);
        $this->assertDatabaseCount('import_batches', 0);

        $wizard->call('executeImport')
            ->assertRedirect();

        $this->assertDatabaseHas('areas', ['code' => 'MGL-UTR', 'name' => 'Magelang Utara']);
        $this->assertDatabaseHas('areas', ['code' => 'MGL-SLT', 'name' => 'Magelang Selatan']);
        $this->assertDatabaseCount('areas', 3);

        $areaBatch = ImportBatch::query()->latest('id')->firstOrFail();
        $this->assertSame(ImportBatchStatus::CompletedWithErrors, $areaBatch->status);
        $this->assertSame(2, $areaBatch->imported_rows);
        $this->assertSame(2, $areaBatch->skipped_rows);
        $this->assertSame(1, $areaBatch->failed_rows);
        $this->assertDatabaseCount('import_errors', 3);

        // 2. Import OLTs with single Google Maps coordinates column & validation errors
        $oltPath = $this->storeWorkbook('olts.xlsx', [
            'OLT' => [
                ['kode_wilayah', 'kode_olt', 'nama_olt', 'merek', 'model', 'ip_address', 'koordinat'],
                ['MGL-UTR', 'OLT-MGL-01', 'OLT Sentral 01', 'ZTE', 'C320', '10.10.1.10', '-7.470560, 110.217780'],
                ['MGL-SLT', 'OLT-MGL-02', 'OLT Sentral 02', 'Huawei', 'MA5608T', '10.10.2.10', ''],
                ['MGL-UTR', 'OLT-BAD-IP', 'OLT IP Rusak', 'ZTE', 'C320', '999.999.1.1', '-7.47, 110.22'],
                ['MGL-UTR', 'OLT-BAD-GPS', 'OLT GPS Rusak', 'ZTE', 'C320', '10.10.1.11', '-95.0, 110.22'],
            ],
        ]);

        /** @var EntityImportService $importService */
        $importService = app(EntityImportService::class);
        $oltBatch = $importService->execute(
            ImportEntityType::Olts,
            'olts.xlsx',
            $oltPath,
            'OLT',
            [
                'area_code' => 'kode_wilayah',
                'code' => 'kode_olt',
                'name' => 'nama_olt',
                'brand' => 'merek',
                'model' => 'model',
                'ip_address' => 'ip_address',
                'coordinates' => 'koordinat',
            ],
            $this->admin,
        );

        $this->assertSame(2, $oltBatch->imported_rows);
        $this->assertSame(2, $oltBatch->failed_rows);
        $this->assertDatabaseHas('olts', [
            'code' => 'OLT-MGL-01',
            'latitude' => '-7.470560',
            'longitude' => '110.217780',
        ]);

        // 3. Import PONs: same pon_number allowed across different OLTs, duplicate within same OLT rejected
        $ponPath = $this->storeWorkbook('pons.xlsx', [
            'PON' => [
                ['kode_olt', 'nomor_pon', 'label_pon'],
                ['OLT-MGL-01', 'PON-1', 'Jalur Kramat'],
                ['OLT-MGL-02', 'PON-1', 'Jalur Tidar'],
                ['OLT-MGL-01', 'PON-1', 'Duplikat OLT sama'],
            ],
        ]);

        $ponBatch = $importService->execute(
            ImportEntityType::Pons,
            'pons.xlsx',
            $ponPath,
            'PON',
            [
                'olt_code' => 'kode_olt',
                'pon_number' => 'nomor_pon',
                'label' => 'label_pon',
            ],
            $this->admin,
        );

        $this->assertSame(2, $ponBatch->imported_rows);
        $this->assertSame(1, $ponBatch->skipped_rows);
        $this->assertDatabaseCount('pons', 2);

        // 4. Import ODPs: auto-generates exact OdpPort records via OdpService
        $odpPath = $this->storeWorkbook('odps.xlsx', [
            'ODP' => [
                ['kode_olt', 'nomor_pon', 'kode_odp', 'nama_odp', 'kapasitas_port', 'status', 'koordinat'],
                ['OLT-MGL-01', 'PON-1', 'ODP-KRM-01', 'ODP Kramat 01', '8', 'active', '-7.468210, 110.219450'],
                ['OLT-MGL-02', 'PON-1', 'ODP-TDR-01', 'ODP Tidar 01', '4', 'maintenance', '-7.490000, 110.220000'],
                ['OLT-MGL-01', 'PON-99', 'ODP-INVALID', 'ODP PON Hilang', '8', 'active', ''],
            ],
        ]);

        $odpBatch = $importService->execute(
            ImportEntityType::Odps,
            'odps.xlsx',
            $odpPath,
            'ODP',
            [
                'olt_code' => 'kode_olt',
                'pon_number' => 'nomor_pon',
                'code' => 'kode_odp',
                'name' => 'nama_odp',
                'port_capacity' => 'kapasitas_port',
                'status' => 'status',
                'coordinates' => 'koordinat',
            ],
            $this->admin,
        );

        $this->assertSame(2, $odpBatch->imported_rows);
        $this->assertSame(1, $odpBatch->failed_rows);

        $odpKramat = Odp::query()->where('code', 'ODP-KRM-01')->firstOrFail();
        $this->assertSame(8, $odpKramat->ports()->count());
        $this->assertDatabaseCount('odp_ports', 12);
    }

    public function test_customer_import_connects_ports_safely_prevents_conflicts_and_updates_odp_capacity(): void
    {
        Storage::fake('local');

        $area = Area::query()->create(['code' => 'MGL-01', 'name' => 'Magelang Tengah', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-01', 'name' => 'OLT 01', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 'PON-1', 'label' => 'PON 1', 'is_active' => true]);
        $odp = Odp::query()->create([
            'area_id' => $area->id,
            'pon_id' => $pon->id,
            'code' => 'ODP-01',
            'name' => 'ODP 01',
            'port_capacity' => 4,
            'status' => OdpStatus::Active,
        ]);

        $port1 = OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 1, 'status' => OdpPortStatus::Available]);
        $port2 = OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 2, 'status' => OdpPortStatus::Reserved, 'reserved_for' => 'VIP']);
        $port3 = OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 3, 'status' => OdpPortStatus::Damaged]);
        $port4 = OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 4, 'status' => OdpPortStatus::Available]);

        $existingCustomer = Customer::query()->create([
            'area_id' => $area->id,
            'name' => 'Pelanggan Lama',
            'phone' => '081111111111',
            'address' => 'Jl. Sudirman 1',
            'status' => CustomerStatus::Pending,
            'onu_serial_number' => 'SN-EXISTING-1',
        ]);
        $this->assertNotNull($existingCustomer);

        $path = $this->storeWorkbook('customers.xlsx', [
            'Pelanggan' => [
                ['kode_wilayah', 'nama_lengkap', 'nomor_hp', 'alamat_pemasangan', 'koordinat', 'paket_layanan', 'status', 'tanggal_pasang', 'kode_odp', 'nomor_port', 'sn_onu', 'catatan'],
                ['MGL-01', 'Budi Santoso', '081234567890', 'Jl. Merapi 10', '-7.471, 110.218', '20 Mbps', 'active', '2026-12-05', 'ODP-01', '1', 'SN-BUDI-01', 'Instalasi normal'],
                ['MGL-01', 'Siti Aminah', '081299998888', 'Jl. Merbabu 12', '', '15 Mbps', 'pending', '', '', '', '', 'Menunggu penarikan kabel'],
                ['MGL-01', 'Konflik Port 1', '081200001111', 'Jl. Mawar 1', '', '20 Mbps', 'active', '', 'ODP-01', '1', 'SN-KONFLIK-1', 'Port 1 sudah dipakai Budi di file yang sama'],
                ['MGL-01', 'Port Reserved', '081200002222', 'Jl. Mawar 2', '', '20 Mbps', 'active', '', 'ODP-01', '2', 'SN-RES-2', 'Tidak boleh masuk port reserved'],
                ['MGL-01', 'Port Damaged', '081200003333', 'Jl. Mawar 3', '', '20 Mbps', 'active', '', 'ODP-01', '3', 'SN-DMG-3', 'Tidak boleh masuk port damaged'],
                ['MGL-01', 'Pelanggan Lama', '081111111111', 'Jl. Sudirman 1', '', '10 Mbps', 'pending', '', '', '', '', 'Duplikat identitas DB'],
                ['MGL-01', 'SN Duplikat', '081255556666', 'Jl. Kenanga 9', '', '10 Mbps', 'pending', '', '', '', 'SN-EXISTING-1', 'Duplikat SN ONU'],
            ],
        ]);

        /** @var EntityImportService $importService */
        $importService = app(EntityImportService::class);
        $batch = $importService->execute(
            ImportEntityType::Customers,
            'customers.xlsx',
            $path,
            'Pelanggan',
            [
                'area_code' => 'kode_wilayah',
                'name' => 'nama_lengkap',
                'phone' => 'nomor_hp',
                'address' => 'alamat_pemasangan',
                'coordinates' => 'koordinat',
                'service_package' => 'paket_layanan',
                'status' => 'status',
                'installed_at' => 'tanggal_pasang',
                'odp_code' => 'kode_odp',
                'port_number' => 'nomor_port',
                'onu_serial_number' => 'sn_onu',
                'notes' => 'catatan',
            ],
            $this->admin,
        );

        $this->assertSame(2, $batch->imported_rows);
        $this->assertSame(2, $batch->skipped_rows);
        $this->assertSame(3, $batch->failed_rows);

        $budi = Customer::query()->where('name', 'Budi Santoso')->firstOrFail();
        $this->assertSame(CustomerStatus::Active, $budi->status);
        $this->assertSame($port1->id, $budi->odp_port_id);

        $this->assertSame(OdpPortStatus::Occupied, $port1->fresh()->status);
        $this->assertSame(OdpPortStatus::Reserved, $port2->fresh()->status);
        $this->assertSame(OdpPortStatus::Damaged, $port3->fresh()->status);
        $this->assertSame(OdpPortStatus::Available, $port4->fresh()->status);

        $this->assertSame(1, CustomerConnectionHistory::query()->where('customer_id', $budi->id)->count());

        $metrics = app(OdpCapacityService::class)->calculateForOdp($odp);
        $this->assertSame(4, $metrics['total_ports']);
        $this->assertSame(1, $metrics['occupied_ports']);
        $this->assertSame(1, $metrics['reserved_ports']);
        $this->assertSame(1, $metrics['damaged_ports']);
        $this->assertSame(1, $metrics['available_ports']);

        // Verify ShowBatch page + failed rows download
        $this->actingAs($this->admin)
            ->get(route('import-export.batches.show', $batch))
            ->assertOk()
            ->assertSee('customers.xlsx')
            ->assertSee('Laporan Kesalahan Per Baris');

        $errorDownload = $this->actingAs($this->admin)
            ->get(route('import-export.batches.errors', $batch));

        $errorDownload->assertOk();
        $errSheet = $this->loadSpreadsheetFromResponse($errorDownload)->getActiveSheet()->toArray();
        $this->assertCount(6, $errSheet); // 1 header + 5 error rows
        $this->assertContains('pesan_error', $errSheet[0]);

        Livewire::actingAs($this->admin)
            ->test(ShowBatch::class, ['batch' => $batch])
            ->assertSee('Konflik Port 1');

        Livewire::actingAs($this->admin)
            ->test(ImportExportIndex::class)
            ->assertSee('customers.xlsx');
    }

    public function test_credential_columns_and_recap_sheets_are_blocked_and_flagged(): void
    {
        Storage::fake('local');

        $path = $this->storeWorkbook('odp_full_credentials.xlsx', [
            'ODP FULL' => [
                ['ODP', 'NAMA PELANGGAN', 'USER PELANGGAN', 'PASSWORD MIKROTIK', 'SUPERADMIN'],
                ['ODP-01', 'Budi', 'budi@home', 'rahasia123', 'adm123'],
            ],
        ]);

        /** @var EntityImportService $importService */
        $importService = app(EntityImportService::class);

        $analysis = $importService->analyze(
            ImportEntityType::Customers,
            $path,
            'ODP FULL',
            ['name' => 'NAMA PELANGGAN', 'address' => 'ODP'],
        );

        $this->assertNotEmpty($analysis['warnings']);
        $joinedWarnings = implode(' ', $analysis['warnings']);
        $this->assertStringContainsString('ODP FULL', $joinedWarnings);
        $this->assertStringContainsString('kredensial sensitif', strtolower($joinedWarnings));

        $this->expectException(ValidationException::class);
        $importService->analyze(
            ImportEntityType::Customers,
            $path,
            'ODP FULL',
            ['name' => 'NAMA PELANGGAN', 'notes' => 'PASSWORD MIKROTIK'],
        );
    }

    public function test_admin_can_export_all_six_entities_with_accurate_data_and_activity_log(): void
    {
        $area = Area::query()->create(['code' => 'MGL-01', 'name' => 'Magelang Utara', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-01', 'name' => 'OLT Utama', 'latitude' => '-7.470000', 'longitude' => '110.210000', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 'PON-1', 'label' => 'Feeder 1', 'is_active' => true]);
        $odp = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'code' => 'ODP-01', 'name' => 'ODP 01', 'port_capacity' => 2, 'status' => OdpStatus::Active]);
        $port1 = OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 2, 'status' => OdpPortStatus::Available]);
        Customer::query()->create([
            'area_id' => $area->id,
            'odp_port_id' => $port1->id,
            'name' => 'Andi Wijaya',
            'phone' => '081234000999',
            'address' => 'Jl. Diponegoro 5',
            'status' => CustomerStatus::Active,
        ]);

        foreach (['areas', 'olts', 'pons', 'odps', 'ports', 'customers'] as $entity) {
            $response = $this->actingAs($this->admin)
                ->get(route('import-export.export', $entity));

            $response->assertOk();
            $rows = $this->loadSpreadsheetFromResponse($response)->getActiveSheet()->toArray();
            $this->assertGreaterThanOrEqual(2, count($rows), "Export {$entity} must have header and at least one data row.");
        }

        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $this->admin->id,
            'action' => 'export.downloaded',
        ]);
        $this->assertSame(6, ActivityLog::query()->where('action', 'export.downloaded')->count());
    }

    private function createUserWithRole(string $role, string $email): User
    {
        $user = User::query()->create([
            'name' => ucfirst($role).' Test',
            'email' => $email,
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }

    /**
     * @param  array<string, list<list<string>>>  $sheets
     */
    private function storeWorkbook(string $filename, array $sheets): string
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->removeSheetByIndex(0);

        foreach ($sheets as $title => $rows) {
            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle($title);
            $sheet->fromArray($rows, null, 'A1');
        }

        $relativePath = 'imports/test_'.uniqid('', true).'_'.$filename;
        $fullPath = Storage::disk('local')->path($relativePath);

        if (! is_dir(dirname($fullPath))) {
            mkdir(dirname($fullPath), 0777, true);
        }

        $writer = new Xlsx($spreadsheet);
        $writer->save($fullPath);
        $spreadsheet->disconnectWorksheets();

        return $relativePath;
    }

    /**
     * @param  array<string, list<list<string>>>  $sheets
     */
    private function makeUploadedWorkbook(string $filename, array $sheets): UploadedFile
    {
        $relativePath = $this->storeWorkbook($filename, $sheets);
        $fullPath = Storage::disk('local')->path($relativePath);

        return UploadedFile::fake()->createWithContent(
            $filename,
            (string) file_get_contents($fullPath),
        );
    }

    private function loadSpreadsheetFromResponse($response): Spreadsheet
    {
        $baseResponse = $response->baseResponse;
        $this->assertInstanceOf(BinaryFileResponse::class, $baseResponse);

        return IOFactory::load($baseResponse->getFile()->getPathname());
    }
}

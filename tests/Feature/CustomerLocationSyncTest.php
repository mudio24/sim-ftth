<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Models\Area;
use App\Models\Customer;
use App\Models\ImportBatch;
use App\Models\ImportError;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\OpticalPowerHistory;
use App\Models\Pon;
use App\Models\User;
use App\Services\Excel\CustomerLocationSyncService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class CustomerLocationSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_sync_enriches_existing_customers_fixes_java_coords_skips_duplicates_and_is_idempotent(): void
    {
        $admin = User::factory()->create(['email' => 'admin-sync@test.local']);
        $admin->assignRole('admin');

        $pmk = Area::create(['code' => 'PMK', 'name' => 'Pamanukan', 'is_active' => true]);
        $pnb = Area::create(['code' => 'PNB', 'name' => 'Pondok Bali', 'is_active' => true]);
        $psk = Area::create(['code' => 'PSK', 'name' => 'Pusaka', 'is_active' => true]);
        $ptr = Area::create(['code' => 'PTR', 'name' => 'Patrol', 'is_active' => true]);

        $olt = Olt::create([
            'area_id' => $pmk->id,
            'code' => 'OLT-PMK-1',
            'name' => 'OLT Pamanukan 1',
            'is_active' => true,
        ]);
        $pon1 = Pon::create([
            'olt_id' => $olt->id,
            'pon_number' => 7,
            'label' => 'PON 7',
            'is_active' => true,
        ]);
        $odpLalanggen = Odp::create([
            'area_id' => $pmk->id,
            'pon_id' => $pon1->id,
            'code' => 'ODP-PMK-01',
            'name' => 'ODP 5 PON 7 — MASJID LALANGGEN',
            'total_ports' => 8,
            'status' => OdpStatus::Active,
        ]);
        $odpPilang = Odp::create([
            'area_id' => $pmk->id,
            'pon_id' => $pon1->id,
            'code' => 'ODP-PMK-02',
            'name' => 'ODP 2 PON 8 — BLOK PILANG V',
            'total_ports' => 8,
            'status' => OdpStatus::Active,
        ]);
        $odpIqbal = Odp::create([
            'area_id' => $pmk->id,
            'pon_id' => $pon1->id,
            'code' => 'ODP-PMK-03',
            'name' => 'ODP 2 PON 3 — Dekat Bani Iqbal',
            'total_ports' => 8,
            'status' => OdpStatus::Active,
        ]);

        $port1 = OdpPort::create(['odp_id' => $odpLalanggen->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        $port2 = OdpPort::create(['odp_id' => $odpLalanggen->id, 'port_number' => 2, 'status' => OdpPortStatus::Occupied]);
        $port3 = OdpPort::create(['odp_id' => $odpPilang->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        $port4 = OdpPort::create(['odp_id' => $odpIqbal->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);

        // Existing active customer in PMK (will be enriched from PAMANUKAN sheet)
        $existingPmk = Customer::create([
            'area_id' => $pmk->id,
            'odp_port_id' => $port1->id,
            'name' => 'ARIE TRI YANA',
            'status' => CustomerStatus::Active,
        ]);

        // Existing active customer in PMK who appears in PONBAL sheet (cross-area confirmed by ODP)
        $crossAreaCustomer = Customer::create([
            'area_id' => $pmk->id,
            'odp_port_id' => $port2->id,
            'name' => 'IMANSYAH',
            'status' => CustomerStatus::Active,
        ]);

        // Two customers named RINA to test conflict detection
        $rinaPilang = Customer::create([
            'area_id' => $pmk->id,
            'odp_port_id' => $port3->id,
            'name' => 'RINA',
            'status' => CustomerStatus::Active,
            'notes' => 'Link Google Maps: https://maps.app.goo.gl/rinaPilangUrl',
        ]);
        $rinaIqbal = Customer::create([
            'area_id' => $pmk->id,
            'odp_port_id' => $port4->id,
            'name' => 'RINA',
            'status' => CustomerStatus::Active,
        ]);

        // Build temporary Excel file mirroring LOKASI FTTH ODP.xlsx
        $spreadsheet = new Spreadsheet;
        $menu = $spreadsheet->getActiveSheet();
        $menu->setTitle('MENU UTAMA');
        $menu->fromArray([['MENU', 'ICON'], ['PAMANUKAN', 'icon.png']]);

        $pmkSheet = $spreadsheet->createSheet();
        $pmkSheet->setTitle('PAMANUKAN');
        $pmkSheet->fromArray([
            ['halimah', 'TEMPAT TINGGAL / DOMISILI', 'LETAK ODP', 'REDAMAN PELANGGAN', 'LOKASI PELANGGAN', 'FOTO KTP'],
            ['ARIE TRI YANA', 'Dusun Kaum RT 01 RW 02 Pamanukan', 'ODP 5 PON 7', '-23.87', 'https://maps.app.goo.gl/arieLink123', 'KTP_ARIE.jpg'],
            ['RINA', 'Dusun Konflik', 'ODP 2 G8P3 Dekat Bani Iqbal 2', 'https://maps.app.goo.gl/wrongRedaman', 'https://maps.app.goo.gl/rinaPilangUrl', 'KTP_RINA.jpg'],
            ['ANDRI FOTOCOPY', 'Blok Ban Pamanukan', 'OFF', '', 'NO', 'KTP_ANDRI.jpg'],
            ['KHAIRUN NADA', 'Dusun Gudang Garam', 'ODP 3 G16P8', '', 'HTTP', ''],
            ['KHAIRUN NADA', 'Dusun Gudang Garam Duplikat', 'ODP 3 G16P8', '', '', ''],
        ]);

        $pnbSheet = $spreadsheet->createSheet();
        $pnbSheet->setTitle('PONBAL');
        $pnbSheet->fromArray([
            ['NAMA PELANGGAN', 'TEMPAT TINGGAL / DOMISILI', 'LETAK ODP', 'REDAMAN PELANGGAN', 'LOKASI PELANGGAN', 'LATITUDE , LONGITUDE'],
            ['IMANSYAH', 'Dusun Pangarengan RT 01', 'ODP 6 G8P7 Masjid Lalanggen', '-19.50', 'https://maps.app.goo.gl/imanLink', '-6.2249123, 107.8266596'],
            ['RANISAH', 'Dusun Pancer Kulon', '', '', 'google.com/maps?q=-6.2145699,107.8229476&z=17&hl=id', '6.214570, 107.822948'],
        ]);

        $pskSheet = $spreadsheet->createSheet();
        $pskSheet->setTitle('PUSAKA');
        $pskSheet->fromArray([
            ['NAMA LENGKAP', 'TEMPAT TINGGAL / DOMISILI', 'LETAK ODP', 'REDAMAN PELANGGAN', 'LOKASI PELANGGAN'],
            ['SUKARI', 'Dusun Bondan RT 02', 'ODP 1 PON 1', '-18', 'laka serloke'],
        ]);

        $ptrSheet = $spreadsheet->createSheet();
        $ptrSheet->setTitle('PATROL');
        $ptrSheet->fromArray([
            ['NAMA LENGKAP', 'TEMPAT TINGGAL / DOMISILI', 'LETAK ODP', 'LOKASI PELANGGAN'],
            ['SUPRIYANTO PATROL', 'Desa Patrol Lor RT 15', 'ODP Patrol 1', 'https://maps.app.goo.gl/patrol1'],
        ]);

        $tmpFile = tempnam(sys_get_temp_dir(), 'lokasi_sync_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tmpFile);
        $spreadsheet->disconnectWorksheets();

        try {
            $service = app(CustomerLocationSyncService::class);
            $result = $service->sync($tmpFile, $admin, false);

            $this->assertSame(9, $result['rows_scanned']);
            $this->assertSame(2, $result['customers_matched']);
            $this->assertSame(2, $result['customers_updated']);
            $this->assertSame(5, $result['customers_created']);
            $this->assertSame(1, $result['coordinates_corrected']);
            $this->assertSame(1, $result['duplicates_skipped']);
            $this->assertSame(1, $result['ambiguous_skipped']);

            // 1. Existing PMK customer enriched without touching active ODP port or importing KTP filename
            $existingPmk->refresh();
            $this->assertSame($port1->id, $existingPmk->odp_port_id);
            $this->assertSame(CustomerStatus::Active, $existingPmk->status);
            $this->assertSame('Dusun Kaum RT 01 RW 02 Pamanukan', $existingPmk->address);
            $this->assertSame('-23.87', (string) $existingPmk->rx_power_dbm);
            $this->assertStringContainsString('https://maps.app.goo.gl/arieLink123', (string) $existingPmk->notes);
            $this->assertStringNotContainsString('KTP_ARIE', (string) $existingPmk->notes);

            // 2. Cross-area customer matched by ODP hint (no duplicate created)
            $crossAreaCustomer->refresh();
            $this->assertSame(1, Customer::where('name', 'IMANSYAH')->count());
            $this->assertSame('Dusun Pangarengan RT 01', $crossAreaCustomer->address);
            $this->assertSame('-6.2249123', (string) $crossAreaCustomer->latitude);
            $this->assertSame('107.8266596', (string) $crossAreaCustomer->longitude);
            $this->assertSame('-19.50', (string) $crossAreaCustomer->rx_power_dbm);

            // 3. Java positive latitude typo corrected using Maps URL negative latitude
            $ranisah = Customer::where('name', 'RANISAH')->firstOrFail();
            $this->assertSame($pnb->id, $ranisah->area_id);
            $this->assertSame('-6.2145699', (string) $ranisah->latitude);
            $this->assertSame('107.8229476', (string) $ranisah->longitude);
            $this->assertStringContainsString('https://google.com/maps?q=-6.2145699,107.8229476&z=17&hl=id', (string) $ranisah->notes);

            // 4. OFF customer created as inactive; invalid link "NO" ignored
            $andri = Customer::where('name', 'ANDRI FOTOCOPY')->firstOrFail();
            $this->assertSame(CustomerStatus::Inactive, $andri->status);
            $this->assertStringNotContainsString('Link Google Maps:', (string) $andri->notes);

            // 5. Same-sheet duplicate created only once; invalid link "HTTP" ignored
            $this->assertSame(1, Customer::where('name', 'KHAIRUN NADA')->count());
            $khairun = Customer::where('name', 'KHAIRUN NADA')->firstOrFail();
            $this->assertStringNotContainsString('Link Google Maps:', (string) $khairun->notes);

            // 6. PUSAKA customer ignores "laka serloke" and records redaman -18.00
            $sukari = Customer::where('name', 'SUKARI')->firstOrFail();
            $this->assertSame($psk->id, $sukari->area_id);
            $this->assertSame('-18.00', (string) $sukari->rx_power_dbm);
            $this->assertStringNotContainsString('laka serloke', (string) $sukari->notes);

            // 7. PATROL customer created in PTR area with pending status
            $patrol = Customer::where('name', 'SUPRIYANTO PATROL')->firstOrFail();
            $this->assertSame($ptr->id, $patrol->area_id);
            $this->assertSame(CustomerStatus::Pending, $patrol->status);

            // 8. Conflicting RINA left untouched on both records
            $this->assertNull($rinaPilang->fresh()->address);
            $this->assertNull($rinaIqbal->fresh()->address);

            // 9. Audit tables recorded (ImportBatch, ImportError, OpticalPowerHistory)
            $this->assertSame(1, ImportBatch::count());
            $this->assertSame(2, ImportError::count());
            $this->assertSame(3, OpticalPowerHistory::where('source', 'excel_sync')->count());

            // 10. Idempotency: second run creates 0 and updates 0
            $secondRun = $service->sync($tmpFile, $admin, false);
            $this->assertSame(0, $secondRun['customers_created']);
            $this->assertSame(0, $secondRun['customers_updated']);
            $this->assertSame(7, $secondRun['customers_unchanged']);
        } finally {
            @unlink($tmpFile);
        }
    }
}

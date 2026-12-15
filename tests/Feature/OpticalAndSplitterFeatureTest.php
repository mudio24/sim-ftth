<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Livewire\Customers\CustomerForm;
use App\Livewire\Customers\Show as CustomerShow;
use App\Livewire\Odps\Index as OdpIndex;
use App\Livewire\Odps\OdpForm;
use App\Livewire\Odps\Show as OdpShow;
use App\Livewire\Pons\PonForm;
use App\Livewire\Pons\Show as PonShow;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\OpticalPowerHistory;
use App\Models\Pon;
use App\Models\User;
use App\Services\Excel\FtthMatrixWorkbookImporter;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class OpticalAndSplitterFeatureTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->admin = User::query()->create([
            'name' => 'Admin FTTH',
            'email' => 'admin@ftth.test',
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $this->admin->assignRole('admin');
    }

    public function test_pon_sfp_odp_additional_splitter_and_optical_history_trace_from_olt_to_customer(): void
    {
        $area = Area::query()->create(['code' => 'PMK', 'name' => 'Pamanukan', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-PMK-1', 'name' => 'OLT Pamanukan 1', 'is_active' => true]);

        // 1. Create PON with SFP Type & TX Power
        Livewire::actingAs($this->admin)
            ->test(PonForm::class)
            ->set('oltId', (string) $olt->id)
            ->set('ponNumber', '1')
            ->set('label', 'PON 1 Rancasari')
            ->set('sfpType', 'GPON C++')
            ->set('sfpTxPowerDbm', '6.50')
            ->call('save')
            ->assertHasNoErrors();

        $pon = Pon::query()->where('olt_id', $olt->id)->where('pon_number', 1)->firstOrFail();
        $this->assertSame('GPON C++', $pon->sfp_type);
        $this->assertSame('6.50', $pon->sfp_tx_power_dbm);

        // 2. Create ODP with Additional Splitter + IN/OUT ODP power
        Livewire::actingAs($this->admin)
            ->test(OdpForm::class)
            ->set('ponId', (string) $pon->id)
            ->set('name', 'ODP 1 Rancasari')
            ->set('code', 'ODP-PMK-P1-01')
            ->set('locationHint', 'Depan Masjid Rancasari')
            ->set('portCapacity', 10)
            ->set('status', OdpStatus::Active->value)
            ->set('hasAdditionalSplitter', true)
            ->set('additionalSplitterRatio', '1:4')
            ->set('additionalSplitterNotes', 'Tambah splitter 1:4 karena slot penuh')
            ->set('inPowerDbm', '-14.20')
            ->set('outPowerDbm', '-18.40')
            ->call('save')
            ->assertHasNoErrors();

        $odp = Odp::query()->where('code', 'ODP-PMK-P1-01')->firstOrFail();
        $this->assertTrue($odp->has_additional_splitter);
        $this->assertSame('1:4', $odp->additional_splitter_ratio);
        $this->assertSame('-14.20', $odp->in_power_dbm);
        $this->assertSame('-18.40', $odp->out_power_dbm);

        Livewire::actingAs($this->admin)
            ->test(OdpIndex::class)
            ->assertSee('Splitter 1:4');

        // 3. Create Customer with ONU Type + RX Power & connect to Port 1
        Livewire::actingAs($this->admin)
            ->test(CustomerForm::class)
            ->set('areaId', (string) $area->id)
            ->set('name', 'Siti Rahma')
            ->set('address', 'Blok Rancasari')
            ->set('onuType', 'ZTE F663')
            ->set('rxPowerDbm', '-21.50')
            ->set('macAddress', 'AA:BB:CC:DD:EE:11')
            ->call('save')
            ->assertHasNoErrors();

        $customer = Customer::query()->where('name', 'Siti Rahma')->firstOrFail();
        $port1 = OdpPort::query()->where('odp_id', $odp->id)->where('port_number', 1)->firstOrFail();
        $port1->update(['status' => OdpPortStatus::Occupied]);
        $customer->update(['odp_port_id' => $port1->id, 'status' => CustomerStatus::Active]);

        // 4. Record Optical Power Measurement via Customer Show UI and verify total loss = 6.50 - (-21.50) = 28.00 dB
        Livewire::actingAs($this->admin)
            ->test(CustomerShow::class, ['customer' => $customer])
            ->call('openOpticalModal')
            ->set('opticalOltTx', '6.50')
            ->set('opticalOdpIn', '-14.20')
            ->set('opticalOdpOut', '-18.40')
            ->set('opticalCustomerRx', '-21.50')
            ->set('opticalNotes', 'Cek berkala teknisi')
            ->call('saveOpticalMeasurement')
            ->assertHasNoErrors()
            ->assertSee('28.00 dB');

        $history = OpticalPowerHistory::query()->where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame('GPON C++', $history->sfp_type);
        $this->assertSame('6.50', $history->olt_tx_dbm);
        $this->assertSame('-14.20', $history->odp_in_dbm);
        $this->assertSame('-18.40', $history->odp_out_dbm);
        $this->assertSame('-21.50', $history->customer_rx_dbm);
        $this->assertSame('28.00', $history->total_loss_db);

        Livewire::actingAs($this->admin)->test(PonShow::class, ['pon' => $pon])->assertSee('GPON C++')->assertSee('Siti Rahma');
        Livewire::actingAs($this->admin)->test(OdpShow::class, ['odp' => $odp])->assertSee('Memakai Splitter Tambahan')->assertSee('Siti Rahma');
    }

    public function test_matrix_importer_extracts_optical_values_splitter_flags_maps_links_and_leaves_missing_fields_null(): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('PONBAL HSGQ');

        // Summary block
        $sheet->fromArray([
            ['', 'PON 1', 'ODP 1', 8, 9, '=D5-E5', 'Upgrade'],
        ], null, 'A5');

        // Lower ODP + customer matrix block with 9 customers on 8-port ODP (triggers splitter flag)
        $sheet->setCellValue('B18', 'WILAYAH AREA PONDOK BALI OLT HSGQ');
        $sheet->setCellValue('A19', 'PON 1');
        $sheet->fromArray(
            ['PORT', 'ODP 1 PON 1', 'IN ODP', 'OUT ODP', 'OUT PL', 'TYPE ONU', 'PATOKAN POMAN'],
            null,
            'A20'
        );

        for ($i = 1; $i <= 9; $i++) {
            $r = 20 + $i;
            $sheet->fromArray([
                $i,
                "PELANGGAN {$i}",
                '-12.50',
                '-18.10',
                '-22.40',
                'ZTE F663',
                $i === 1 ? 'https://maps.app.goo.gl/test123' : sprintf('AA:BB:CC:DD:EE:%02X', $i),
            ], null, "A{$r}");
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'ftth_matrix_').'.xlsx';
        (new Xlsx($spreadsheet))->save($tempPath);
        $spreadsheet->disconnectWorksheets();

        try {
            $result = app(FtthMatrixWorkbookImporter::class)->import($tempPath, $this->admin, false);

            $this->assertSame(1, $result['odps_created']);
            $this->assertSame(1, $result['odps_with_splitter']);
            $this->assertSame(9, $result['customers_imported']);
            $this->assertSame(9, $result['optical_records']);

            $odp = Odp::query()->firstOrFail();
            $this->assertTrue($odp->has_additional_splitter);
            $this->assertSame('PATOKAN POMAN', $odp->location_hint);
            $this->assertSame(9, $odp->ports()->count());

            $pon = Pon::query()->firstOrFail();
            $this->assertNull($pon->sfp_type);
            $this->assertNull($pon->sfp_tx_power_dbm);

            $cust1 = Customer::query()->where('name', 'PELANGGAN 1')->firstOrFail();
            $this->assertNull($cust1->address);
            $this->assertStringContainsString('https://maps.app.goo.gl/test123', (string) $cust1->notes);
            $this->assertSame('ZTE F663', $cust1->onu_type);
            $this->assertSame('-22.40', $cust1->rx_power_dbm);
        } finally {
            @unlink($tempPath);
        }
    }
}

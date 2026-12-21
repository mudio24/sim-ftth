<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Exports\AreaExport;
use App\Exports\CustomerExport;
use App\Exports\OdpExport;
use App\Exports\OltExport;
use App\Livewire\Areas\Index as AreasIndex;
use App\Livewire\Areas\Show as AreasShow;
use App\Livewire\Customers\CustomerForm;
use App\Livewire\Customers\Index as CustomersIndex;
use App\Livewire\Customers\Show as CustomersShow;
use App\Livewire\Odcs\Index as OdcsIndex;
use App\Livewire\Odcs\OdcForm;
use App\Livewire\Odcs\Show as OdcsShow;
use App\Livewire\Odps\Index as OdpsIndex;
use App\Livewire\Odps\OdpForm;
use App\Livewire\Olts\Index as OltsIndex;
use App\Livewire\Olts\OltForm;
use App\Livewire\Pops\Index as PopsIndex;
use App\Livewire\Pops\PopForm;
use App\Livewire\Pops\Show as PopsShow;
use App\Models\Area;
use App\Models\AreaVillage;
use App\Models\Customer;
use App\Models\Odc;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\Pop;
use App\Models\User;
use App\Services\OdpCapacityService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class TopologyHierarchyTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $teknisi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->admin = $this->createUserWithRole('admin', 'admin@topo.test');
        $this->operator = $this->createUserWithRole('operator', 'operator@topo.test');
        $this->teknisi = $this->createUserWithRole('teknisi', 'teknisi@topo.test');
    }

    public function test_area_village_crud_bulk_add_duplicate_guard_and_area_search(): void
    {
        $area = Area::query()->create(['code' => 'PMK', 'name' => 'Pamanukan', 'is_active' => true]);

        Livewire::actingAs($this->admin)
            ->test(AreasShow::class, ['area' => $area])
            ->set('villageName', 'Pamanukan Hilir')
            ->set('villageDistrict', 'Pamanukan')
            ->set('villageRegency', 'Subang')
            ->call('addVillage')
            ->assertSet('villageError', null)
            ->set('villageName', 'Pamanukan Hilir')
            ->set('villageDistrict', 'Pamanukan')
            ->call('addVillage')
            ->assertSet('villageError', 'Desa Pamanukan Hilir sudah terdaftar pada wilayah ini.')
            ->set('bulkVillages', "Rancahilir, Pamanukan, Subang\nPamanukan Sebrang, Pamanukan, Subang\nPamanukan Hilir, Pamanukan, Subang")
            ->call('addBulkVillages');

        $this->assertSame(3, $area->villages()->count());

        $village = $area->villages()->where('name', 'Rancahilir')->firstOrFail();
        $this->assertTrue($village->is_covered);

        Livewire::actingAs($this->admin)
            ->test(AreasShow::class, ['area' => $area])
            ->call('toggleVillageCoverage', $village->id);

        $this->assertFalse($village->fresh()->is_covered);

        // Search area by village name
        Livewire::actingAs($this->admin)
            ->test(AreasIndex::class)
            ->set('search', 'Rancahilir')
            ->assertSee('Pamanukan')
            ->assertSeeInOrder(['3', 'desa']);

        Livewire::actingAs($this->admin)
            ->test(AreasShow::class, ['area' => $area])
            ->call('deleteVillage', $village->id);

        $this->assertSame(2, $area->villages()->count());
    }

    public function test_pop_crud_unique_code_olt_linkage_and_delete_protection(): void
    {
        $area = Area::query()->create(['code' => 'PSK', 'name' => 'Pusaka', 'is_active' => true]);

        Livewire::actingAs($this->admin)
            ->test(PopForm::class)
            ->set('areaId', (string) $area->id)
            ->set('name', 'POP Pusaka Utama')
            ->set('code', 'pop-psk-01')
            ->set('coordinates', '-6.290123, 107.880456')
            ->call('save')
            ->assertHasNoErrors();

        $pop = Pop::query()->where('code', 'POP-PSK-01')->firstOrFail();
        $this->assertSame('POP Pusaka Utama', $pop->name);

        // Unique code enforced
        Livewire::actingAs($this->admin)
            ->test(PopForm::class)
            ->set('areaId', (string) $area->id)
            ->set('name', 'POP Duplikat')
            ->set('code', 'POP-PSK-01')
            ->call('save')
            ->assertHasErrors(['code' => 'unique']);

        // Create OLT linked to POP
        Livewire::actingAs($this->admin)
            ->test(OltForm::class)
            ->set('areaId', (string) $area->id)
            ->set('popId', (string) $pop->id)
            ->set('name', 'OLT Pusaka G1')
            ->set('code', 'OLT-PSK-G1')
            ->call('save')
            ->assertHasNoErrors();

        $olt = Olt::query()->where('code', 'OLT-PSK-G1')->firstOrFail();
        $this->assertSame($pop->id, $olt->pop_id);

        // OLT index filter by POP & detail display
        Livewire::actingAs($this->admin)
            ->test(OltsIndex::class)
            ->set('popId', (string) $pop->id)
            ->assertSee('OLT Pusaka G1')
            ->assertSee('POP Pusaka Utama');

        // Delete protection on POP with linked OLT
        Livewire::actingAs($this->admin)
            ->test(PopsShow::class, ['pop' => $pop])
            ->call('confirmDelete')
            ->call('deleteConfirmed')
            ->assertSee('POP tidak dapat dihapus');

        $this->assertDatabaseHas('pops', ['id' => $pop->id]);

        Livewire::actingAs($this->admin)
            ->test(PopsIndex::class)
            ->set('search', 'POP Pusaka')
            ->assertSee('POP-PSK-01');
    }

    public function test_odc_crud_odp_linkage_and_delete_protection(): void
    {
        $area = Area::query()->create(['code' => 'PMK', 'name' => 'Pamanukan', 'is_active' => true]);
        $village = AreaVillage::query()->create(['area_id' => $area->id, 'name' => 'Pamanukan Hilir', 'district' => 'Pamanukan', 'is_covered' => true]);
        $pop = Pop::query()->create(['area_id' => $area->id, 'code' => 'POP-PMK-01', 'name' => 'POP Pamanukan', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'pop_id' => $pop->id, 'code' => 'OLT-PMK-G2', 'name' => 'OLT Pamanukan G2', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 5, 'label' => 'Feeder 5', 'is_active' => true]);

        Livewire::actingAs($this->admin)
            ->test(OdcForm::class)
            ->set('areaId', (string) $area->id)
            ->set('popId', (string) $pop->id)
            ->set('oltId', (string) $olt->id)
            ->set('ponId', (string) $pon->id)
            ->set('areaVillageId', (string) $village->id)
            ->set('name', 'ODC Kebonsari')
            ->set('code', 'odc-pmk-p5-01')
            ->set('splitterRatio', '1:4')
            ->set('portCapacity', 8)
            ->set('inPowerDbm', '-6.5')
            ->set('outPowerDbm', '-13.2')
            ->call('save')
            ->assertHasNoErrors();

        $odc = Odc::query()->where('code', 'ODC-PMK-P5-01')->firstOrFail();

        // Duplicate code rejected
        Livewire::actingAs($this->admin)
            ->test(OdcForm::class)
            ->set('areaId', (string) $area->id)
            ->set('oltId', (string) $olt->id)
            ->set('ponId', (string) $pon->id)
            ->set('name', 'ODC Duplikat')
            ->set('code', 'ODC-PMK-P5-01')
            ->call('save')
            ->assertHasErrors(['code' => 'unique']);

        // Link ODP to ODC & village via OdpForm
        Livewire::actingAs($this->admin)
            ->test(OdpForm::class)
            ->set('ponId', (string) $pon->id)
            ->set('odcId', (string) $odc->id)
            ->set('areaVillageId', (string) $village->id)
            ->set('name', 'ODP 1 PON 5 Kebonsari')
            ->set('code', 'ODP-PMK-5-01')
            ->set('portCapacity', 8)
            ->set('status', OdpStatus::Active->value)
            ->call('save')
            ->assertHasNoErrors();

        $odp = Odp::query()->where('code', 'ODP-PMK-5-01')->firstOrFail();
        $this->assertSame($odc->id, $odp->odc_id);
        $this->assertSame($village->id, $odp->area_village_id);

        // ODP index filters by ODC & searches by village name
        Livewire::actingAs($this->admin)
            ->test(OdpsIndex::class)
            ->set('odcId', (string) $odc->id)
            ->assertSee('ODP 1 PON 5 Kebonsari')
            ->assertSee('ODC Kebonsari')
            ->assertSee('Desa Pamanukan Hilir');

        // Delete protection on ODC with linked ODP
        Livewire::actingAs($this->admin)
            ->test(OdcsShow::class, ['odc' => $odc])
            ->call('confirmDelete')
            ->call('deleteConfirmed')
            ->assertSee('ODC tidak dapat dihapus');

        $this->assertDatabaseHas('odcs', ['id' => $odc->id]);

        Livewire::actingAs($this->admin)
            ->test(OdcsIndex::class)
            ->set('search', 'Kebonsari')
            ->assertSee('ODC-PMK-P5-01');
    }

    public function test_end_to_end_customer_search_filters_and_village_validation(): void
    {
        $areaA = Area::query()->create(['code' => 'PMK', 'name' => 'Pamanukan', 'is_active' => true]);
        $areaB = Area::query()->create(['code' => 'PNB', 'name' => 'Pondok Bali', 'is_active' => true]);
        $villageA = AreaVillage::query()->create(['area_id' => $areaA->id, 'name' => 'Pamanukan Hilir', 'district' => 'Pamanukan', 'is_covered' => true]);
        $villageB = AreaVillage::query()->create(['area_id' => $areaB->id, 'name' => 'Legonwetan', 'district' => 'Legonkulon', 'is_covered' => true]);

        $pop = Pop::query()->create(['area_id' => $areaA->id, 'code' => 'POP-SENTRAL-PMK', 'name' => 'POP Sentral PMK', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $areaA->id, 'pop_id' => $pop->id, 'code' => 'OLT-PMK-1', 'name' => 'OLT PMK Satu', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 7, 'label' => 'Jalur 7', 'is_active' => true]);
        $odc = Odc::query()->create(['area_id' => $areaA->id, 'pon_id' => $pon->id, 'area_village_id' => $villageA->id, 'code' => 'ODC-PASAR', 'name' => 'ODC Pasar Baru', 'port_capacity' => 8, 'status' => OdpStatus::Active]);
        $odp = Odp::query()->create(['area_id' => $areaA->id, 'area_village_id' => $villageA->id, 'pon_id' => $pon->id, 'odc_id' => $odc->id, 'code' => 'ODP-PSB-1', 'name' => 'ODP Pasar 1', 'port_capacity' => 4, 'status' => OdpStatus::Active]);
        $port = OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);

        $customer = Customer::query()->create([
            'area_id' => $areaA->id,
            'area_village_id' => $villageA->id,
            'odp_port_id' => $port->id,
            'name' => 'Siti Aminah',
            'address' => 'Dusun Sanwijan Desa Pamanukan Hilir',
            'status' => CustomerStatus::Active,
        ]);

        // Cross-area village must fail validation in CustomerForm
        Livewire::actingAs($this->admin)
            ->test(CustomerForm::class)
            ->set('areaId', (string) $areaA->id)
            ->set('areaVillageId', (string) $villageB->id)
            ->set('name', 'Pelanggan Salah Desa')
            ->set('address', 'Alamat tes')
            ->set('status', CustomerStatus::Pending->value)
            ->call('save')
            ->assertHasErrors(['area_village_id']);

        // Search matches by village, POP, and ODC
        foreach (['Pamanukan Hilir', 'POP Sentral PMK', 'ODC Pasar Baru', 'ODC-PASAR'] as $keyword) {
            $this->assertTrue(
                Customer::query()->search($keyword)->whereKey($customer->id)->exists(),
                "Expected Customer::search('{$keyword}') to find customer."
            );
        }

        // Customers index cascading filters
        Livewire::actingAs($this->admin)
            ->test(CustomersIndex::class)
            ->set('areaId', (string) $areaA->id)
            ->set('villageId', (string) $villageA->id)
            ->set('popId', (string) $pop->id)
            ->set('odcId', (string) $odc->id)
            ->assertSee('Siti Aminah')
            ->assertSee('POP Sentral PMK')
            ->assertSee('ODC Pasar Baru');

        // Customer detail shows full topology trace
        Livewire::actingAs($this->admin)
            ->test(CustomersShow::class, ['customer' => $customer])
            ->assertSee('Pamanukan Hilir')
            ->assertSee('POP Sentral PMK')
            ->assertSee('ODC Pasar Baru');
    }

    public function test_rbac_for_pop_odc_and_area_villages(): void
    {
        $area = Area::query()->create(['code' => 'RCD', 'name' => 'Rancadaka', 'is_active' => true]);
        $pop = Pop::query()->create(['area_id' => $area->id, 'code' => 'POP-RCD-01', 'name' => 'POP Rancadaka', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'pop_id' => $pop->id, 'code' => 'OLT-RCD-01', 'name' => 'OLT Rancadaka', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 1, 'label' => 'PON 1', 'is_active' => true]);
        $odc = Odc::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'code' => 'ODC-RCD-01', 'name' => 'ODC Rancadaka', 'port_capacity' => 8, 'status' => OdpStatus::Active]);

        // Teknisi can view read-only
        $this->actingAs($this->teknisi)->get(route('pops.index'))->assertOk();
        $this->actingAs($this->teknisi)->get(route('pops.show', $pop))->assertOk();
        $this->actingAs($this->teknisi)->get(route('odcs.index'))->assertOk();
        $this->actingAs($this->teknisi)->get(route('odcs.show', $odc))->assertOk();

        // Teknisi blocked from create/edit/mutations
        $this->actingAs($this->teknisi)->get(route('pops.create'))->assertForbidden();
        $this->actingAs($this->teknisi)->get(route('pops.edit', $pop))->assertForbidden();
        $this->actingAs($this->teknisi)->get(route('odcs.create'))->assertForbidden();
        $this->actingAs($this->teknisi)->get(route('odcs.edit', $odc))->assertForbidden();

        Livewire::actingAs($this->teknisi)
            ->test(AreasShow::class, ['area' => $area])
            ->set('villageName', 'Ilegal')
            ->call('addVillage')
            ->assertForbidden();

        // Operator can access create forms
        $this->actingAs($this->operator)->get(route('pops.create'))->assertOk();
        $this->actingAs($this->operator)->get(route('odcs.create'))->assertOk();
    }

    public function test_seed_topology_enrichment_command_handles_utf8_and_is_idempotent(): void
    {
        $area = Area::query()->create(['code' => 'PMK', 'name' => 'PAMANUKAN', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-PMK-G2', 'name' => 'OLT PMK G2', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 3, 'label' => 'PON 3', 'is_active' => true]);

        Odp::query()->create([
            'area_id' => $area->id,
            'pon_id' => $pon->id,
            'code' => 'ODP-PMK-3-01',
            'name' => 'ODP 1 PON 3 — Gabung ODC',
            'port_capacity' => 8,
            'status' => OdpStatus::Active,
        ]);

        $customer = Customer::query()->create([
            'area_id' => $area->id,
            'name' => 'Warga Sebrang',
            'address' => 'Dusun A Desa Pamanukan Sebrang Kec Pamanukan',
            'status' => CustomerStatus::Pending,
        ]);

        $this->artisan('ftth:seed-topology-enrichment')->assertSuccessful();

        $sebrang = AreaVillage::query()->where('area_id', $area->id)->where('name', 'Pamanukan Sebrang')->firstOrFail();
        $this->assertSame($sebrang->id, $customer->fresh()->area_village_id);

        $this->assertDatabaseHas('pops', ['code' => 'POP-PMK-01']);
        $this->assertNotNull($olt->fresh()->pop_id);
        $this->assertDatabaseHas('odcs', ['code' => 'ODC-OLT-PMK-G2-P3-01', 'name' => 'Gabung ODC']);

        $countsAfterFirstRun = [
            'villages' => AreaVillage::query()->count(),
            'pops' => Pop::query()->count(),
            'odcs' => Odc::query()->count(),
        ];

        // Second run must be idempotent
        $this->artisan('ftth:seed-topology-enrichment')->assertSuccessful();

        $this->assertSame($countsAfterFirstRun['villages'], AreaVillage::query()->count());
        $this->assertSame($countsAfterFirstRun['pops'], Pop::query()->count());
        $this->assertSame($countsAfterFirstRun['odcs'], Odc::query()->count());
    }

    public function test_exports_include_desa_pop_and_odc_columns(): void
    {
        $area = Area::query()->create(['code' => 'PMK', 'name' => 'Pamanukan', 'is_active' => true]);
        $village = AreaVillage::query()->create(['area_id' => $area->id, 'name' => 'Mulyasari', 'district' => 'Pamanukan', 'is_covered' => true]);
        $pop = Pop::query()->create(['area_id' => $area->id, 'code' => 'POP-PMK-01', 'name' => 'POP Pamanukan', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'pop_id' => $pop->id, 'code' => 'OLT-PMK-01', 'name' => 'OLT PMK', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 2, 'label' => 'PON 2', 'is_active' => true]);
        $odc = Odc::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'code' => 'ODC-PMK-01', 'name' => 'ODC Utama', 'port_capacity' => 8, 'status' => OdpStatus::Active]);
        $odp = Odp::query()->create(['area_id' => $area->id, 'area_village_id' => $village->id, 'pon_id' => $pon->id, 'odc_id' => $odc->id, 'code' => 'ODP-PMK-01', 'name' => 'ODP Utama', 'port_capacity' => 4, 'status' => OdpStatus::Active]);
        $port = OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        $customer = Customer::query()->create([
            'area_id' => $area->id,
            'area_village_id' => $village->id,
            'odp_port_id' => $port->id,
            'name' => 'Budi Export',
            'address' => 'Desa Mulyasari',
            'status' => CustomerStatus::Active,
        ]);

        $areaExport = new AreaExport;
        $this->assertContains('jumlah_desa', $areaExport->headings());
        $this->assertContains('daftar_desa', $areaExport->headings());
        $this->assertContains('jumlah_pop', $areaExport->headings());
        $this->assertContains('jumlah_odc', $areaExport->headings());
        $areaRow = $areaExport->map($areaExport->query()->firstOrFail());
        $this->assertContains('Mulyasari (Pamanukan)', $areaRow);

        $oltExport = new OltExport;
        $this->assertContains('kode_pop', $oltExport->headings());
        $this->assertContains('POP-PMK-01', $oltExport->map($oltExport->query()->firstOrFail()));

        $odpExport = new OdpExport(app(OdpCapacityService::class));
        $odpExport->collection();
        $this->assertContains('desa', $odpExport->headings());
        $this->assertContains('kode_odc', $odpExport->headings());
        $odpRow = $odpExport->map($odp->fresh(['pon.olt.area', 'pon.olt.pop', 'odc', 'village']));
        $this->assertContains('Mulyasari', $odpRow);
        $this->assertContains('ODC-PMK-01', $odpRow);

        $customerExport = new CustomerExport;
        $this->assertContains('desa', $customerExport->headings());
        $this->assertContains('kode_pop', $customerExport->headings());
        $this->assertContains('kode_odc', $customerExport->headings());
        $customerRow = $customerExport->map($customerExport->query()->whereKey($customer->id)->firstOrFail());
        $this->assertContains('Mulyasari', $customerRow);
        $this->assertContains('POP-PMK-01', $customerRow);
        $this->assertContains('ODC-PMK-01', $customerRow);
    }

    private function createUserWithRole(string $role, string $email): User
    {
        $user = User::query()->create([
            'name' => ucfirst($role).' User',
            'email' => $email,
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }
}

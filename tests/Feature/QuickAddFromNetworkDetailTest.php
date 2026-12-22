<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Livewire\Components\QuickAddCustomerModal;
use App\Models\Area;
use App\Models\AreaVillage;
use App\Models\Customer;
use App\Models\CustomerConnectionHistory;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\OpticalPowerHistory;
use App\Models\Pon;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class QuickAddFromNetworkDetailTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $teknisi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->admin = $this->createUserWithRole('admin', 'admin@quick.test');
        $this->operator = $this->createUserWithRole('operator', 'operator@quick.test');
        $this->teknisi = $this->createUserWithRole('teknisi', 'teknisi@quick.test');
    }

    public function test_pon_detail_shows_add_odp_and_quick_add_customer_connects_port_and_records_optical_history(): void
    {
        $area = Area::query()->create(['code' => 'PMK', 'name' => 'Pamanukan', 'is_active' => true]);
        $village = AreaVillage::query()->create(['area_id' => $area->id, 'name' => 'Rancahilir', 'district' => 'Pamanukan', 'is_covered' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-PMK-1', 'name' => 'OLT PMK 1', 'is_active' => true]);
        $pon = Pon::query()->create([
            'olt_id' => $olt->id,
            'pon_number' => 2,
            'label' => 'Jalur 2',
            'sfp_type' => 'C+',
            'sfp_tx_power_dbm' => '7.00',
            'is_active' => true,
        ]);
        $odp = Odp::query()->create([
            'area_id' => $area->id,
            'area_village_id' => $village->id,
            'pon_id' => $pon->id,
            'code' => 'ODP-PMK-2-01',
            'name' => 'ODP 1 PON 2',
            'status' => OdpStatus::Active,
            'in_power_dbm' => '-4.50',
            'out_power_dbm' => '-12.00',
        ]);
        $port = OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 1, 'status' => OdpPortStatus::Available]);

        $this->actingAs($this->admin)
            ->get(route('pons.show', $pon))
            ->assertOk()
            ->assertSee('+ Tambah ODP')
            ->assertSee(route('odps.create', ['pon_id' => $pon->id]), false)
            ->assertDontSee('+ Perbarui Redaman')
            ->assertDontSee('+ Tambah Pelanggan')
            ->assertDontSee('Modul ODP pada Tahap berikutnya');

        Livewire::actingAs($this->admin)
            ->test(QuickAddCustomerModal::class, ['ponId' => $pon->id])
            ->call('openModal')
            ->assertSet('open', true)
            ->set('selectedOdpId', (string) $odp->id)
            ->assertSet('areaVillageId', (string) $village->id)
            ->set('selectedPortId', (string) $port->id)
            ->set('name', 'Budi Cepat')
            ->set('phone', '081234567890')
            ->set('address', 'Dusun A Desa Rancahilir')
            ->set('coordinates', '-6.2801234, 107.8205678')
            ->set('servicePackage', 'Home 20 Mbps')
            ->set('onuType', 'ZTE F663')
            ->set('rxPowerDbm', '-21.50')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('open', false)
            ->assertDispatched('quick-customer-added');

        $customer = Customer::query()->where('name', 'Budi Cepat')->firstOrFail();
        $this->assertSame(CustomerStatus::Active, $customer->status);
        $this->assertSame($port->id, $customer->odp_port_id);
        $this->assertSame($village->id, $customer->area_village_id);
        $this->assertSame(OdpPortStatus::Occupied, $port->fresh()->status);

        $this->assertDatabaseHas('customer_connection_histories', [
            'customer_id' => $customer->id,
            'new_odp_port_id' => $port->id,
        ]);

        $optical = OpticalPowerHistory::query()->where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame('C+', $optical->sfp_type);
        $this->assertSame('7.00', (string) $optical->olt_tx_dbm);
        $this->assertSame('-21.50', (string) $optical->customer_rx_dbm);
        $this->assertSame('28.50', (string) $optical->total_loss_db);

        $this->actingAs($this->admin)
            ->get(route('pons.show', $pon))
            ->assertOk()
            ->assertSee('Budi Cepat')
            ->assertSee('-21.50 dBm');
    }

    public function test_olt_detail_quick_add_cascades_pon_odp_port_and_rejects_cross_olt_pon(): void
    {
        $area = Area::query()->create(['code' => 'PSK', 'name' => 'Pusaka', 'is_active' => true]);
        $olt1 = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-1', 'name' => 'OLT Satu', 'is_active' => true]);
        $olt2 = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-2', 'name' => 'OLT Dua', 'is_active' => true]);
        $pon1 = Pon::query()->create(['olt_id' => $olt1->id, 'pon_number' => 1, 'label' => 'PON 1', 'is_active' => true]);
        $pon2 = Pon::query()->create(['olt_id' => $olt2->id, 'pon_number' => 1, 'label' => 'PON Lain', 'is_active' => true]);
        $odp1 = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon1->id, 'code' => 'ODP-1', 'name' => 'ODP Satu', 'status' => OdpStatus::Active]);
        $port1 = OdpPort::query()->create(['odp_id' => $odp1->id, 'port_number' => 1, 'status' => OdpPortStatus::Available]);
        $odp2 = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon2->id, 'code' => 'ODP-2', 'name' => 'ODP Dua', 'status' => OdpStatus::Active]);
        $port2 = OdpPort::query()->create(['odp_id' => $odp2->id, 'port_number' => 1, 'status' => OdpPortStatus::Available]);

        $this->actingAs($this->operator)
            ->get(route('olts.show', $olt1))
            ->assertOk()
            ->assertSee('+ Tambah Pelanggan')
            ->assertSee('Pelanggan terhubung');

        // Rejects PON belonging to another OLT
        Livewire::actingAs($this->operator)
            ->test(QuickAddCustomerModal::class, ['oltId' => $olt1->id])
            ->call('openModal')
            ->set('selectedPonId', (string) $pon2->id)
            ->set('selectedOdpId', (string) $odp2->id)
            ->set('selectedPortId', (string) $port2->id)
            ->set('name', 'Pelanggan Ilegal')
            ->set('address', 'Alamat tes')
            ->call('save')
            ->assertHasErrors(['pon_id']);

        $this->assertDatabaseMissing('customers', ['name' => 'Pelanggan Ilegal']);

        // Succeeds on valid PON -> ODP -> Port under OLT 1
        Livewire::actingAs($this->operator)
            ->test(QuickAddCustomerModal::class, ['oltId' => $olt1->id])
            ->call('openModal')
            ->set('selectedPonId', (string) $pon1->id)
            ->set('selectedOdpId', (string) $odp1->id)
            ->set('selectedPortId', (string) $port1->id)
            ->set('name', 'Sari OLT')
            ->set('address', 'Jl. Pusaka 10')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertDatabaseHas('customers', [
            'name' => 'Sari OLT',
            'odp_port_id' => $port1->id,
            'status' => CustomerStatus::Active->value,
        ]);

        // Without RX dBm, no empty optical history row is created
        $sari = Customer::query()->where('name', 'Sari OLT')->firstOrFail();
        $this->assertDatabaseMissing('optical_power_histories', ['customer_id' => $sari->id]);
        $this->assertSame(1, CustomerConnectionHistory::query()->where('customer_id', $sari->id)->count());
    }

    public function test_unavailable_port_rolls_back_atomically_without_orphan_customer(): void
    {
        $area = Area::query()->create(['code' => 'RCD', 'name' => 'Rancadaka', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-RCD', 'name' => 'OLT RCD', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 1, 'label' => 'PON 1', 'is_active' => true]);
        $odp = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'code' => 'ODP-RCD', 'name' => 'ODP RCD', 'status' => OdpStatus::Active]);
        $reservedPort = OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 1, 'status' => OdpPortStatus::Reserved]);

        Livewire::actingAs($this->admin)
            ->test(QuickAddCustomerModal::class, ['ponId' => $pon->id])
            ->call('openModal')
            ->set('selectedOdpId', (string) $odp->id)
            ->set('selectedPortId', (string) $reservedPort->id)
            ->set('name', 'Tidak Boleh Tersimpan')
            ->set('address', 'Jl. Rollback')
            ->call('save')
            ->assertSee('cadangan');

        $this->assertDatabaseMissing('customers', ['name' => 'Tidak Boleh Tersimpan']);
        $this->assertSame(OdpPortStatus::Reserved, $reservedPort->fresh()->status);
    }

    public function test_teknisi_cannot_see_or_invoke_quick_add_actions(): void
    {
        $area = Area::query()->create(['code' => 'BND', 'name' => 'Bondan', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-BND', 'name' => 'OLT BND', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 1, 'label' => 'PON 1', 'is_active' => true]);

        $this->actingAs($this->teknisi)
            ->get(route('pons.show', $pon))
            ->assertOk()
            ->assertDontSee('+ Tambah ODP')
            ->assertDontSee('+ Tambah Pelanggan');

        $this->actingAs($this->teknisi)
            ->get(route('olts.show', $olt))
            ->assertOk()
            ->assertDontSee('+ Tambah Pelanggan');

        Livewire::actingAs($this->teknisi)
            ->test(QuickAddCustomerModal::class, ['ponId' => $pon->id])
            ->call('openModal')
            ->assertForbidden();

        Livewire::actingAs($this->teknisi)
            ->test(QuickAddCustomerModal::class, ['ponId' => $pon->id])
            ->call('save')
            ->assertForbidden();
    }

    private function createUserWithRole(string $role, string $email): User
    {
        $user = User::query()->create([
            'name' => ucfirst($role).' Quick',
            'email' => $email,
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }
}

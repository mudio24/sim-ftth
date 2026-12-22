<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Livewire\Components\OpticalPowerModal;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\OpticalPowerHistory;
use App\Models\Pon;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OpticalPowerModalTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $teknisi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create(['is_active' => true]);
        $this->admin->assignRole('admin');

        $this->teknisi = User::factory()->create(['is_active' => true]);
        $this->teknisi->assignRole('teknisi');
    }

    public function test_odp_and_pon_detail_update_optical_attenuation_end_to_end(): void
    {
        $area = Area::query()->create(['code' => 'OPT', 'name' => 'Area Optik', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-OPT-1', 'name' => 'OLT Optik 1', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 1, 'sfp_type' => 'C+', 'sfp_tx_power_dbm' => '6.00', 'is_active' => true]);
        $odp = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'code' => 'ODP-OPT-1', 'name' => 'ODP Optik 1', 'status' => OdpStatus::Active, 'in_power_dbm' => '-12.25']);
        $port = OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        $customer = Customer::query()->create(['area_id' => $area->id, 'odp_port_id' => $port->id, 'name' => 'Pelanggan Optik', 'status' => CustomerStatus::Active]);

        $this->actingAs($this->admin)
            ->get(route('odps.show', $odp))
            ->assertOk()
            ->assertDontSee('+ Perbarui Redaman');

        $this->actingAs($this->admin)
            ->get(route('pons.show', $pon))
            ->assertOk()
            ->assertDontSee('+ Perbarui Redaman')
            ->assertDontSee('+ Tambah Pelanggan');

        // Update from ODP context for a specific customer (SFP & IN ODP inherited, not editable in modal)
        Livewire::actingAs($this->admin)
            ->test(OpticalPowerModal::class, ['odpId' => $odp->id])
            ->call('openModal', $customer->id, $odp->id)
            ->assertSet('open', true)
            ->assertSet('selectedCustomerId', (string) $customer->id)
            ->assertDontSee('Tipe SFP PON')
            ->assertDontSee('Out SFP OLT (dBm)')
            ->assertDontSee('IN ODP (dBm)')
            ->assertSee('C+')
            ->assertSee('6.00 dBm')
            ->assertSee('-12.25 dBm')
            ->set('odpOutDbm', '-16,50')
            ->set('customerRxDbm', '-21,50')
            ->set('notes', 'Pengukuran ulang lapangan')
            ->call('save')
            ->assertHasNoErrors()
            ->assertSet('open', false)
            ->assertDispatched('optical-power-recorded');

        $this->assertSame('6.00', (string) $pon->fresh()->sfp_tx_power_dbm);
        $this->assertSame('-12.25', (string) $odp->fresh()->in_power_dbm);
        $this->assertSame('-16.50', (string) $odp->fresh()->out_power_dbm);
        $this->assertSame('-21.50', (string) $customer->fresh()->rx_power_dbm);

        $latest = OpticalPowerHistory::query()->latest('id')->firstOrFail();
        $this->assertSame('-12.25', (string) $latest->odp_in_dbm);
        $this->assertSame('27.50', (string) $latest->total_loss_db);

        // Per-row Perbarui button is now rendered on both pages
        $this->actingAs($this->admin)
            ->get(route('odps.show', $odp))
            ->assertOk()
            ->assertSee('Perbarui')
            ->assertSee('-21.50 dBm');

        // Update from PON context (level PON/ODP)
        Livewire::actingAs($this->admin)
            ->test(OpticalPowerModal::class, ['ponId' => $pon->id])
            ->call('openModal', null, $odp->id)
            ->assertSet('open', true)
            ->set('odpOutDbm', '-15.00')
            ->call('save')
            ->assertHasNoErrors()
            ->assertDispatched('optical-power-recorded');

        $this->assertSame('-15.00', (string) $odp->fresh()->out_power_dbm);
    }

    public function test_optical_modal_validates_scope_empty_input_and_teknisi_authorization(): void
    {
        $area = Area::query()->create(['code' => 'OPT2', 'name' => 'Area Optik 2', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-OPT-2', 'name' => 'OLT Optik 2', 'is_active' => true]);
        $pon1 = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 1, 'is_active' => true]);
        $pon2 = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 2, 'is_active' => true]);
        $odp1 = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon1->id, 'code' => 'ODP-P1', 'name' => 'ODP P1', 'status' => OdpStatus::Active]);
        $odp2 = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon2->id, 'code' => 'ODP-P2', 'name' => 'ODP P2', 'status' => OdpStatus::Active]);
        $port2 = OdpPort::query()->create(['odp_id' => $odp2->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        $cust2 = Customer::query()->create(['area_id' => $area->id, 'odp_port_id' => $port2->id, 'name' => 'Cust P2', 'status' => CustomerStatus::Active]);

        // Empty submission rejected
        Livewire::actingAs($this->admin)
            ->test(OpticalPowerModal::class, ['odpId' => $odp1->id])
            ->call('openModal')
            ->call('save')
            ->assertSet('open', true)
            ->assertSee('Isi minimal satu nilai redaman');

        // Cross-ODP customer rejected
        Livewire::actingAs($this->admin)
            ->test(OpticalPowerModal::class, ['odpId' => $odp1->id])
            ->call('openModal')
            ->set('selectedCustomerId', (string) $cust2->id)
            ->set('customerRxDbm', '-20.00')
            ->call('save')
            ->assertSee('Pelanggan ini tidak terhubung pada ODP ini.');

        // Teknisi cannot see button or open modal
        $this->actingAs($this->teknisi)
            ->get(route('odps.show', $odp1))
            ->assertOk()
            ->assertDontSee('+ Perbarui Redaman');

        Livewire::actingAs($this->teknisi)
            ->test(OpticalPowerModal::class, ['odpId' => $odp1->id])
            ->call('openModal')
            ->assertForbidden();
    }
}

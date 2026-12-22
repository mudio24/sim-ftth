<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Livewire\Customers\Index as CustomersIndex;
use App\Livewire\Odcs\Index as OdcsIndex;
use App\Livewire\Odps\Index as OdpsIndex;
use App\Livewire\Olts\Index as OltsIndex;
use App\Livewire\Pops\Index as PopsIndex;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Odc;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\Pop;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MapActionButtonTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    public function test_customers_index_renders_direct_map_and_odp_fallback_and_disabled_state(): void
    {
        $admin = $this->createAdmin();
        $area = Area::query()->create(['name' => 'Area Map', 'code' => 'MAP-01', 'is_active' => true]);
        $pop = Pop::query()->create(['area_id' => $area->id, 'name' => 'POP Map', 'code' => 'POP-MAP', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'pop_id' => $pop->id, 'name' => 'OLT Map', 'code' => 'OLT-MAP', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 1, 'is_active' => true]);
        $odp = Odp::query()->create([
            'area_id' => $area->id,
            'pon_id' => $pon->id,
            'code' => 'ODP-MAP-01',
            'name' => 'ODP Map 01',
            'port_capacity' => 8,
            'latitude' => -6.2800000,
            'longitude' => 107.8200000,
            'status' => OdpStatus::Active,
        ]);
        $port = OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);

        // 1. Customer with own GPS
        Customer::query()->create([
            'area_id' => $area->id,
            'name' => 'Pelanggan GPS',
            'latitude' => -6.2900000,
            'longitude' => 107.8300000,
            'status' => CustomerStatus::Active,
        ]);

        // 2. Customer without GPS, connected to ODP with GPS (fallback)
        Customer::query()->create([
            'area_id' => $area->id,
            'odp_port_id' => $port->id,
            'name' => 'Pelanggan Fallback',
            'status' => CustomerStatus::Active,
        ]);

        // 3. Customer without GPS and without ODP (disabled)
        Customer::query()->create([
            'area_id' => $area->id,
            'name' => 'Pelanggan Kosong',
            'status' => CustomerStatus::Pending,
        ]);

        $this->actingAs($admin);

        Livewire::test(CustomersIndex::class)
            ->assertSee('https://www.google.com/maps?q=-6.2900000,107.8300000', false)
            ->assertSee('Lihat di Peta Jaringan')
            ->assertSee('https://www.google.com/maps?q=-6.2800000,107.8200000', false)
            ->assertSee('Peta ODP')
            ->assertSee('Lihat ODP di Peta Jaringan')
            ->assertSee('Koordinat GPS belum tersedia');
    }

    public function test_odp_odc_olt_and_pop_indexes_render_map_buttons_based_on_coordinates(): void
    {
        $admin = $this->createAdmin();
        $area = Area::query()->create(['name' => 'Area Net', 'code' => 'NET-01', 'is_active' => true]);
        $pop = Pop::query()->create([
            'area_id' => $area->id,
            'name' => 'POP Geo',
            'code' => 'POP-GEO',
            'latitude' => -6.2100000,
            'longitude' => 107.7100000,
            'is_active' => true,
        ]);
        $olt = Olt::query()->create([
            'area_id' => $area->id,
            'pop_id' => $pop->id,
            'name' => 'OLT Geo',
            'code' => 'OLT-GEO',
            'latitude' => -6.2200000,
            'longitude' => 107.7200000,
            'is_active' => true,
        ]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 1, 'is_active' => true]);
        $odc = Odc::query()->create([
            'area_id' => $area->id,
            'pon_id' => $pon->id,
            'code' => 'ODC-GEO',
            'name' => 'ODC Geo',
            'latitude' => -6.2300000,
            'longitude' => 107.7300000,
            'status' => 'active',
        ]);
        Odp::query()->create([
            'area_id' => $area->id,
            'pon_id' => $pon->id,
            'odc_id' => $odc->id,
            'code' => 'ODP-GEO',
            'name' => 'ODP Geo',
            'port_capacity' => 8,
            'latitude' => -6.2400000,
            'longitude' => 107.7400000,
            'status' => OdpStatus::Active,
        ]);
        Odp::query()->create([
            'area_id' => $area->id,
            'pon_id' => $pon->id,
            'code' => 'ODP-NOGEO',
            'name' => 'ODP NoGeo',
            'port_capacity' => 8,
            'status' => OdpStatus::Active,
        ]);

        $this->actingAs($admin);

        Livewire::test(PopsIndex::class)
            ->assertSee('https://www.google.com/maps?q=-6.2100000,107.7100000', false);

        Livewire::test(OltsIndex::class)
            ->assertSee('https://www.google.com/maps?q=-6.2200000,107.7200000', false);

        Livewire::test(OdcsIndex::class)
            ->assertSee('https://www.google.com/maps?q=-6.2300000,107.7300000', false);

        Livewire::test(OdpsIndex::class)
            ->assertSee('https://www.google.com/maps?q=-6.2400000,107.7400000', false)
            ->assertSee('Lihat di Peta Jaringan')
            ->assertSee('Koordinat GPS belum tersedia');
    }

    private function createAdmin(): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->assignRole('admin');

        return $user;
    }
}

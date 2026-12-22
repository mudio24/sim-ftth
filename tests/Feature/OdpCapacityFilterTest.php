<?php

namespace Tests\Feature;

use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Livewire\Odps\Index as OdpIndex;
use App\Models\Area;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\User;
use App\Services\OdpCapacityService;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class OdpCapacityFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->admin = User::factory()->create(['is_active' => true]);
        $this->admin->assignRole('admin');
    }

    public function test_capacity_filter_matches_dashboard_summary_and_links_to_odp_list(): void
    {
        $area = Area::query()->create(['code' => 'CAP', 'name' => 'Area Kapasitas', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-CAP', 'name' => 'OLT Kapasitas', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 1, 'is_active' => true]);

        // 1. Full ODP (1 occupied + 1 reserved + 1 damaged = 0 available)
        $odpFull = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'code' => 'ODP-FULL', 'name' => 'ODP Penuh Uji', 'status' => OdpStatus::Active]);
        OdpPort::query()->create(['odp_id' => $odpFull->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        OdpPort::query()->create(['odp_id' => $odpFull->id, 'port_number' => 2, 'status' => OdpPortStatus::Reserved]);
        OdpPort::query()->create(['odp_id' => $odpFull->id, 'port_number' => 3, 'status' => OdpPortStatus::Damaged]);

        // 2. Near Full ODP (3 occupied + 1 available = 75% >= 70%)
        $odpNear = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'code' => 'ODP-NEAR', 'name' => 'ODP Hampir Penuh Uji', 'status' => OdpStatus::Active]);
        OdpPort::query()->create(['odp_id' => $odpNear->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        OdpPort::query()->create(['odp_id' => $odpNear->id, 'port_number' => 2, 'status' => OdpPortStatus::Occupied]);
        OdpPort::query()->create(['odp_id' => $odpNear->id, 'port_number' => 3, 'status' => OdpPortStatus::Occupied]);
        OdpPort::query()->create(['odp_id' => $odpNear->id, 'port_number' => 4, 'status' => OdpPortStatus::Available]);

        // 3. Available ODP
        $odpAvail = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'code' => 'ODP-AVAIL', 'name' => 'ODP Tersedia Uji', 'status' => OdpStatus::Active]);
        OdpPort::query()->create(['odp_id' => $odpAvail->id, 'port_number' => 1, 'status' => OdpPortStatus::Available]);

        // 4. Maintenance ODP (all ports occupied, must NOT appear in 'full')
        $odpMaint = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'code' => 'ODP-MAINT', 'name' => 'ODP Maintenance Uji', 'status' => OdpStatus::Maintenance]);
        OdpPort::query()->create(['odp_id' => $odpMaint->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);

        // 5. Unconfigured ODP (0 ports)
        $odpZero = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'code' => 'ODP-ZERO', 'name' => 'ODP Kosong Uji', 'status' => OdpStatus::Active]);

        $service = app(OdpCapacityService::class);
        $summary = $service->getDashboardSummary();

        $this->assertSame(1, $summary['full']);
        $this->assertSame(1, $summary['near_full']);
        $this->assertSame(1, $summary['available']);
        $this->assertSame(1, $summary['maintenance']);
        $this->assertSame(1, $summary['unconfigured']);

        $this->assertSame([$odpFull->id], $service->getOdpIdsByClassification('full'));
        $this->assertSame([$odpNear->id], $service->getOdpIdsByClassification('near_full'));
        $this->assertSame([$odpAvail->id], $service->getOdpIdsByClassification('available'));
        $this->assertSame([$odpMaint->id], $service->getOdpIdsByClassification('maintenance'));
        $this->assertSame([$odpZero->id], $service->getOdpIdsByClassification('unconfigured'));

        // Livewire ODP index filters strictly
        Livewire::actingAs($this->admin)
            ->test(OdpIndex::class)
            ->call('setCapacity', 'full')
            ->assertSee('ODP Penuh Uji')
            ->assertDontSee('ODP Hampir Penuh Uji')
            ->assertDontSee('ODP Tersedia Uji')
            ->assertDontSee('ODP Maintenance Uji')
            ->assertDontSee('ODP Kosong Uji')
            ->call('setCapacity', 'near_full')
            ->assertSee('ODP Hampir Penuh Uji')
            ->assertDontSee('ODP Penuh Uji');

        // Dashboard and notification bell point to ODP list instead of map
        $this->actingAs($this->admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee(route('odps.index', ['capacity' => 'full']), false)
            ->assertSee(route('odps.index', ['capacity' => 'near_full']), false);
    }
}

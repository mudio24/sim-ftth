<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Livewire\ActivityLogs;
use App\Livewire\Dashboard;
use App\Livewire\Profile;
use App\Livewire\Users\Index as UserIndex;
use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DashboardAndLayoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->withoutVite();
    }

    public function test_dashboard_requires_authenticated_active_user(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));

        $inactive = $this->createUser('operator', false);
        $this->actingAs($inactive)
            ->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_admin_operator_and_technician_can_access_dashboard(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('operator');
        $technician = $this->createUser('teknisi');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mode Administrator')
            ->assertSee('Aktivitas terbaru');

        $this->actingAs($operator)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mode Operator')
            ->assertSee('Ringkasan data jaringan &amp; pelanggan', false)
            ->assertDontSee('Aktivitas terbaru');

        $this->actingAs($technician)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Mode Teknisi Lapangan')
            ->assertSee('Informasi lapangan &amp; port ODP', false)
            ->assertDontSee('Aktivitas terbaru');
    }

    public function test_dashboard_displays_zero_and_empty_states_when_database_is_empty(): void
    {
        $admin = $this->createUser('admin');

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertOk()
            ->assertViewHas('stats', [
                'totalAreas' => 0,
                'totalOlts' => 0,
                'totalPons' => 0,
                'totalOdps' => 0,
                'totalCustomers' => 0,
                'activeCustomers' => 0,
                'fullOdps' => 0,
                'nearFullOdps' => 0,
            ])
            ->assertSee('Belum ada data jaringan maupun pelanggan')
            ->assertSee('Belum ada data ODP')
            ->assertSee('Belum ada data pelanggan')
            ->assertSee('Belum ada data historis instalasi')
            ->assertSee('Belum ada aktivitas tercatat');
    }

    public function test_dashboard_statistics_and_capacity_summary_come_from_database(): void
    {
        $admin = $this->createUser('admin');

        $area1 = Area::factory()->create();
        $area2 = Area::factory()->create();

        $olt1 = Olt::factory()->for($area1)->create();
        $olt2 = Olt::factory()->for($area2)->create();

        $pon1 = Pon::factory()->for($olt1)->create(['pon_number' => 1]);
        $pon2 = Pon::factory()->for($olt1)->create(['pon_number' => 2]);
        $pon3 = Pon::factory()->for($olt2)->create(['pon_number' => 1]);

        // ODP 1: Available (1 occupied, 3 available -> 25%)
        $odpAvailable = Odp::factory()->for($pon1)->create(['area_id' => $area1->id, 'status' => OdpStatus::Active]);
        $portAvailOcc = OdpPort::factory()->for($odpAvailable)->create(['port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        OdpPort::factory()->for($odpAvailable)->create(['port_number' => 2, 'status' => OdpPortStatus::Available]);
        OdpPort::factory()->for($odpAvailable)->create(['port_number' => 3, 'status' => OdpPortStatus::Available]);
        OdpPort::factory()->for($odpAvailable)->create(['port_number' => 4, 'status' => OdpPortStatus::Available]);

        // ODP 2: Near full (3 occupied, 1 available -> 75%)
        $odpNearFull = Odp::factory()->for($pon2)->create(['area_id' => $area1->id, 'status' => OdpStatus::Active]);
        $portNearOcc1 = OdpPort::factory()->for($odpNearFull)->create(['port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        $portNearOcc2 = OdpPort::factory()->for($odpNearFull)->create(['port_number' => 2, 'status' => OdpPortStatus::Occupied]);
        $portNearOcc3 = OdpPort::factory()->for($odpNearFull)->create(['port_number' => 3, 'status' => OdpPortStatus::Occupied]);
        OdpPort::factory()->for($odpNearFull)->create(['port_number' => 4, 'status' => OdpPortStatus::Available]);

        // ODP 3: Full even with only 1 occupied because remaining ports are reserved & damaged (0 available!)
        $odpFull = Odp::factory()->for($pon3)->create(['area_id' => $area2->id, 'status' => OdpStatus::Active]);
        $portFullOcc = OdpPort::factory()->for($odpFull)->create(['port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        OdpPort::factory()->for($odpFull)->create(['port_number' => 2, 'status' => OdpPortStatus::Reserved]);
        OdpPort::factory()->for($odpFull)->create(['port_number' => 3, 'status' => OdpPortStatus::Damaged]);
        OdpPort::factory()->for($odpFull)->create(['port_number' => 4, 'status' => OdpPortStatus::Reserved]);

        // ODP 4: Maintenance
        $odpMaintenance = Odp::factory()->for($pon3)->create(['area_id' => $area2->id, 'status' => OdpStatus::Maintenance]);
        OdpPort::factory()->for($odpMaintenance)->create(['port_number' => 1, 'status' => OdpPortStatus::Available]);

        // Customers: 3 active, 1 isolated, 1 pending, plus 1 soft-deleted (excluded from totals)
        Customer::factory()->for($area1)->for($portAvailOcc, 'odpPort')->create([
            'status' => CustomerStatus::Active,
            'installed_at' => now()->subMonth(),
        ]);
        Customer::factory()->for($area1)->for($portNearOcc1, 'odpPort')->create([
            'status' => CustomerStatus::Active,
            'installed_at' => now(),
        ]);
        Customer::factory()->for($area2)->for($portFullOcc, 'odpPort')->create([
            'status' => CustomerStatus::Active,
            'installed_at' => now(),
        ]);
        Customer::factory()->for($area1)->for($portNearOcc2, 'odpPort')->create([
            'status' => CustomerStatus::Isolated,
        ]);
        Customer::factory()->for($area2)->for($portNearOcc3, 'odpPort')->create([
            'status' => CustomerStatus::Pending,
        ]);
        $deletedCustomer = Customer::factory()->for($area1)->create([
            'status' => CustomerStatus::Active,
        ]);
        $deletedCustomer->delete();

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertOk()
            ->assertViewHas('stats', [
                'totalAreas' => 2,
                'totalOlts' => 2,
                'totalPons' => 3,
                'totalOdps' => 4,
                'totalCustomers' => 5,
                'activeCustomers' => 3,
                'fullOdps' => 1,
                'nearFullOdps' => 1,
            ])
            ->assertViewHas('capacitySummary', [
                'available' => 1,
                'near_full' => 1,
                'full' => 1,
                'maintenance' => 1,
                'inactive' => 0,
                'unconfigured' => 0,
            ])
            ->assertViewHas('portSummary', [
                'total' => 13,
                'available' => 5,
                'occupied' => 5,
                'reserved' => 2,
                'damaged' => 1,
            ])
            ->assertViewHas('installationTrend', fn (array $trend): bool => $trend['hasData'] === true && array_sum($trend['counts']) === 3);
    }

    public function test_sidebar_menu_adapts_to_user_role(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('operator');
        $technician = $this->createUser('teknisi');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Manajemen pengguna')
            ->assertSee('Riwayat aktivitas')
            ->assertSee('Import/Export')
            ->assertSee('Pengaturan')
            ->assertSee('Data pelanggan')
            ->assertSee('Monitoring kapasitas');

        $this->actingAs($operator)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Data pelanggan')
            ->assertSee('Monitoring kapasitas')
            ->assertSee('Peta jaringan')
            ->assertDontSee('Manajemen pengguna')
            ->assertDontSee('Riwayat aktivitas')
            ->assertDontSee('Import/Export')
            ->assertDontSee('Pengaturan');

        $this->actingAs($technician)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pencarian')
            ->assertSee('Port ODP')
            ->assertSee('Peta jaringan')
            ->assertSee('Data pelanggan')
            ->assertSee('Riwayat koneksi')
            ->assertSee('Catatan &amp; foto ODP', false)
            ->assertDontSee('Manajemen pengguna')
            ->assertDontSee('Riwayat aktivitas')
            ->assertDontSee('Import/Export')
            ->assertDontSee('Monitoring kapasitas');
    }

    public function test_users_cannot_access_forbidden_pages(): void
    {
        $operator = $this->createUser('operator');
        $technician = $this->createUser('teknisi');

        foreach ([$operator, $technician] as $user) {
            $this->actingAs($user)->get(route('users.index'))->assertForbidden();
            $this->actingAs($user)->get(route('users.create'))->assertForbidden();
            $this->actingAs($user)->get(route('activity-logs.index'))->assertForbidden();
        }

        Role::findOrCreate('tanpa-akses', 'web');
        $noDashboardUser = $this->createUser('tanpa-akses');

        $this->actingAs($noDashboardUser)->get(route('dashboard'))->assertForbidden();
    }

    public function test_activity_section_only_exposes_permitted_non_sensitive_information(): void
    {
        $admin = $this->createUser('admin', true, ['name' => 'Admin Audit', 'email' => 'secret-admin@example.test']);
        $operator = $this->createUser('operator');
        $technician = $this->createUser('teknisi');

        for ($i = 1; $i <= 10; $i++) {
            ActivityLog::create([
                'user_id' => $admin->id,
                'action' => $i === 10 ? 'user.created' : 'auth.login',
                'subject_type' => User::class,
                'subject_id' => $admin->id,
                'properties' => ['password' => 'TopSecretPass'.$i, 'token' => 'tok-'.$i],
                'ip_address' => '10.99.88.'.$i,
                'user_agent' => 'SecretBrowser/'.$i,
                'created_at' => now()->subMinutes(15 - $i),
            ]);
        }

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Admin Audit')
            ->assertSee('Menambahkan pengguna')
            ->assertSee('Manajemen Pengguna')
            ->assertDontSee('10.99.88.10')
            ->assertDontSee('SecretBrowser/10')
            ->assertDontSee('TopSecretPass10')
            ->assertDontSee('tok-10')
            ->assertDontSee('secret-admin@example.test');

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertViewHas('recentActivities', fn ($activities): bool => $activities->count() === 8);

        foreach ([$operator, $technician] as $nonAdmin) {
            Livewire::actingAs($nonAdmin)
                ->test(Dashboard::class)
                ->assertViewHas('recentActivities', fn ($activities): bool => $activities->isEmpty())
                ->assertDontSee('Admin Audit')
                ->assertDontSee('Menambahkan pengguna');
        }
    }

    public function test_livewire_components_render_without_error_with_finalized_layout(): void
    {
        $admin = $this->createUser('admin');
        $operator = $this->createUser('operator');
        $technician = $this->createUser('teknisi');

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertOk()
            ->call('refreshDashboard')
            ->assertOk();

        Livewire::actingAs($operator)->test(Dashboard::class)->assertOk();
        Livewire::actingAs($technician)->test(Dashboard::class)->assertOk();
        Livewire::actingAs($admin)->test(Profile::class)->assertOk();
        Livewire::actingAs($admin)->test(ActivityLogs::class)->assertOk();
        Livewire::actingAs($admin)->test(UserIndex::class)->assertOk();
    }

    public function test_dashboard_exposes_optical_health_priority_odps_alerts_and_theme_toggle(): void
    {
        $admin = $this->createUser('admin');
        $area = Area::factory()->create(['code' => 'PMK', 'name' => 'Pamanukan']);
        $olt = Olt::factory()->for($area)->create();
        $pon = Pon::factory()->for($olt)->create(['pon_number' => 1]);

        $odpFull = Odp::factory()->for($pon)->create([
            'area_id' => $area->id,
            'code' => 'ODP-CRIT-01',
            'name' => 'ODP Kritis Full',
            'status' => OdpStatus::Active,
            'has_additional_splitter' => true,
            'additional_splitter_ratio' => '1:4',
        ]);
        $port1 = OdpPort::factory()->for($odpFull)->create(['port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        OdpPort::factory()->for($odpFull)->create(['port_number' => 2, 'status' => OdpPortStatus::Damaged]);

        Customer::factory()->for($area)->for($port1, 'odpPort')->create(['status' => CustomerStatus::Active, 'rx_power_dbm' => '-19.50']);
        Customer::factory()->for($area)->create(['status' => CustomerStatus::Active, 'rx_power_dbm' => '-25.50']);
        Customer::factory()->for($area)->create(['status' => CustomerStatus::Active, 'rx_power_dbm' => '-29.10']);
        Customer::factory()->for($area)->create(['status' => CustomerStatus::Pending, 'rx_power_dbm' => null]);

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertOk()
            ->assertViewHas('opticalHealth', [
                'optimal' => 1,
                'warning' => 1,
                'critical' => 1,
                'unmeasured' => 1,
                'measured_total' => 3,
            ])
            ->assertViewHas('splitterOdpsCount', 1)
            ->assertViewHas('priorityOdps', fn ($rows): bool => $rows->count() === 1 && $rows->first()['code'] === 'ODP-CRIT-01')
            ->assertSee('Watchlist ODP prioritas tinggi')
            ->assertSee('ODP Kritis Full')
            ->assertSee('Splitter 1:4')
            ->assertSee('Auto-Live 60d')
            ->call('toggleAutoRefresh')
            ->assertSet('autoRefresh', false)
            ->assertSee('Jeda Live');

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('NOC LIVE')
            ->assertSee('Alert Operasional NOC')
            ->assertSee('ODP penuh (0 port sisa)')
            ->assertSee('Port ODP berstatus rusak')
            ->assertSee('Pelanggan redaman kritis');
    }

    public function test_workspace_tab_bar_renders_smart_keys_wire_navigate_and_logout_cleanup(): void
    {
        $admin = $this->createUser('admin');
        $area = Area::factory()->create(['code' => 'TAB', 'name' => 'Wilayah Tab']);
        $olt = Olt::factory()->for($area)->create();
        $pon = Pon::factory()->for($olt)->create(['pon_number' => 1]);
        $odp1 = Odp::factory()->for($pon)->create(['area_id' => $area->id, 'code' => 'ODP-TAB-1', 'name' => 'ODP Tab Satu']);
        $odp2 = Odp::factory()->for($pon)->create(['area_id' => $area->id, 'code' => 'ODP-TAB-2', 'name' => 'ODP Tab Dua']);

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('simftthWorkspaceTabs', false)
            ->assertSee("simftth-tabs-{$admin->id}", false)
            ->assertSee('data-tab-key="dashboard"', false)
            ->assertSee('data-tab-pinned="true"', false)
            ->assertSee('wire:navigate', false)
            ->assertSee("clearWorkspaceTabs({$admin->id})", false);

        // Index routes share a stable route-name tab key
        $this->actingAs($admin)
            ->get(route('customers.index', ['status' => 'active']))
            ->assertOk()
            ->assertSee('data-tab-key="customers.index"', false)
            ->assertSee('data-tab-pinned="false"', false);

        // Distinct detail records render distinct tab keys so they open side-by-side
        $this->actingAs($admin)
            ->get(route('odps.show', $odp1))
            ->assertOk()
            ->assertSee('data-tab-key="odps/'.$odp1->id.'"', false);

        $this->actingAs($admin)
            ->get(route('odps.show', $odp2))
            ->assertOk()
            ->assertSee('data-tab-key="odps/'.$odp2->id.'"', false);

        // Map layers use separate tab keys so ODP & Customer maps do not overwrite each other
        $this->actingAs($admin)
            ->get(route('odps.map', ['layerFilter' => 'odps']))
            ->assertOk()
            ->assertSee('data-tab-key="odps.map:odps"', false)
            ->assertSee('data-tab-title="Peta Khusus ODP"', false);

        $this->actingAs($admin)
            ->get(route('odps.map', ['layerFilter' => 'customers']))
            ->assertOk()
            ->assertSee('data-tab-key="odps.map:customers"', false)
            ->assertSee('data-tab-title="Peta Khusus Pelanggan"', false);

        // Edit and user detail pages carry entity names in data-tab-title
        $this->actingAs($admin)
            ->get(route('odps.edit', $odp1))
            ->assertOk()
            ->assertSee('data-tab-title="Edit: ODP Tab Satu"', false)
            ->assertSee('data-tab-type="edit"', false);

        $operator = $this->createUser('operator', true, ['name' => 'Budi Operator']);
        $this->actingAs($admin)
            ->get(route('users.show', $operator))
            ->assertOk()
            ->assertSee('data-tab-title="Pengguna: Budi Operator"', false)
            ->assertSee('Detail pengguna');

        // Tab UX features & non-sticky top chrome / full-page scroll
        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('reopenLastClosedTab', false)
            ->assertSee('togglePin', false)
            ->assertSee('openContextMenu', false)
            ->assertSee('data-top-chrome class="sticky top-0 z-30"', false)
            ->assertDontSee('sticky top-16 z-20', false)
            ->assertSee('overflow-x-clip', false)
            ->assertDontSee('overflow-x-hidden', false);

        $this->actingAs($admin)
            ->get('/odps/999999')
            ->assertNotFound()
            ->assertSee('data-tab-error="404"', false);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUser(string $role, bool $isActive = true, array $attributes = []): User
    {
        $user = User::factory()->create([
            'password' => Hash::make('StrongPass123!'),
            'is_active' => $isActive,
            ...$attributes,
        ]);
        $user->assignRole($role);

        return $user;
    }
}

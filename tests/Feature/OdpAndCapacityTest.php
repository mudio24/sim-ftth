<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Livewire\Odps\Index as OdpIndex;
use App\Livewire\Odps\ManagePorts;
use App\Livewire\Odps\Map as OdpMap;
use App\Livewire\Odps\OdpForm;
use App\Livewire\Odps\Show as OdpShow;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\OdpNote;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\User;
use App\Services\OdpCapacityService;
use App\Services\OdpService;
use Database\Seeders\RoleSeeder;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class OdpAndCapacityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->withoutVite();
    }

    public function test_admin_can_perform_odp_crud_and_auto_generate_ports(): void
    {
        $admin = $this->createUser('admin');
        $area = Area::factory()->create(['name' => 'Rancadaka', 'code' => 'RCD']);
        $olt = Olt::factory()->for($area)->create(['name' => 'OLT RCD 1']);
        $pon = Pon::factory()->for($olt)->create(['pon_number' => 1]);

        Livewire::actingAs($admin)
            ->test(OdpForm::class)
            ->set('ponId', (string) $pon->id)
            ->set('name', 'ODP Rancadaka 01')
            ->set('code', 'odp-rcd-01')
            ->set('address', 'Jl. Rancadaka Timur')
            ->set('locationHint', 'Tiang depan balai desa')
            ->set('useGps', true)
            ->set('coordinates', '-6.3123456, 107.8123456')
            ->set('portCapacity', 8)
            ->set('status', 'active')
            ->call('save')
            ->assertHasNoErrors();

        $odp = Odp::query()->where('code', 'ODP-RCD-01')->firstOrFail();
        $this->assertSame($area->id, $odp->area_id);
        $this->assertTrue($odp->pon->is($pon));
        $this->assertCount(8, $odp->ports);
        $this->assertEquals([1, 2, 3, 4, 5, 6, 7, 8], $odp->ports()->orderBy('port_number')->pluck('port_number')->all());
        $this->assertDatabaseHas('odp_capacity_histories', [
            'odp_id' => $odp->id,
            'total_ports' => 8,
            'available_ports' => 8,
        ]);

        $this->actingAs($admin)
            ->get(route('odps.show', $odp))
            ->assertOk()
            ->assertSee('ODP Rancadaka 01')
            ->assertSee('Rancadaka')
            ->assertSee('OLT RCD 1')
            ->assertSee('PON 1');

        Livewire::actingAs($admin)
            ->test(OdpForm::class, ['odp' => $odp])
            ->set('name', 'ODP Rancadaka 01 Rev')
            ->set('portCapacity', 10)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('ODP Rancadaka 01 Rev', $odp->fresh()->name);
        $this->assertCount(10, $odp->ports()->get());

        // Cannot delete ODP that still has ports
        Livewire::actingAs($admin)
            ->test(OdpIndex::class)
            ->call('confirmDelete', $odp->id)
            ->call('deleteConfirmed')
            ->assertSee('tidak dapat dihapus');
        $this->assertDatabaseHas('odps', ['id' => $odp->id]);

        // ODP with 0 ports and no histories can be deleted
        $emptyOdp = Odp::factory()->for($pon)->create(['area_id' => $area->id]);
        Livewire::actingAs($admin)
            ->test(OdpIndex::class)
            ->call('confirmDelete', $emptyOdp->id)
            ->call('deleteConfirmed')
            ->assertHasNoErrors();
        $this->assertDatabaseMissing('odps', ['id' => $emptyOdp->id]);
    }

    public function test_odp_code_must_be_unique_and_pon_must_be_valid(): void
    {
        $admin = $this->createUser('admin');
        $pon = Pon::factory()->create();
        Odp::factory()->for($pon)->create(['area_id' => $pon->olt->area_id, 'code' => 'ODP-UNIQ-01']);

        Livewire::actingAs($admin)
            ->test(OdpForm::class)
            ->set('ponId', '999999')
            ->set('name', 'ODP Duplikat')
            ->set('code', 'odp-uniq-01')
            ->call('save')
            ->assertHasErrors(['pon_id', 'code']);

        $this->expectException(UniqueConstraintViolationException::class);
        Odp::factory()->for($pon)->create(['area_id' => $pon->olt->area_id, 'code' => 'ODP-UNIQ-01']);
    }

    public function test_odp_gps_coordinate_validation(): void
    {
        $admin = $this->createUser('admin');
        $pon = Pon::factory()->create();

        // Missing coordinates when useGps is true
        Livewire::actingAs($admin)
            ->test(OdpForm::class)
            ->set('ponId', (string) $pon->id)
            ->set('name', 'ODP GPS Required')
            ->set('code', 'ODP-GPS-01')
            ->set('useGps', true)
            ->call('save')
            ->assertHasErrors(['coordinates']);

        // Out of bounds coordinates
        Livewire::actingAs($admin)
            ->test(OdpForm::class)
            ->set('ponId', (string) $pon->id)
            ->set('name', 'ODP GPS Bounds')
            ->set('code', 'ODP-GPS-02')
            ->set('useGps', true)
            ->set('coordinates', '-91, 181')
            ->call('save')
            ->assertHasErrors(['coordinates']);

        // Google Maps URL paste is parsed cleanly
        Livewire::actingAs($admin)
            ->test(OdpForm::class)
            ->set('ponId', (string) $pon->id)
            ->set('name', 'ODP GPS GMaps URL')
            ->set('code', 'ODP-GPS-03')
            ->set('useGps', true)
            ->set('coordinates', 'https://www.google.com/maps/@-6.3100000,107.8200000,17z')
            ->call('save')
            ->assertHasNoErrors();

        $gmapsOdp = Odp::query()->where('code', 'ODP-GPS-03')->firstOrFail();
        $this->assertEquals(-6.31, (float) $gmapsOdp->latitude);
        $this->assertEquals(107.82, (float) $gmapsOdp->longitude);

        // Without GPS is allowed and keeps null coordinates
        Livewire::actingAs($admin)
            ->test(OdpForm::class)
            ->set('ponId', (string) $pon->id)
            ->set('name', 'ODP Tanpa GPS')
            ->set('code', 'ODP-NOGPS-01')
            ->set('useGps', false)
            ->set('portCapacity', 4)
            ->call('save')
            ->assertHasNoErrors();

        $noGpsOdp = Odp::query()->where('code', 'ODP-NOGPS-01')->firstOrFail();
        $this->assertNull($noGpsOdp->latitude);
        $this->assertNull($noGpsOdp->longitude);

        $this->actingAs($admin)
            ->get(route('odps.show', $noGpsOdp))
            ->assertOk()
            ->assertSee('Lokasi GPS belum ditentukan');
    }

    public function test_no_duplicate_port_numbers_and_transactional_capacity_resize(): void
    {
        $admin = $this->createUser('admin');
        $odp = Odp::factory()->create(['status' => OdpStatus::Active]);
        app(OdpService::class)->syncPortCapacity($odp, 4, $admin);

        // Mark port 3 as reserved so shrinking from 4 -> 2 must fail atomically
        $port3 = OdpPort::query()->where('odp_id', $odp->id)->where('port_number', 3)->firstOrFail();
        $port3->update(['status' => OdpPortStatus::Reserved]);

        try {
            app(OdpService::class)->syncPortCapacity($odp, 2, $admin);
            $this->fail('Expected DomainException was not thrown.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('Port 3', $exception->getMessage());
        }

        // Transaction rolled back: port 4 must still exist
        $this->assertCount(4, $odp->ports()->get());

        // DB unique constraint prevents duplicate port number
        $this->expectException(UniqueConstraintViolationException::class);
        OdpPort::factory()->for($odp)->create(['port_number' => 1]);
    }

    public function test_capacity_service_calculations_and_classifications(): void
    {
        config()->set('ftth.capacity.near_full_threshold_percent', 70);
        $capacityService = app(OdpCapacityService::class);
        $pon = Pon::factory()->create();

        // 1. Available (< 70%, 1 occupied + 3 available)
        $odpAvailable = Odp::factory()->for($pon)->create(['area_id' => $pon->olt->area_id, 'status' => OdpStatus::Active]);
        OdpPort::factory()->for($odpAvailable)->create(['port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        OdpPort::factory()->for($odpAvailable)->create(['port_number' => 2, 'status' => OdpPortStatus::Available]);
        OdpPort::factory()->for($odpAvailable)->create(['port_number' => 3, 'status' => OdpPortStatus::Available]);
        OdpPort::factory()->for($odpAvailable)->create(['port_number' => 4, 'status' => OdpPortStatus::Available]);

        $availMetrics = $capacityService->calculateForOdp($odpAvailable);
        $this->assertSame('available', $availMetrics['classification']);
        $this->assertSame(3, $availMetrics['available_ports']);
        $this->assertSame(25.0, $availMetrics['utilization_percentage']);

        // 2. Nearly full (>= 70%, 3 occupied + 1 available)
        $odpNearFull = Odp::factory()->for($pon)->create(['area_id' => $pon->olt->area_id, 'status' => OdpStatus::Active]);
        OdpPort::factory()->for($odpNearFull)->create(['port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        OdpPort::factory()->for($odpNearFull)->create(['port_number' => 2, 'status' => OdpPortStatus::Occupied]);
        OdpPort::factory()->for($odpNearFull)->create(['port_number' => 3, 'status' => OdpPortStatus::Occupied]);
        OdpPort::factory()->for($odpNearFull)->create(['port_number' => 4, 'status' => OdpPortStatus::Available]);

        $nearMetrics = $capacityService->calculateForOdp($odpNearFull);
        $this->assertSame('near_full', $nearMetrics['classification']);
        $this->assertSame(75.0, $nearMetrics['utilization_percentage']);

        // 3. Full when 0 available because ports are occupied + reserved + damaged
        $odpFull = Odp::factory()->for($pon)->create(['area_id' => $pon->olt->area_id, 'status' => OdpStatus::Active]);
        OdpPort::factory()->for($odpFull)->create(['port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        OdpPort::factory()->for($odpFull)->create(['port_number' => 2, 'status' => OdpPortStatus::Reserved]);
        OdpPort::factory()->for($odpFull)->create(['port_number' => 3, 'status' => OdpPortStatus::Damaged]);

        $fullMetrics = $capacityService->calculateForOdp($odpFull);
        $this->assertSame('full', $fullMetrics['classification']);
        $this->assertSame(0, $fullMetrics['available_ports']);
        $this->assertSame(1, $fullMetrics['reserved_ports']);
        $this->assertSame(1, $fullMetrics['damaged_ports']);

        // 4. Maintenance must NOT be classified as available even when ports are available
        $odpMaintenance = Odp::factory()->for($pon)->create(['area_id' => $pon->olt->area_id, 'status' => OdpStatus::Maintenance]);
        OdpPort::factory()->for($odpMaintenance)->create(['port_number' => 1, 'status' => OdpPortStatus::Available]);
        OdpPort::factory()->for($odpMaintenance)->create(['port_number' => 2, 'status' => OdpPortStatus::Available]);

        $maintMetrics = $capacityService->calculateForOdp($odpMaintenance);
        $this->assertSame('maintenance', $maintMetrics['classification']);
        $this->assertSame('Maintenance', $maintMetrics['label']);

        $summary = $capacityService->getDashboardSummary();
        $this->assertSame(1, $summary['available']);
        $this->assertSame(1, $summary['near_full']);
        $this->assertSame(1, $summary['full']);
        $this->assertSame(1, $summary['maintenance']);
    }

    public function test_port_status_rules_for_reserved_damaged_and_occupied_ports(): void
    {
        $admin = $this->createUser('admin');
        $odp = Odp::factory()->create(['status' => OdpStatus::Active]);
        $port = OdpPort::factory()->for($odp)->create(['port_number' => 1, 'status' => OdpPortStatus::Available]);

        $this->assertTrue($port->isUsableForCustomer());

        // Available -> Reserved
        Livewire::actingAs($admin)
            ->test(ManagePorts::class, ['odp' => $odp])
            ->call('changePortStatus', $port->id, 'reserved');
        $this->assertSame(OdpPortStatus::Reserved, $port->fresh()->status);
        $this->assertFalse($port->fresh()->isUsableForCustomer());

        // Reserved -> Damaged
        Livewire::actingAs($admin)
            ->test(ManagePorts::class, ['odp' => $odp])
            ->call('changePortStatus', $port->id, 'damaged');
        $this->assertSame(OdpPortStatus::Damaged, $port->fresh()->status);
        $this->assertFalse($port->fresh()->isUsableForCustomer());

        // Damaged -> Available
        Livewire::actingAs($admin)
            ->test(ManagePorts::class, ['odp' => $odp])
            ->call('changePortStatus', $port->id, 'available');
        $this->assertSame(OdpPortStatus::Available, $port->fresh()->status);

        // Occupied port with active customer cannot be manually set to available
        $occupiedPort = OdpPort::factory()->for($odp)->create(['port_number' => 2, 'status' => OdpPortStatus::Occupied]);
        Customer::factory()->for($odp->area)->for($occupiedPort, 'odpPort')->create(['status' => CustomerStatus::Active]);

        Livewire::actingAs($admin)
            ->test(ManagePorts::class, ['odp' => $odp])
            ->call('changePortStatus', $occupiedPort->id, 'available')
            ->assertSee('terpakai tidak dapat diubah');
        $this->assertSame(OdpPortStatus::Occupied, $occupiedPort->fresh()->status);
    }

    public function test_role_based_authorization_for_odp_ports_notes_and_photos(): void
    {
        Storage::fake('local');

        $operator = $this->createUser('operator');
        $technician = $this->createUser('teknisi');
        $otherTechnician = $this->createUser('teknisi');

        $pon = Pon::factory()->create();
        $odp = Odp::factory()->for($pon)->create(['area_id' => $pon->olt->area_id, 'latitude' => '-6.3', 'longitude' => '107.8']);
        $port = OdpPort::factory()->for($odp)->create(['port_number' => 1, 'status' => OdpPortStatus::Available]);

        // Operator can access create/edit and manage ports
        $this->actingAs($operator)->get(route('odps.create'))->assertOk();
        $this->actingAs($operator)->get(route('odps.edit', $odp))->assertOk();
        $this->actingAs($operator)->get(route('odps.map'))->assertOk();

        // Technician can view ODP, ports, GPS map, add/edit own note, report damaged port
        $this->actingAs($technician)->get(route('odps.index'))->assertOk();
        $this->actingAs($technician)->get(route('odps.show', $odp))->assertOk();
        $this->actingAs($technician)->get(route('odps.ports', $odp))->assertOk();
        $this->actingAs($technician)->get(route('odps.map'))->assertOk();

        // Technician blocked from create/edit ODP routes
        $this->actingAs($technician)->get(route('odps.create'))->assertForbidden();
        $this->actingAs($technician)->get(route('odps.edit', $odp))->assertForbidden();

        // Technician blocked from reserving port or resizing capacity
        Livewire::actingAs($technician)
            ->test(ManagePorts::class, ['odp' => $odp])
            ->call('changePortStatus', $port->id, 'reserved')
            ->assertForbidden();

        Livewire::actingAs($technician)
            ->test(ManagePorts::class, ['odp' => $odp])
            ->set('targetCapacity', 12)
            ->call('updateCapacity')
            ->assertForbidden();

        // Technician CAN report damaged port
        Livewire::actingAs($technician)
            ->test(ManagePorts::class, ['odp' => $odp])
            ->call('changePortStatus', $port->id, 'damaged')
            ->assertHasNoErrors();
        $this->assertSame(OdpPortStatus::Damaged, $port->fresh()->status);

        // Technician can add & edit OWN note, but cannot edit ANOTHER technician's note
        Livewire::actingAs($technician)
            ->test(OdpShow::class, ['odp' => $odp])
            ->set('noteBody', 'Kabel feeder aman')
            ->call('addNote')
            ->assertHasNoErrors();

        $note = OdpNote::query()->where('odp_id', $odp->id)->firstOrFail();

        Livewire::actingAs($technician)
            ->test(OdpShow::class, ['odp' => $odp])
            ->call('startEditNote', $note->id)
            ->set('editingNoteBody', 'Kabel feeder aman dicek ulang')
            ->call('saveEditedNote')
            ->assertHasNoErrors();

        Livewire::actingAs($otherTechnician)
            ->test(OdpShow::class, ['odp' => $odp])
            ->call('startEditNote', $note->id)
            ->assertForbidden();
    }

    public function test_odp_photo_upload_validation_and_authorized_access(): void
    {
        Storage::fake('local');

        $technician = $this->createUser('teknisi');
        $odp = Odp::factory()->create();

        // Reject invalid file type
        Livewire::actingAs($technician)
            ->test(OdpShow::class, ['odp' => $odp])
            ->set('photo', UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'))
            ->call('uploadPhoto')
            ->assertHasErrors(['photo']);

        // Accept valid image
        $image = UploadedFile::fake()->image('odp-tiang.jpg', 800, 600);
        Livewire::actingAs($technician)
            ->test(OdpShow::class, ['odp' => $odp])
            ->set('photo', $image)
            ->set('photoCaption', 'Kondisi box ODP')
            ->call('uploadPhoto')
            ->assertHasNoErrors();

        $photo = $odp->photos()->firstOrFail();
        $this->assertSame('local', $photo->storage_disk);
        Storage::disk('local')->assertExists($photo->path);

        // Authorized user can view photo; guest is redirected to login
        $this->actingAs($technician)
            ->get(route('odps.photos.show', [$odp, $photo]))
            ->assertOk();

        auth()->logout();
        $this->get(route('odps.photos.show', [$odp, $photo]))
            ->assertRedirect(route('login'));
    }

    public function test_odp_map_displays_only_actual_gps_coordinates(): void
    {
        $technician = $this->createUser('teknisi');
        $pon = Pon::factory()->create();

        $withGps = Odp::factory()->for($pon)->create([
            'area_id' => $pon->olt->area_id,
            'name' => 'ODP Peta Valid',
            'code' => 'ODP-MAP-01',
            'latitude' => '-6.3500000',
            'longitude' => '107.8500000',
        ]);
        $withoutGps = Odp::factory()->for($pon)->create([
            'area_id' => $pon->olt->area_id,
            'name' => 'ODP Tanpa Koordinat',
            'code' => 'ODP-MAP-02',
            'latitude' => null,
            'longitude' => null,
        ]);

        Livewire::actingAs($technician)
            ->test(OdpMap::class)
            ->assertOk()
            ->assertViewHas('markers', fn (array $markers): bool => count($markers) === 1 && $markers[0]['code'] === $withGps->code)
            ->assertSee($withoutGps->name);
    }

    public function test_network_map_displays_both_odps_and_customers_with_layer_and_status_filters(): void
    {
        $technician = $this->createUser('teknisi');
        $pon = Pon::factory()->create();
        $area = $pon->olt->area;

        $odp = Odp::factory()->for($pon)->create([
            'area_id' => $area->id,
            'name' => 'ODP Peta Gabungan',
            'code' => 'ODP-NET-01',
            'latitude' => '-6.2200000',
            'longitude' => '107.8200000',
        ]);
        $port = OdpPort::factory()->for($odp)->create([
            'port_number' => 1,
            'status' => OdpPortStatus::Occupied,
        ]);

        $activeCustomerWithGps = Customer::factory()->for($area)->for($port, 'odpPort')->create([
            'name' => 'Pelanggan Aktif GPS',
            'status' => CustomerStatus::Active,
            'latitude' => '-6.2210000',
            'longitude' => '107.8210000',
            'rx_power_dbm' => '-19.40',
        ]);
        $pendingCustomerWithGps = Customer::factory()->for($area)->create([
            'odp_port_id' => null,
            'name' => 'Pelanggan Pending GPS',
            'status' => CustomerStatus::Pending,
            'latitude' => '-6.2220000',
            'longitude' => '107.8220000',
        ]);
        Customer::factory()->for($area)->create([
            'odp_port_id' => null,
            'name' => 'Pelanggan Tanpa GPS',
            'status' => CustomerStatus::Pending,
            'latitude' => null,
            'longitude' => null,
        ]);

        // Default layer "all": shows both ODP and 2 GPS customers (excluding non-GPS customer)
        Livewire::actingAs($technician)
            ->test(OdpMap::class)
            ->assertOk()
            ->assertViewHas('markers', fn (array $m): bool => count($m) === 1 && $m[0]['code'] === 'ODP-NET-01')
            ->assertViewHas('customerMarkers', function (array $cm) use ($activeCustomerWithGps): bool {
                $names = array_column($cm, 'name');
                $activeRow = collect($cm)->firstWhere('id', $activeCustomerWithGps->id);

                return count($cm) === 2
                    && in_array('Pelanggan Aktif GPS', $names, true)
                    && in_array('Pelanggan Pending GPS', $names, true)
                    && $activeRow !== null
                    && $activeRow['odp_code'] === 'ODP-NET-01'
                    && $activeRow['port_number'] === 1
                    && $activeRow['odp_lat'] === -6.22;
            })
            ->assertViewHas('customersWithoutCoordinatesCount', 1)
            // Switch to customers-only layer + filter status = active
            ->set('layerFilter', 'customers')
            ->set('customerStatusFilter', 'active')
            ->assertViewHas('markers', fn (array $m): bool => count($m) === 0)
            ->assertViewHas('customerMarkers', fn (array $cm): bool => count($cm) === 1 && $cm[0]['name'] === 'Pelanggan Aktif GPS')
            // Switch to odps-only layer
            ->set('layerFilter', 'odps')
            ->assertViewHas('markers', fn (array $m): bool => count($m) === 1)
            ->assertViewHas('customerMarkers', fn (array $cm): bool => count($cm) === 0);

        // Customer detail page renders Leaflet map container when GPS coordinates exist
        $this->actingAs($technician)
            ->get(route('customers.show', $activeCustomerWithGps))
            ->assertOk()
            ->assertSee('data-odp-detail-map', false);

        // Quick NOC filters: onlyWithSplitter and onlyCriticalRx
        $odp->update(['has_additional_splitter' => true, 'additional_splitter_ratio' => '1:8']);
        $pendingCustomerWithGps->update(['rx_power_dbm' => '-28.50']);

        Livewire::actingAs($technician)
            ->test(OdpMap::class)
            ->set('onlyWithSplitter', true)
            ->set('onlyCriticalRx', true)
            ->assertViewHas('markers', fn (array $m): bool => count($m) === 1 && $m[0]['has_splitter'] === true)
            ->assertViewHas('customerMarkers', fn (array $cm): bool => count($cm) === 1 && $cm[0]['name'] === 'Pelanggan Pending GPS');
    }

    private function createUser(string $role): User
    {
        $user = User::factory()->create([
            'password' => Hash::make('StrongPass123!'),
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }
}

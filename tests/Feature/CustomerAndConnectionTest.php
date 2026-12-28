<?php

namespace Tests\Feature;

use App\Enums\ConnectionHistoryAction;
use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Livewire\ConnectionHistories;
use App\Livewire\Customers\CustomerForm;
use App\Livewire\Customers\Index as CustomerIndex;
use App\Livewire\Customers\ManageConnection;
use App\Livewire\Customers\Show as CustomerShow;
use App\Livewire\Dashboard;
use App\Models\Area;
use App\Models\Customer;
use App\Models\CustomerConnectionHistory;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\User;
use App\Services\CustomerConnectionService;
use App\Services\OdpCapacityService;
use Database\Seeders\RoleSeeder;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerAndConnectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->withoutVite();
    }

    public function test_admin_can_perform_customer_crud_and_deactivate(): void
    {
        $admin = $this->createUser('admin');
        $area = Area::factory()->create(['name' => 'Rancadaka', 'code' => 'RCD']);

        Livewire::actingAs($admin)
            ->test(CustomerForm::class)
            ->set('areaId', (string) $area->id)
            ->set('name', 'Budi Santoso')
            ->set('phone', '081234567890')
            ->set('email', 'BUDI@EXAMPLE.TEST')
            ->set('address', 'Jl. Melati No. 12')
            ->set('coordinates', '-6.3100000, 107.8100000')
            ->set('servicePackage', 'Home 20 Mbps')
            ->set('status', 'pending')
            ->set('notes', 'Calon pelanggan baru')
            ->call('save')
            ->assertHasNoErrors();

        $customer = Customer::query()->where('name', 'Budi Santoso')->firstOrFail();
        $this->assertSame('Budi Santoso', $customer->name);
        $this->assertSame('budi@example.test', $customer->email);
        $this->assertSame(CustomerStatus::Pending, $customer->status);
        $this->assertNull($customer->odp_port_id);

        $this->actingAs($admin)
            ->get(route('customers.show', $customer))
            ->assertOk()
            ->assertSee('Budi Santoso')
            ->assertSee('Home 20 Mbps');

        Livewire::actingAs($admin)
            ->test(CustomerForm::class, ['customer' => $customer])
            ->set('name', 'Budi Santoso Rev')
            ->set('phone', '081299990000')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('customers.show', $customer));

        $this->assertSame('Budi Santoso Rev', $customer->fresh()->name);

        Livewire::actingAs($admin)
            ->test(CustomerIndex::class)
            ->call('confirmDeactivate', $customer->id)
            ->call('deactivateConfirmed')
            ->assertHasNoErrors();

        $this->assertSame(CustomerStatus::Inactive, $customer->fresh()->status);
    }

    public function test_customer_inputs_are_validated(): void
    {
        $admin = $this->createUser('admin');
        $area = Area::factory()->create();

        Livewire::actingAs($admin)
            ->test(CustomerForm::class)
            ->set('areaId', (string) $area->id)
            ->set('name', '')
            ->set('email', 'bukan-email')
            ->set('address', '')
            ->set('coordinates', '95, 190')
            ->call('save')
            ->assertHasErrors(['name', 'email', 'address', 'coordinates']);
    }

    public function test_customer_can_connect_to_available_port_and_updates_odp_capacity(): void
    {
        $admin = $this->createUser('admin');
        $area = Area::factory()->create();
        $olt = Olt::factory()->for($area)->create();
        $pon = Pon::factory()->for($olt)->create(['pon_number' => 1]);
        $odp = Odp::factory()->for($pon)->create(['area_id' => $area->id, 'status' => OdpStatus::Active]);
        $port1 = OdpPort::factory()->for($odp)->create(['port_number' => 1, 'status' => OdpPortStatus::Available]);
        OdpPort::factory()->for($odp)->create(['port_number' => 2, 'status' => OdpPortStatus::Available]);

        $customer = Customer::factory()->for($area)->create(['status' => CustomerStatus::Pending]);

        Livewire::actingAs($admin)
            ->test(ManageConnection::class, ['customer' => $customer])
            ->set('areaId', (string) $area->id)
            ->set('oltId', (string) $olt->id)
            ->set('ponId', (string) $pon->id)
            ->set('odpId', (string) $odp->id)
            ->set('portId', (string) $port1->id)
            ->set('reason', 'Instalasi awal')
            ->set('notes', 'Pemasangan lancar')
            ->call('saveConnection')
            ->assertHasNoErrors()
            ->assertRedirect(route('customers.show', $customer));

        $customer->refresh();
        $this->assertSame(CustomerStatus::Active, $customer->status);
        $this->assertSame($port1->id, $customer->odp_port_id);
        $this->assertSame(OdpPortStatus::Occupied, $port1->fresh()->status);

        $this->assertDatabaseHas('customer_connection_histories', [
            'customer_id' => $customer->id,
            'new_odp_port_id' => $port1->id,
            'action' => ConnectionHistoryAction::Installed->value,
            'new_status' => CustomerStatus::Active->value,
            'reason' => 'Instalasi awal',
            'ended_at' => null,
        ]);

        $capacity = app(OdpCapacityService::class)->calculateForOdp($odp);
        $this->assertSame(1, $capacity['occupied_ports']);
        $this->assertSame(1, $capacity['available_ports']);
        $this->assertSame(50.0, $capacity['utilization_percentage']);

        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertViewHas('stats', fn (array $stats): bool => $stats['totalCustomers'] === 1 && $stats['activeCustomers'] === 1);
    }

    public function test_occupied_reserved_and_damaged_ports_cannot_be_assigned(): void
    {
        $admin = $this->createUser('admin');
        $service = app(CustomerConnectionService::class);
        $odp = Odp::factory()->create(['status' => OdpStatus::Active]);

        $occupiedPort = OdpPort::factory()->for($odp)->create(['port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        $reservedPort = OdpPort::factory()->for($odp)->create(['port_number' => 2, 'status' => OdpPortStatus::Reserved]);
        $damagedPort = OdpPort::factory()->for($odp)->create(['port_number' => 3, 'status' => OdpPortStatus::Damaged]);

        $customer = Customer::factory()->for($odp->area)->create(['status' => CustomerStatus::Pending]);

        foreach ([$occupiedPort, $reservedPort, $damagedPort] as $blockedPort) {
            try {
                $service->connect($customer, $blockedPort, 'Uji port terlarang', null, $admin);
                $this->fail("Expected DomainException for port status {$blockedPort->status->value}");
            } catch (DomainException $exception) {
                $this->assertNotEmpty($exception->getMessage());
            }
        }

        $this->assertNull($customer->fresh()->odp_port_id);
    }

    public function test_one_customer_cannot_have_two_active_connections_and_same_port_cannot_be_shared(): void
    {
        $admin = $this->createUser('admin');
        $service = app(CustomerConnectionService::class);
        $odp = Odp::factory()->create(['status' => OdpStatus::Active]);

        $port1 = OdpPort::factory()->for($odp)->create(['port_number' => 1, 'status' => OdpPortStatus::Available]);
        $port2 = OdpPort::factory()->for($odp)->create(['port_number' => 2, 'status' => OdpPortStatus::Available]);

        $customerA = Customer::factory()->for($odp->area)->create(['status' => CustomerStatus::Pending]);
        $customerB = Customer::factory()->for($odp->area)->create(['status' => CustomerStatus::Pending]);

        $service->connect($customerA, $port1, 'Pasang A', null, $admin);

        // Customer A cannot connect to port2 while still having active connection on port1
        try {
            $service->connect($customerA->fresh(), $port2, 'Koneksi ganda', null, $admin);
            $this->fail('Expected DomainException for second active connection.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('sudah memiliki koneksi aktif', $exception->getMessage());
        }

        // Customer B cannot take port1 (simulates concurrent second process)
        try {
            $service->connect($customerB, $port1, 'Rebutan port 1', null, $admin);
            $this->fail('Expected DomainException when port1 already occupied.');
        } catch (DomainException $exception) {
            $this->assertStringContainsString('terpakai', $exception->getMessage());
        }

        // DB unique constraint on customers.odp_port_id enforces integrity at database level too
        $this->expectException(UniqueConstraintViolationException::class);
        Customer::factory()->for($odp->area)->create([
            'odp_port_id' => $port1->id,
            'status' => CustomerStatus::Active,
        ]);
    }

    public function test_moving_customer_between_ports_and_odps_preserves_history_and_updates_capacities(): void
    {
        $admin = $this->createUser('admin');
        $service = app(CustomerConnectionService::class);
        $capacityService = app(OdpCapacityService::class);

        $odpOld = Odp::factory()->create(['status' => OdpStatus::Active]);
        $oldPort = OdpPort::factory()->for($odpOld)->create(['port_number' => 1, 'status' => OdpPortStatus::Available]);

        $odpNew = Odp::factory()->create(['status' => OdpStatus::Active]);
        $newPort = OdpPort::factory()->for($odpNew)->create(['port_number' => 1, 'status' => OdpPortStatus::Available]);

        $customer = Customer::factory()->for($odpOld->area)->create(['status' => CustomerStatus::Pending]);
        $service->connect($customer, $oldPort, 'Pasang awal', null, $admin);

        $this->assertSame(1, $capacityService->calculateForOdp($odpOld)['occupied_ports']);
        $this->assertSame(0, $capacityService->calculateForOdp($odpNew)['occupied_ports']);

        $service->move($customer->fresh(), $newPort, 'Migrasi ke ODP terdekat', 'Kabel dirapikan', $admin);

        $customer->refresh();
        $this->assertSame($newPort->id, $customer->odp_port_id);
        $this->assertSame($odpNew->area_id, $customer->area_id);
        $this->assertSame(OdpPortStatus::Available, $oldPort->fresh()->status);
        $this->assertSame(OdpPortStatus::Occupied, $newPort->fresh()->status);

        // Old ODP freed, new ODP occupied
        $this->assertSame(0, $capacityService->calculateForOdp($odpOld)['occupied_ports']);
        $this->assertSame(1, $capacityService->calculateForOdp($odpOld)['available_ports']);
        $this->assertSame(1, $capacityService->calculateForOdp($odpNew)['occupied_ports']);
        $this->assertSame(0, $capacityService->calculateForOdp($odpNew)['available_ports']);

        // Both histories preserved; initial history has ended_at populated
        $histories = CustomerConnectionHistory::query()
            ->where('customer_id', $customer->id)
            ->orderBy('id')
            ->get();

        $this->assertCount(2, $histories);
        $this->assertNotNull($histories[0]->ended_at);
        $this->assertSame(ConnectionHistoryAction::Moved, $histories[1]->action);
        $this->assertSame($oldPort->id, $histories[1]->old_odp_port_id);
        $this->assertSame($newPort->id, $histories[1]->new_odp_port_id);
        $this->assertNull($histories[1]->ended_at);
    }

    public function test_disconnect_and_isolated_or_inactive_status_sync_release_ports(): void
    {
        $admin = $this->createUser('admin');
        $service = app(CustomerConnectionService::class);
        $capacityService = app(OdpCapacityService::class);

        $odp = Odp::factory()->create(['status' => OdpStatus::Active]);
        $port = OdpPort::factory()->for($odp)->create(['port_number' => 1, 'status' => OdpPortStatus::Available]);
        $customer = Customer::factory()->for($odp->area)->create(['status' => CustomerStatus::Pending]);

        $service->connect($customer, $port, 'Pasang awal', null, $admin);
        $this->assertSame(1, $capacityService->calculateForOdp($odp)['occupied_ports']);

        // Disconnect as isolated
        $service->disconnect($customer->fresh(), CustomerStatus::Isolated, 'Tunggakan', null, $admin);

        $customer->refresh();
        $this->assertSame(CustomerStatus::Isolated, $customer->status);
        $this->assertNull($customer->odp_port_id);
        $this->assertSame(OdpPortStatus::Available, $port->fresh()->status);
        $this->assertSame(0, $capacityService->calculateForOdp($odp)['occupied_ports']);
        $this->assertSame(1, $capacityService->calculateForOdp($odp)['available_ports']);

        // Reconnect, then edit status via CustomerForm to inactive -> must auto-release port
        $service->connect($customer, $port->fresh(), 'Bayar lunas', null, $admin);
        $this->assertSame(OdpPortStatus::Occupied, $port->fresh()->status);

        Livewire::actingAs($admin)
            ->test(CustomerForm::class, ['customer' => $customer->fresh()])
            ->set('status', 'inactive')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame(CustomerStatus::Inactive, $customer->fresh()->status);
        $this->assertNull($customer->fresh()->odp_port_id);
        $this->assertSame(OdpPortStatus::Available, $port->fresh()->status);

        // Isolated & inactive customers are NOT counted as active connections on Dashboard
        Livewire::actingAs($admin)
            ->test(Dashboard::class)
            ->assertViewHas('stats', fn (array $stats): bool => $stats['totalCustomers'] === 1 && $stats['activeCustomers'] === 0);
    }

    public function test_cascading_dropdowns_reset_children_when_parent_changes(): void
    {
        $admin = $this->createUser('admin');
        $area1 = Area::factory()->create();
        $area2 = Area::factory()->create();
        $olt1 = Olt::factory()->for($area1)->create();
        $pon1 = Pon::factory()->for($olt1)->create(['pon_number' => 1]);
        $odp1 = Odp::factory()->for($pon1)->create(['area_id' => $area1->id, 'status' => OdpStatus::Active]);
        $port1 = OdpPort::factory()->for($odp1)->create(['port_number' => 1, 'status' => OdpPortStatus::Available]);
        $customer = Customer::factory()->for($area1)->create();

        Livewire::actingAs($admin)
            ->test(ManageConnection::class, ['customer' => $customer])
            ->set('areaId', (string) $area1->id)
            ->set('oltId', (string) $olt1->id)
            ->set('ponId', (string) $pon1->id)
            ->set('odpId', (string) $odp1->id)
            ->set('portId', (string) $port1->id)
            ->set('areaId', (string) $area2->id)
            ->assertSet('oltId', '')
            ->assertSet('ponId', '')
            ->assertSet('odpId', '')
            ->assertSet('portId', '');
    }

    public function test_role_based_authorization_for_customers_and_connections(): void
    {
        $operator = $this->createUser('operator');
        $technician = $this->createUser('teknisi');

        $area = Area::factory()->create();
        $customer = Customer::factory()->for($area)->create();

        // Operator can view and manage
        $this->actingAs($operator)->get(route('customers.index'))->assertOk();
        $this->actingAs($operator)->get(route('customers.create'))->assertOk();
        $this->actingAs($operator)->get(route('customers.edit', $customer))->assertOk();
        $this->actingAs($operator)->get(route('customers.connection', $customer))->assertOk();

        // Technician can view read-only customer list, detail, and connection history
        $this->actingAs($technician)->get(route('customers.index'))->assertOk()->assertDontSee('Tambah pelanggan');
        $this->actingAs($technician)->get(route('customers.show', $customer))->assertOk();
        $this->actingAs($technician)->get(route('connection-histories.index'))->assertOk();

        // Technician blocked from mutating routes & Livewire actions
        $this->actingAs($technician)->get(route('customers.create'))->assertForbidden();
        $this->actingAs($technician)->get(route('customers.edit', $customer))->assertForbidden();
        $this->actingAs($technician)->get(route('customers.connection', $customer))->assertForbidden();

        Livewire::actingAs($technician)
            ->test(CustomerIndex::class)
            ->call('confirmDeactivate', $customer->id)
            ->assertForbidden();

        Livewire::actingAs($technician)
            ->test(CustomerShow::class, ['customer' => $customer])
            ->call('openDisconnectModal')
            ->assertForbidden();

        Role::findOrCreate('tanpa-akses', 'web');
        $noAccess = $this->createUser('tanpa-akses');
        $this->actingAs($noAccess)->get(route('customers.index'))->assertForbidden();
        $this->actingAs($noAccess)->get(route('connection-histories.index'))->assertForbidden();
    }

    public function test_customer_search_filters_and_pagination(): void
    {
        $admin = $this->createUser('admin');
        $area = Area::factory()->create();
        $olt = Olt::factory()->for($area)->create(['name' => 'OLT-SEARCH-ALPHA']);
        $pon = Pon::factory()->for($olt)->create(['pon_number' => 7]);
        $odp = Odp::factory()->for($pon)->create(['area_id' => $area->id, 'code' => 'ODP-CARIX-09', 'status' => OdpStatus::Active]);
        $port = OdpPort::factory()->for($odp)->create(['port_number' => 12, 'status' => OdpPortStatus::Occupied]);

        $target = Customer::factory()->for($area)->for($port, 'odpPort')->create([
            'name' => 'Ahmad Fulan',
            'phone' => '081122334455',
            'address' => 'Jalan Anggrek Raya 88',
            'status' => CustomerStatus::Active,
        ]);

        for ($i = 1; $i <= 16; $i++) {
            Customer::factory()->for($area)->create([
                'name' => sprintf('Pelanggan Lain %02d', $i),
                'phone' => sprintf('08990000%04d', $i),
                'address' => 'Jalan Mawar '.$i,
                'status' => CustomerStatus::Pending,
            ]);
        }

        // Pagination check (17 total -> 15 per page)
        Livewire::actingAs($admin)
            ->test(CustomerIndex::class)
            ->assertViewHas('customers', fn ($paginator): bool => $paginator->total() === 17 && $paginator->count() === 15);

        // Search by name, phone, address, ODP code, OLT name, PON number, port number
        foreach (['Ahmad Fulan', '081122334455', 'Anggrek Raya', 'ODP-CARIX-09', 'OLT-SEARCH-ALPHA', '7', '12'] as $term) {
            Livewire::actingAs($admin)
                ->test(CustomerIndex::class)
                ->set('search', $term)
                ->assertSee($target->name)
                ->assertDontSee('Pelanggan Lain 01');
        }

        // Cascading status & ODP filter
        Livewire::actingAs($admin)
            ->test(CustomerIndex::class)
            ->set('status', 'active')
            ->set('odpId', (string) $odp->id)
            ->assertSee($target->name)
            ->assertDontSee('Pelanggan Lain 01');

        // Global ConnectionHistories component renders without error
        Livewire::actingAs($admin)
            ->test(ConnectionHistories::class)
            ->assertOk();
    }

    public function test_customer_can_upload_view_replace_and_delete_ktp_house_and_registration_photos(): void
    {
        Storage::fake('local');

        $admin = $this->createUser('admin');
        $teknisi = $this->createUser('teknisi');
        Role::findOrCreate('tanpa-akses-foto', 'web');
        $noAccess = $this->createUser('tanpa-akses-foto');
        $area = Area::factory()->create();

        // 1. Create customer via CustomerForm with all 3 photos
        Livewire::actingAs($admin)
            ->test(CustomerForm::class)
            ->set('areaId', (string) $area->id)
            ->set('name', 'Pelanggan Foto Lengkap')
            ->set('address', 'Jl. Kenanga No. 10')
            ->set('status', 'pending')
            ->set('ktpPhoto', UploadedFile::fake()->image('ktp.jpg', 320, 200))
            ->set('housePhoto', UploadedFile::fake()->image('rumah.png', 320, 200))
            ->set('registrationPhoto', UploadedFile::fake()->image('regis.webp', 320, 200))
            ->call('save')
            ->assertHasNoErrors();

        $customer = Customer::query()->where('name', 'Pelanggan Foto Lengkap')->firstOrFail();
        $this->assertNotNull($customer->ktp_photo_path);
        $this->assertNotNull($customer->house_photo_path);
        $this->assertNotNull($customer->registration_photo_path);

        Storage::disk('local')->assertExists($customer->ktp_photo_path);
        Storage::disk('local')->assertExists($customer->house_photo_path);
        Storage::disk('local')->assertExists($customer->registration_photo_path);

        $this->assertDatabaseHas('activity_logs', [
            'action' => 'customer.photos_updated',
            'subject_type' => Customer::class,
            'subject_id' => $customer->id,
        ]);

        // 2. Private streaming endpoint authorizes viewers and blocks unauthorized users/guests
        auth()->logout();
        $this->get(route('customers.photos.show', [$customer, 'ktp']))->assertRedirect(route('login'));

        $this->actingAs($noAccess)
            ->get(route('customers.photos.show', [$customer, 'ktp']))
            ->assertForbidden();

        foreach (['ktp', 'house', 'registration'] as $type) {
            $this->actingAs($teknisi)
                ->get(route('customers.photos.show', [$customer, $type]))
                ->assertOk()
                ->assertHeader('X-Content-Type-Options', 'nosniff');
        }

        // Teknisi cannot upload or delete customer photos without customers.edit
        Livewire::actingAs($teknisi)
            ->test(CustomerShow::class, ['customer' => $customer])
            ->set('ktpPhoto', UploadedFile::fake()->image('hack.jpg', 100, 100))
            ->call('uploadPhoto', 'ktp')
            ->assertForbidden();

        Livewire::actingAs($teknisi)
            ->test(CustomerShow::class, ['customer' => $customer])
            ->call('deletePhoto', 'ktp')
            ->assertForbidden();

        // 3. Edit form validates non-image uploads, replaces one photo and removes another
        Livewire::actingAs($admin)
            ->test(CustomerForm::class, ['customer' => $customer])
            ->set('ktpPhoto', UploadedFile::fake()->create('bukan-gambar.pdf', 50, 'application/pdf'))
            ->call('save')
            ->assertHasErrors('ktp_photo');

        $oldKtpPath = $customer->ktp_photo_path;
        $oldHousePath = $customer->house_photo_path;

        Livewire::actingAs($admin)
            ->test(CustomerForm::class, ['customer' => $customer])
            ->set('ktpPhoto', UploadedFile::fake()->image('ktp-baru.jpg', 320, 200))
            ->call('clearPhoto', 'house')
            ->call('save')
            ->assertHasNoErrors();

        $customer->refresh();
        $this->assertNotNull($customer->ktp_photo_path);
        $this->assertNotSame($oldKtpPath, $customer->ktp_photo_path);
        Storage::disk('local')->assertMissing($oldKtpPath);
        Storage::disk('local')->assertExists($customer->ktp_photo_path);

        $this->assertNull($customer->house_photo_path);
        Storage::disk('local')->assertMissing($oldHousePath);

        // 4. CustomerShow inline upload & delete
        Livewire::actingAs($admin)
            ->test(CustomerShow::class, ['customer' => $customer])
            ->assertSee('Dokumen &amp; Foto Pelanggan', false)
            ->assertSee('Foto KTP')
            ->assertSee('Foto Rumah')
            ->assertSee('Foto Regis')
            ->set('housePhoto', UploadedFile::fake()->image('rumah-detail.jpg', 300, 200))
            ->call('uploadPhoto', 'house')
            ->assertHasNoErrors();

        $customer->refresh();
        $this->assertNotNull($customer->house_photo_path);
        Storage::disk('local')->assertExists($customer->house_photo_path);

        $regPath = $customer->registration_photo_path;
        Livewire::actingAs($admin)
            ->test(CustomerShow::class, ['customer' => $customer])
            ->call('deletePhoto', 'registration')
            ->assertHasNoErrors();

        $this->assertNull($customer->fresh()->registration_photo_path);
        Storage::disk('local')->assertMissing($regPath);
        $this->actingAs($admin)
            ->get(route('customers.photos.show', [$customer, 'registration']))
            ->assertNotFound();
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

<?php

namespace Tests\Feature;

use App\Enums\ConnectionHistoryAction;
use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Livewire\Areas\Show as AreasShow;
use App\Livewire\Odcs\Show as OdcsShow;
use App\Livewire\Odps\Show as OdpsShow;
use App\Livewire\Olts\Show as OltsShow;
use App\Livewire\Pops\Show as PopsShow;
use App\Models\ActivityLog;
use App\Models\Area;
use App\Models\AreaVillage;
use App\Models\Customer;
use App\Models\CustomerConnectionHistory;
use App\Models\Odc;
use App\Models\Odp;
use App\Models\OdpCapacityHistory;
use App\Models\OdpNote;
use App\Models\OdpPhoto;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\OpticalPowerHistory;
use App\Models\Pon;
use App\Models\Pop;
use App\Models\User;
use App\Services\NetworkDeletionService;
use Database\Seeders\RoleSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class NetworkSelectiveDeletionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $operator;

    private User $teknisi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->admin = $this->createUserWithRole('admin', 'admin@del.test');
        $this->operator = $this->createUserWithRole('operator', 'operator@del.test');
        $this->teknisi = $this->createUserWithRole('teknisi', 'teknisi@del.test');
    }

    public function test_empty_odp_with_only_capacity_histories_preselects_and_deletes_cleanly(): void
    {
        $area = Area::query()->create(['code' => 'T1', 'name' => 'Test Area', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-T1', 'name' => 'OLT T1', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 1, 'label' => 'PON 1', 'is_active' => true]);
        $odp = Odp::query()->create([
            'area_id' => $area->id,
            'pon_id' => $pon->id,
            'code' => 'TEST 1',
            'name' => 'test',
            'status' => OdpStatus::Inactive,
        ]);

        for ($i = 0; $i < 3; $i++) {
            OdpCapacityHistory::query()->create([
                'odp_id' => $odp->id,
                'recorded_by_user_id' => $this->admin->id,
                'total_ports' => 0,
                'occupied_ports' => 0,
                'available_ports' => 0,
                'reserved_ports' => 0,
                'damaged_ports' => 0,
                'utilization_percentage' => 0,
                'capacity_status' => 'available',
            ]);
        }

        // Works for Operator too because there are no ports/notes/photos/customers
        Livewire::actingAs($this->operator)
            ->test(OdpsShow::class, ['odp' => $odp])
            ->call('confirmDelete')
            ->assertSet('deleteOptions', ['capacity_histories'])
            ->assertSee('Riwayat kapasitas ODP')
            ->call('deleteConfirmed')
            ->assertRedirect(route('odps.index'));

        $this->assertDatabaseMissing('odps', ['id' => $odp->id]);
        $this->assertDatabaseCount('odp_capacity_histories', 0);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'odp.deleted',
            'subject_id' => $odp->id,
        ]);
    }

    public function test_odp_selective_delete_preserves_optional_optical_history_detaches_customer_and_deletes_photo_file(): void
    {
        Storage::fake('local');

        $area = Area::query()->create(['code' => 'PMK', 'name' => 'Pamanukan', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-PMK', 'name' => 'OLT PMK', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 2, 'label' => 'PON 2', 'is_active' => true]);
        $odp = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'code' => 'ODP-DEL', 'name' => 'ODP Delete', 'status' => OdpStatus::Active]);
        $port = OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        $customer = Customer::query()->create([
            'area_id' => $area->id,
            'odp_port_id' => $port->id,
            'name' => 'Pelanggan Tetap Aman',
            'address' => 'Jl. Aman 1',
            'status' => CustomerStatus::Active,
        ]);
        CustomerConnectionHistory::query()->create([
            'customer_id' => $customer->id,
            'performed_by_user_id' => $this->admin->id,
            'old_odp_port_id' => null,
            'new_odp_port_id' => $port->id,
            'action' => ConnectionHistoryAction::Installed,
            'old_status' => CustomerStatus::Pending,
            'new_status' => CustomerStatus::Active,
            'started_at' => now(),
            'created_at' => now(),
        ]);
        OdpNote::query()->create(['odp_id' => $odp->id, 'user_id' => $this->admin->id, 'body' => 'Catatan tiang']);
        Storage::disk('local')->put('odp-photos/test.jpg', 'image-bytes');
        OdpPhoto::query()->create([
            'odp_id' => $odp->id,
            'uploaded_by_user_id' => $this->admin->id,
            'storage_disk' => 'local',
            'path' => 'odp-photos/test.jpg',
            'original_name' => 'test.jpg',
        ]);
        $optical = OpticalPowerHistory::query()->create([
            'pon_id' => $pon->id,
            'odp_id' => $odp->id,
            'odp_port_id' => $port->id,
            'customer_id' => $customer->id,
            'customer_rx_dbm' => -21.5,
        ]);

        // Partial selection must fail and keep photo file untouched
        Livewire::actingAs($this->admin)
            ->test(OdpsShow::class, ['odp' => $odp])
            ->call('confirmDelete')
            ->set('deleteOptions', ['ports', 'notes'])
            ->call('deleteConfirmed')
            ->assertSee('Centang opsi data berikut');

        Storage::disk('local')->assertExists('odp-photos/test.jpg');
        $this->assertDatabaseHas('odps', ['id' => $odp->id]);

        // Check all required items, leave optional optical_histories UNCHECKED
        Livewire::actingAs($this->admin)
            ->test(OdpsShow::class, ['odp' => $odp])
            ->call('confirmDelete')
            ->set('deleteOptions', ['ports', 'detach_customers', 'connection_histories', 'notes', 'photos'])
            ->call('deleteConfirmed')
            ->assertRedirect(route('odps.index'));

        $this->assertDatabaseMissing('odps', ['id' => $odp->id]);
        $this->assertDatabaseMissing('odp_ports', ['id' => $port->id]);
        $this->assertDatabaseMissing('odp_notes', ['odp_id' => $odp->id]);
        $this->assertDatabaseMissing('odp_photos', ['odp_id' => $odp->id]);
        Storage::disk('local')->assertMissing('odp-photos/test.jpg');

        // Customer preserved, detached and inactive
        $freshCustomer = $customer->fresh();
        $this->assertNotNull($freshCustomer);
        $this->assertNull($freshCustomer->odp_port_id);
        $this->assertSame(CustomerStatus::Inactive, $freshCustomer->status);

        // Optional optical history preserved with nulled FKs
        $freshOptical = $optical->fresh();
        $this->assertNotNull($freshOptical);
        $this->assertNull($freshOptical->odp_id);
        $this->assertNull($freshOptical->odp_port_id);
    }

    public function test_olt_cascade_delete_clears_hierarchy_and_detaches_customer(): void
    {
        $area = Area::query()->create(['code' => 'RCD', 'name' => 'Rancadaka', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-RCD-X', 'name' => 'OLT Cascade', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 4, 'label' => 'PON 4', 'is_active' => true]);
        $odc = Odc::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'code' => 'ODC-X', 'name' => 'ODC X', 'port_capacity' => 8, 'status' => OdpStatus::Active]);
        $odp = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'odc_id' => $odc->id, 'code' => 'ODP-X', 'name' => 'ODP X', 'status' => OdpStatus::Active]);
        $port = OdpPort::query()->create(['odp_id' => $odp->id, 'port_number' => 1, 'status' => OdpPortStatus::Occupied]);
        $customer = Customer::query()->create([
            'area_id' => $area->id,
            'odp_port_id' => $port->id,
            'name' => 'Pelanggan OLT',
            'address' => 'Jl. OLT',
            'status' => CustomerStatus::Active,
        ]);

        Livewire::actingAs($this->admin)
            ->test(OltsShow::class, ['olt' => $olt])
            ->call('confirmDelete')
            ->call('selectAllDeleteOptions')
            ->call('deleteConfirmed')
            ->assertRedirect(route('olts.index'));

        $this->assertDatabaseMissing('olts', ['id' => $olt->id]);
        $this->assertDatabaseMissing('pons', ['id' => $pon->id]);
        $this->assertDatabaseMissing('odcs', ['id' => $odc->id]);
        $this->assertDatabaseMissing('odps', ['id' => $odp->id]);
        $this->assertDatabaseMissing('odp_ports', ['id' => $port->id]);
        $this->assertDatabaseHas('customers', ['id' => $customer->id, 'odp_port_id' => null, 'status' => CustomerStatus::Inactive->value]);
    }

    public function test_pop_and_odc_support_mutually_exclusive_detach_vs_cascade_delete(): void
    {
        $area = Area::query()->create(['code' => 'PNB', 'name' => 'Pondok Bali', 'is_active' => true]);
        $pop = Pop::query()->create(['area_id' => $area->id, 'code' => 'POP-1', 'name' => 'POP Satu', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'pop_id' => $pop->id, 'code' => 'OLT-1', 'name' => 'OLT Satu', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 1, 'label' => 'PON 1', 'is_active' => true]);
        $odc = Odc::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'code' => 'ODC-1', 'name' => 'ODC Satu', 'port_capacity' => 8, 'status' => OdpStatus::Active]);
        $odp = Odp::query()->create(['area_id' => $area->id, 'pon_id' => $pon->id, 'odc_id' => $odc->id, 'code' => 'ODP-1', 'name' => 'ODP Satu', 'status' => OdpStatus::Active]);

        // Detach OLT from POP keeps OLT alive
        Livewire::actingAs($this->admin)
            ->test(PopsShow::class, ['pop' => $pop])
            ->call('confirmDelete')
            ->set('deleteOptions', ['olts', 'detach_olts']) // mutually exclusive: latest added wins (detach_olts)
            ->assertSet('deleteOptions', ['detach_olts'])
            ->call('deleteConfirmed')
            ->assertRedirect(route('pops.index'));

        $this->assertDatabaseMissing('pops', ['id' => $pop->id]);
        $this->assertDatabaseHas('olts', ['id' => $olt->id, 'pop_id' => null]);

        // Detach ODP from ODC keeps ODP alive
        Livewire::actingAs($this->admin)
            ->test(OdcsShow::class, ['odc' => $odc])
            ->call('confirmDelete')
            ->set('deleteOptions', ['detach_odps'])
            ->call('deleteConfirmed')
            ->assertRedirect(route('odcs.index'));

        $this->assertDatabaseMissing('odcs', ['id' => $odc->id]);
        $this->assertDatabaseHas('odps', ['id' => $odp->id, 'odc_id' => null]);

        // Cascade delete POP -> OLT -> PON -> ODP
        $pop2 = Pop::query()->create(['area_id' => $area->id, 'code' => 'POP-2', 'name' => 'POP Dua', 'is_active' => true]);
        $olt->update(['pop_id' => $pop2->id]);

        Livewire::actingAs($this->admin)
            ->test(PopsShow::class, ['pop' => $pop2])
            ->call('confirmDelete')
            ->set('deleteOptions', ['olts'])
            ->set('deleteOptions', ['olts', 'pons', 'odps'])
            ->call('deleteConfirmed')
            ->assertRedirect(route('pops.index'));

        $this->assertDatabaseMissing('pops', ['id' => $pop2->id]);
        $this->assertDatabaseMissing('olts', ['id' => $olt->id]);
        $this->assertDatabaseMissing('pons', ['id' => $pon->id]);
        $this->assertDatabaseMissing('odps', ['id' => $odp->id]);
    }

    public function test_area_cascade_delete_including_villages_and_customers_requires_explicit_checks(): void
    {
        $area = Area::query()->create(['code' => 'PTR', 'name' => 'Patrol', 'is_active' => true]);
        $village = AreaVillage::query()->create(['area_id' => $area->id, 'name' => 'Patrol Baru', 'district' => 'Patrol', 'is_covered' => true]);
        $customer = Customer::query()->create([
            'area_id' => $area->id,
            'area_village_id' => $village->id,
            'name' => 'Pelanggan Patrol',
            'address' => 'Patrol Baru',
            'status' => CustomerStatus::Pending,
        ]);

        // Soft-deleted customer must also be accounted for
        $trashedCustomer = Customer::query()->create([
            'area_id' => $area->id,
            'name' => 'Pelanggan Trashed',
            'address' => 'Patrol',
            'status' => CustomerStatus::Inactive,
        ]);
        $trashedCustomer->delete();

        Livewire::actingAs($this->admin)
            ->test(AreasShow::class, ['area' => $area])
            ->call('confirmDelete')
            ->set('deleteOptions', ['villages']) // missing customers!
            ->call('deleteConfirmed')
            ->assertSee('Data pelanggan permanen');

        $this->assertDatabaseHas('areas', ['id' => $area->id]);

        Livewire::actingAs($this->admin)
            ->test(AreasShow::class, ['area' => $area])
            ->call('confirmDelete')
            ->call('selectAllDeleteOptions')
            ->call('deleteConfirmed')
            ->assertRedirect(route('areas.index'));

        $this->assertDatabaseMissing('areas', ['id' => $area->id]);
        $this->assertDatabaseMissing('area_villages', ['id' => $village->id]);
        $this->assertDatabaseMissing('customers', ['id' => $customer->id]);
        $this->assertDatabaseMissing('customers', ['id' => $trashedCustomer->id]);

        $log = ActivityLog::query()->where('action', 'area.deleted')->where('subject_id', $area->id)->firstOrFail();
        $this->assertSame(2, $log->properties['deleted_counts']['customers']);
    }

    public function test_non_admin_cannot_cascade_delete_and_teknisi_is_forbidden(): void
    {
        $area = Area::query()->create(['code' => 'KLM', 'name' => 'Kalimukti', 'is_active' => true]);
        $olt = Olt::query()->create(['area_id' => $area->id, 'code' => 'OLT-KLM', 'name' => 'OLT KLM', 'is_active' => true]);
        $pon = Pon::query()->create(['olt_id' => $olt->id, 'pon_number' => 1, 'label' => 'PON 1', 'is_active' => true]);

        // Teknisi cannot even open confirmDelete
        Livewire::actingAs($this->teknisi)
            ->test(OltsShow::class, ['olt' => $olt])
            ->call('confirmDelete')
            ->assertForbidden();

        // Operator cannot cascade delete even if attempting to forge deleteOptions
        Livewire::actingAs($this->operator)
            ->test(OltsShow::class, ['olt' => $olt])
            ->call('confirmDelete')
            ->set('deleteOptions', ['pons'])
            ->call('deleteConfirmed')
            ->assertSee('hanya dapat dilakukan oleh Admin');

        $this->assertDatabaseHas('olts', ['id' => $olt->id]);
        $this->assertDatabaseHas('pons', ['id' => $pon->id]);

        $this->expectException(DomainException::class);
        app(NetworkDeletionService::class)->delete($olt, $this->operator, ['pons']);
    }

    private function createUserWithRole(string $role, string $email): User
    {
        $user = User::query()->create([
            'name' => ucfirst($role).' Del',
            'email' => $email,
            'password' => Hash::make('password123'),
            'is_active' => true,
        ]);
        $user->assignRole($role);

        return $user;
    }
}

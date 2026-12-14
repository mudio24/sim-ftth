<?php

namespace Tests\Feature;

use App\Livewire\Areas\AreaForm;
use App\Livewire\Areas\Index as AreaIndex;
use App\Livewire\Areas\Show as AreaShow;
use App\Livewire\Olts\Index as OltIndex;
use App\Livewire\Olts\OltForm;
use App\Livewire\Olts\Show as OltShow;
use App\Livewire\Pons\Index as PonIndex;
use App\Livewire\Pons\PonForm;
use App\Livewire\Pons\Show as PonShow;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NetworkInfrastructureCrudTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
        $this->withoutVite();
    }

    public function test_admin_can_perform_area_crud_and_toggle_status(): void
    {
        $admin = $this->createUser('admin');

        Livewire::actingAs($admin)
            ->test(AreaForm::class)
            ->set('name', 'Rancadaka')
            ->set('code', 'rcd')
            ->set('description', 'Wilayah layanan Rancadaka')
            ->set('isActive', true)
            ->call('save')
            ->assertHasNoErrors();

        $area = Area::query()->where('code', 'RCD')->firstOrFail();
        $this->assertSame('Rancadaka', $area->name);
        $this->assertTrue($area->is_active);
        $this->assertDatabaseHas('activity_logs', [
            'user_id' => $admin->id,
            'action' => 'area.created',
            'subject_id' => $area->id,
        ]);

        $this->actingAs($admin)
            ->get(route('areas.show', $area))
            ->assertOk()
            ->assertSee('Rancadaka')
            ->assertSee('RCD');

        Livewire::actingAs($admin)
            ->test(AreaForm::class, ['area' => $area])
            ->set('name', 'Rancadaka Baru')
            ->set('code', 'RCD-1')
            ->call('save')
            ->assertRedirect(route('areas.show', $area));

        $this->assertSame('Rancadaka Baru', $area->fresh()->name);
        $this->assertSame('RCD-1', $area->fresh()->code);

        Livewire::actingAs($admin)
            ->test(AreaIndex::class)
            ->call('toggleStatus', $area->id);

        $this->assertFalse($area->fresh()->is_active);

        Livewire::actingAs($admin)
            ->test(AreaIndex::class)
            ->call('confirmDelete', $area->id)
            ->call('deleteConfirmed')
            ->assertHasNoErrors();

        $this->assertDatabaseMissing('areas', ['id' => $area->id]);
    }

    public function test_area_code_must_be_unique(): void
    {
        $admin = $this->createUser('admin');
        $existing = Area::factory()->create(['code' => 'SMJ']);
        $other = Area::factory()->create(['code' => 'KLM']);

        Livewire::actingAs($admin)
            ->test(AreaForm::class)
            ->set('name', 'Sarmaja')
            ->set('code', 'smj')
            ->call('save')
            ->assertHasErrors(['code']);

        Livewire::actingAs($admin)
            ->test(AreaForm::class, ['area' => $other])
            ->set('code', $existing->code)
            ->call('save')
            ->assertHasErrors(['code']);

        // Updating self with own code succeeds
        Livewire::actingAs($admin)
            ->test(AreaForm::class, ['area' => $existing])
            ->set('name', 'Sarmaja Updated')
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_admin_can_perform_olt_crud_with_area_relationship(): void
    {
        $admin = $this->createUser('admin');
        $area = Area::factory()->create(['name' => 'Pusaka', 'code' => 'PSK']);

        Livewire::actingAs($admin)
            ->test(OltForm::class)
            ->set('areaId', (string) $area->id)
            ->set('name', 'OLT Pusaka G1')
            ->set('code', 'olt-psk-01')
            ->set('brand', 'HSGQ')
            ->set('model', 'G08')
            ->set('ipAddress', '10.10.10.2')
            ->set('address', 'Jl. Raya Pusaka No. 1')
            ->set('latitude', '-6.3012345')
            ->set('longitude', '107.7812345')
            ->set('isActive', true)
            ->call('save')
            ->assertHasNoErrors();

        $olt = Olt::query()->where('code', 'OLT-PSK-01')->firstOrFail();
        $this->assertTrue($olt->area->is($area));
        $this->assertTrue($area->olts->contains($olt));

        $this->actingAs($admin)
            ->get(route('areas.show', $area))
            ->assertOk()
            ->assertSee('OLT Pusaka G1');

        $this->actingAs($admin)
            ->get(route('olts.show', $olt))
            ->assertOk()
            ->assertSee('OLT Pusaka G1')
            ->assertSee('Pusaka (PSK)')
            ->assertSee('10.10.10.2');

        Livewire::actingAs($admin)
            ->test(OltForm::class, ['olt' => $olt])
            ->set('name', 'OLT Pusaka G1 Rev')
            ->set('ipAddress', 'invalid-ip')
            ->call('save')
            ->assertHasErrors(['ip_address']);

        Livewire::actingAs($admin)
            ->test(OltForm::class, ['olt' => $olt])
            ->set('name', 'OLT Pusaka G1 Rev')
            ->set('ipAddress', '10.10.10.3')
            ->call('save')
            ->assertHasNoErrors()
            ->assertRedirect(route('olts.show', $olt));

        $this->assertSame('OLT Pusaka G1 Rev', $olt->fresh()->name);

        Livewire::actingAs($admin)
            ->test(OltIndex::class)
            ->call('toggleStatus', $olt->id);

        $this->assertFalse($olt->fresh()->is_active);

        Livewire::actingAs($admin)
            ->test(OltIndex::class)
            ->call('confirmDelete', $olt->id)
            ->call('deleteConfirmed');

        $this->assertDatabaseMissing('olts', ['id' => $olt->id]);
    }

    public function test_olt_code_must_be_unique_and_area_must_be_valid(): void
    {
        $admin = $this->createUser('admin');
        $area = Area::factory()->create();
        $existing = Olt::factory()->for($area)->create(['code' => 'OLT-UNIQ-01']);

        Livewire::actingAs($admin)
            ->test(OltForm::class)
            ->set('areaId', '999999')
            ->set('name', 'OLT Baru')
            ->set('code', 'olt-uniq-01')
            ->call('save')
            ->assertHasErrors(['area_id', 'code']);

        $this->expectException(UniqueConstraintViolationException::class);
        Olt::factory()->for($area)->create(['code' => 'OLT-UNIQ-01']);
    }

    public function test_olt_latitude_and_longitude_validation(): void
    {
        $admin = $this->createUser('admin');
        $area = Area::factory()->create();

        Livewire::actingAs($admin)
            ->test(OltForm::class)
            ->set('areaId', (string) $area->id)
            ->set('name', 'OLT Geo Test')
            ->set('code', 'OLT-GEO-01')
            ->set('latitude', '90.0001')
            ->set('longitude', '180.0001')
            ->call('save')
            ->assertHasErrors(['latitude', 'longitude']);

        Livewire::actingAs($admin)
            ->test(OltForm::class)
            ->set('areaId', (string) $area->id)
            ->set('name', 'OLT Geo Test 2')
            ->set('code', 'OLT-GEO-02')
            ->set('latitude', '-91')
            ->set('longitude', '-181')
            ->call('save')
            ->assertHasErrors(['latitude', 'longitude']);

        Livewire::actingAs($admin)
            ->test(OltForm::class)
            ->set('areaId', (string) $area->id)
            ->set('name', 'OLT Geo Valid')
            ->set('code', 'OLT-GEO-03')
            ->set('latitude', '-90')
            ->set('longitude', '180')
            ->call('save')
            ->assertHasNoErrors();
    }

    public function test_admin_can_perform_pon_crud_and_enforce_uniqueness_per_olt(): void
    {
        $admin = $this->createUser('admin');
        $olt1 = Olt::factory()->create(['name' => 'OLT Satu']);
        $olt2 = Olt::factory()->create(['name' => 'OLT Dua']);

        Livewire::actingAs($admin)
            ->test(PonForm::class)
            ->set('oltId', (string) $olt1->id)
            ->set('ponNumber', '1')
            ->set('label', 'PON 1 Utara')
            ->call('save')
            ->assertHasNoErrors();

        $pon1 = Pon::query()->where('olt_id', $olt1->id)->where('pon_number', 1)->firstOrFail();

        // Same PON number on the SAME OLT must fail
        Livewire::actingAs($admin)
            ->test(PonForm::class)
            ->set('oltId', (string) $olt1->id)
            ->set('ponNumber', '1')
            ->set('label', 'Duplikat PON 1')
            ->call('save')
            ->assertHasErrors(['pon_number']);

        // Same PON number on a DIFFERENT OLT must succeed
        Livewire::actingAs($admin)
            ->test(PonForm::class)
            ->set('oltId', (string) $olt2->id)
            ->set('ponNumber', '1')
            ->set('label', 'PON 1 OLT Dua')
            ->call('save')
            ->assertHasNoErrors();

        $this->actingAs($admin)
            ->get(route('pons.show', $pon1))
            ->assertOk()
            ->assertSee('PON 1')
            ->assertSee('OLT Satu');

        Livewire::actingAs($admin)
            ->test(PonForm::class, ['pon' => $pon1])
            ->set('label', 'PON 1 Utara Updated')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('PON 1 Utara Updated', $pon1->fresh()->label);

        Livewire::actingAs($admin)
            ->test(PonIndex::class)
            ->call('toggleStatus', $pon1->id);

        $this->assertFalse($pon1->fresh()->is_active);

        Livewire::actingAs($admin)
            ->test(PonIndex::class)
            ->call('confirmDelete', $pon1->id)
            ->call('deleteConfirmed');

        $this->assertDatabaseMissing('pons', ['id' => $pon1->id]);
    }

    public function test_records_with_related_children_cannot_be_deleted(): void
    {
        $admin = $this->createUser('admin');
        $areaWithOlt = Area::factory()->create();
        $olt = Olt::factory()->for($areaWithOlt)->create();
        $pon = Pon::factory()->for($olt)->create(['pon_number' => 1]);
        Odp::factory()->for($pon)->create(['area_id' => $areaWithOlt->id]);

        // Area with OLT cannot be deleted
        Livewire::actingAs($admin)
            ->test(AreaIndex::class)
            ->call('confirmDelete', $areaWithOlt->id)
            ->call('deleteConfirmed')
            ->assertSee('tidak dapat dihapus');
        $this->assertDatabaseHas('areas', ['id' => $areaWithOlt->id]);

        // Area with Customer only cannot be deleted
        $areaWithCustomer = Area::factory()->create();
        Customer::factory()->for($areaWithCustomer)->create();
        Livewire::actingAs($admin)
            ->test(AreaShow::class, ['area' => $areaWithCustomer])
            ->call('confirmDelete')
            ->call('deleteConfirmed')
            ->assertSee('tidak dapat dihapus');
        $this->assertDatabaseHas('areas', ['id' => $areaWithCustomer->id]);

        // OLT with PON cannot be deleted
        Livewire::actingAs($admin)
            ->test(OltShow::class, ['olt' => $olt])
            ->call('confirmDelete')
            ->call('deleteConfirmed')
            ->assertSee('tidak dapat dihapus');
        $this->assertDatabaseHas('olts', ['id' => $olt->id]);

        // PON with ODP cannot be deleted
        Livewire::actingAs($admin)
            ->test(PonShow::class, ['pon' => $pon])
            ->call('confirmDelete')
            ->call('deleteConfirmed')
            ->assertSee('tidak dapat dihapus');
        $this->assertDatabaseHas('pons', ['id' => $pon->id]);
    }

    public function test_role_based_access_control_is_enforced_in_backend(): void
    {
        $operator = $this->createUser('operator');
        $technician = $this->createUser('teknisi');

        $area = Area::factory()->create();
        $olt = Olt::factory()->for($area)->create();
        $pon = Pon::factory()->for($olt)->create(['pon_number' => 1]);

        // Operator can view and manage
        $this->actingAs($operator)->get(route('areas.index'))->assertOk();
        $this->actingAs($operator)->get(route('areas.create'))->assertOk();
        $this->actingAs($operator)->get(route('olts.create'))->assertOk();
        $this->actingAs($operator)->get(route('pons.create'))->assertOk();

        Livewire::actingAs($operator)
            ->test(AreaForm::class)
            ->set('name', 'Operator Area')
            ->set('code', 'OPA')
            ->call('save')
            ->assertHasNoErrors();

        // Technician can only view
        $this->actingAs($technician)->get(route('areas.index'))->assertOk()->assertDontSee('Tambah wilayah');
        $this->actingAs($technician)->get(route('areas.show', $area))->assertOk();
        $this->actingAs($technician)->get(route('olts.index'))->assertOk()->assertDontSee('Tambah OLT');
        $this->actingAs($technician)->get(route('olts.show', $olt))->assertOk();
        $this->actingAs($technician)->get(route('pons.index'))->assertOk()->assertDontSee('Tambah PON');
        $this->actingAs($technician)->get(route('pons.show', $pon))->assertOk();

        // Technician blocked from create & edit routes
        $this->actingAs($technician)->get(route('areas.create'))->assertForbidden();
        $this->actingAs($technician)->get(route('areas.edit', $area))->assertForbidden();
        $this->actingAs($technician)->get(route('olts.create'))->assertForbidden();
        $this->actingAs($technician)->get(route('olts.edit', $olt))->assertForbidden();
        $this->actingAs($technician)->get(route('pons.create'))->assertForbidden();
        $this->actingAs($technician)->get(route('pons.edit', $pon))->assertForbidden();

        // Technician blocked from Livewire mutating actions
        Livewire::actingAs($technician)->test(AreaIndex::class)->call('toggleStatus', $area->id)->assertForbidden();
        Livewire::actingAs($technician)->test(OltIndex::class)->call('confirmDelete', $olt->id)->assertForbidden();
        Livewire::actingAs($technician)->test(PonIndex::class)->call('toggleStatus', $pon->id)->assertForbidden();

        // Role without view-network blocked from viewing
        Role::findOrCreate('guest-internal', 'web');
        $noAccess = $this->createUser('guest-internal');
        $this->actingAs($noAccess)->get(route('areas.index'))->assertForbidden();
        $this->actingAs($noAccess)->get(route('olts.index'))->assertForbidden();
        $this->actingAs($noAccess)->get(route('pons.index'))->assertForbidden();
    }

    public function test_search_filter_and_pagination_work_across_areas_olts_and_pons(): void
    {
        $admin = $this->createUser('admin');

        $areaAlpha = Area::factory()->create(['name' => 'Alpha Zone', 'code' => 'ALP', 'is_active' => true]);
        $areaBeta = Area::factory()->create(['name' => 'Beta Zone', 'code' => 'BET', 'is_active' => false]);

        for ($i = 1; $i <= 16; $i++) {
            Area::factory()->create([
                'name' => sprintf('Extra Area %02d', $i),
                'code' => sprintf('EXT-%02d', $i),
            ]);
        }

        Livewire::actingAs($admin)
            ->test(AreaIndex::class)
            ->assertViewHas('areas', fn ($paginator): bool => $paginator->total() === 18 && $paginator->count() === 15)
            ->set('search', 'ALP')
            ->assertSee('Alpha Zone')
            ->assertDontSee('Beta Zone')
            ->set('search', '')
            ->set('status', 'inactive')
            ->assertSee('Beta Zone')
            ->assertDontSee('Alpha Zone');

        $oltAlpha = Olt::factory()->for($areaAlpha)->create([
            'name' => 'OLT Alpha Utama',
            'code' => 'OLT-ALP-01',
            'address' => 'Jalan Merdeka No 99',
        ]);
        Olt::factory()->for($areaBeta)->create([
            'name' => 'OLT Beta Cadangan',
            'code' => 'OLT-BET-01',
            'address' => 'Jalan Sudirman No 1',
        ]);

        Livewire::actingAs($admin)
            ->test(OltIndex::class)
            ->set('search', 'Merdeka')
            ->assertSee('OLT Alpha Utama')
            ->assertDontSee('OLT Beta Cadangan')
            ->set('search', '')
            ->set('areaId', (string) $areaBeta->id)
            ->assertSee('OLT Beta Cadangan')
            ->assertDontSee('OLT Alpha Utama');

        Pon::factory()->for($oltAlpha)->create(['pon_number' => 7, 'label' => 'PON Tujuh Alpha']);
        Pon::factory()->for($oltAlpha)->create(['pon_number' => 8, 'label' => 'PON Delapan Alpha']);

        Livewire::actingAs($admin)
            ->test(PonIndex::class)
            ->set('search', '7')
            ->assertSee('PON Tujuh Alpha')
            ->assertDontSee('PON Delapan Alpha')
            ->set('search', '')
            ->set('oltId', (string) $oltAlpha->id)
            ->assertSee('PON Tujuh Alpha')
            ->assertSee('PON Delapan Alpha');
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

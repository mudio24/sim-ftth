<?php

namespace Tests\Feature;

use App\Enums\CustomerStatus;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FtthDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_olt_has_many_pons(): void
    {
        $olt = Olt::factory()->create();
        $pon = Pon::factory()->for($olt)->create(['pon_number' => 1]);

        $this->assertTrue($olt->pons->contains($pon));
    }

    public function test_pon_number_must_be_unique_within_its_olt(): void
    {
        $olt = Olt::factory()->create();
        Pon::factory()->for($olt)->create(['pon_number' => 1]);

        $this->expectException(UniqueConstraintViolationException::class);

        Pon::factory()->for($olt)->create(['pon_number' => 1]);
    }

    public function test_pon_has_many_odps(): void
    {
        $pon = Pon::factory()->create();
        $odp = Odp::factory()->for($pon)->create();

        $this->assertTrue($pon->odps->contains($odp));
        $this->assertSame($pon->olt->area_id, $odp->area_id);
    }

    public function test_odp_has_many_ports(): void
    {
        $odp = Odp::factory()->create();
        $port = OdpPort::factory()->for($odp)->create(['port_number' => 1]);

        $this->assertTrue($odp->ports->contains($port));
    }

    public function test_odp_can_list_customers_assigned_to_its_ports(): void
    {
        $port = OdpPort::factory()->create();
        $customer = Customer::factory()->for($port, 'odpPort')->create();

        $this->assertTrue($port->odp->customers->contains($customer));
    }

    public function test_customer_can_be_assigned_to_a_single_port_or_none(): void
    {
        $port = OdpPort::factory()->create();
        $customer = Customer::factory()->for($port, 'odpPort')->create();
        $uninstalledCustomer = Customer::factory()->create();

        $this->assertTrue($customer->odpPort->is($port));
        $this->assertNull($uninstalledCustomer->odpPort);
        $this->assertTrue($port->customer->is($customer));
    }

    public function test_customer_code_must_be_unique(): void
    {
        Customer::factory()->create(['customer_code' => 'CUS-UNIQUE-001']);

        $this->expectException(UniqueConstraintViolationException::class);

        Customer::factory()->create(['customer_code' => 'CUS-UNIQUE-001']);
    }

    public function test_port_number_must_be_unique_within_its_odp(): void
    {
        $odp = Odp::factory()->create();
        OdpPort::factory()->for($odp)->create(['port_number' => 1]);

        $this->expectException(UniqueConstraintViolationException::class);

        OdpPort::factory()->for($odp)->create(['port_number' => 1]);
    }

    public function test_a_port_cannot_be_assigned_to_two_active_customers(): void
    {
        $port = OdpPort::factory()->create();
        Customer::factory()
            ->for($port, 'odpPort')
            ->create(['status' => CustomerStatus::Active]);

        $this->expectException(UniqueConstraintViolationException::class);

        Customer::factory()
            ->for($port, 'odpPort')
            ->create(['status' => CustomerStatus::Active]);
    }

    public function test_customer_soft_delete_preserves_its_database_record(): void
    {
        $customer = Customer::factory()->create();

        $customer->delete();

        $this->assertSoftDeleted($customer);
        $this->assertDatabaseHas('customers', ['id' => $customer->id]);
    }

    public function test_area_has_many_olts_odps_and_customers(): void
    {
        $area = Area::factory()->create();
        $olt = Olt::factory()->for($area)->create();
        $pon = Pon::factory()->for($olt)->create();
        $odp = Odp::factory()->for($pon)->create();
        $customer = Customer::factory()->for($area)->create();

        $this->assertTrue($area->olts->contains($olt));
        $this->assertTrue($area->odps->contains($odp));
        $this->assertTrue($area->customers->contains($customer));
    }

    public function test_database_seeder_only_creates_repeatable_base_roles(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('customers', 0);
        $this->assertDatabaseCount('odps', 0);

        $user = User::factory()->create();
        $user->assignRole('teknisi');

        $this->assertTrue($user->hasRole('teknisi'));
    }
}

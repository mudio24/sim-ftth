<?php

namespace Database\Factories;

use App\Enums\CustomerStatus;
use App\Models\Area;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'area_id' => Area::factory(),
            'odp_port_id' => null,
            'customer_code' => 'CUS-'.fake()->unique()->bothify('????-####'),
            'name' => fake()->name(),
            'phone' => fake()->optional()->numerify('08##########'),
            'address' => fake()->optional()->address(),
            'service_package' => fake()->optional()->words(2, true),
            'status' => CustomerStatus::Pending,
            'installed_at' => null,
            'onu_serial_number' => null,
            'mac_address' => null,
            'notes' => null,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Enums\OdpPortStatus;
use App\Models\Odp;
use App\Models\OdpPort;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OdpPort>
 */
class OdpPortFactory extends Factory
{
    protected $model = OdpPort::class;

    public function definition(): array
    {
        return [
            'odp_id' => Odp::factory(),
            'port_number' => fake()->numberBetween(1, 64),
            'status' => OdpPortStatus::Available,
            'notes' => fake()->optional()->sentence(),
        ];
    }
}

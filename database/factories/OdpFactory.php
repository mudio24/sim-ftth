<?php

namespace Database\Factories;

use App\Enums\OdpStatus;
use App\Models\Odp;
use App\Models\Pon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Odp>
 */
class OdpFactory extends Factory
{
    protected $model = Odp::class;

    public function definition(): array
    {
        return [
            'area_id' => null,
            'pon_id' => Pon::factory(),
            'name' => 'ODP '.fake()->unique()->bothify('??-####'),
            'code' => 'ODP-'.fake()->unique()->bothify('????-####'),
            'address' => fake()->optional()->address(),
            'location_hint' => fake()->optional()->sentence(),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'status' => OdpStatus::Active,
            'description' => fake()->optional()->sentence(),
        ];
    }

    public function configure(): static
    {
        return $this->afterMaking(function (Odp $odp): void {
            $odp->area_id = $odp->pon->olt->area_id;
        });
    }
}

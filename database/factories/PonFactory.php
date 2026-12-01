<?php

namespace Database\Factories;

use App\Models\Olt;
use App\Models\Pon;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pon>
 */
class PonFactory extends Factory
{
    protected $model = Pon::class;

    public function definition(): array
    {
        return [
            'olt_id' => Olt::factory(),
            'pon_number' => fake()->numberBetween(1, 16),
            'label' => fake()->optional()->bothify('PON-##'),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Area;
use App\Models\Olt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Olt>
 */
class OltFactory extends Factory
{
    protected $model = Olt::class;

    public function definition(): array
    {
        return [
            'area_id' => Area::factory(),
            'name' => 'OLT '.fake()->unique()->word(),
            'code' => 'OLT-'.fake()->unique()->bothify('????-####'),
            'brand' => fake()->optional()->company(),
            'model' => fake()->optional()->word(),
            'ip_address' => fake()->optional()->ipv4(),
            'address' => fake()->optional()->address(),
            'latitude' => fake()->latitude(),
            'longitude' => fake()->longitude(),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\Area;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Area>
 */
class AreaFactory extends Factory
{
    protected $model = Area::class;

    public function definition(): array
    {
        return [
            'name' => fake()->city(),
            'code' => 'AREA-'.fake()->unique()->bothify('####'),
            'description' => fake()->optional()->sentence(),
            'is_active' => true,
        ];
    }
}

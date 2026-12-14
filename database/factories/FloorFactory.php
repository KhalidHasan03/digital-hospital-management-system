<?php

namespace Database\Factories;

use App\Models\Floor;
use Illuminate\Database\Eloquent\Factories\Factory;

class FloorFactory extends Factory
{
    protected $model = Floor::class;

    public function definition(): array
    {
        return ['name' => 'Floor '.fake()->unique()->numerify('##'), 'code' => strtoupper(fake()->unique()->bothify('FL##')), 'is_active' => true];
    }
}

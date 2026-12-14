<?php

namespace Database\Factories;

use App\Models\Shift;
use Illuminate\Database\Eloquent\Factories\Factory;

class ShiftFactory extends Factory
{
    protected $model = Shift::class;

    public function definition(): array
    {
        return [
            'name' => fake()->randomElement(['Morning', 'Evening', 'Night']).' '.fake()->unique()->numerify('##'),
            'start_time' => '08:00:00',
            'end_time' => '14:00:00',
            'is_active' => true,
        ];
    }
}

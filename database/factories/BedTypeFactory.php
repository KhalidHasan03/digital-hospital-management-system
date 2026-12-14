<?php

namespace Database\Factories;

use App\Models\BedType;
use Illuminate\Database\Eloquent\Factories\Factory;

class BedTypeFactory extends Factory
{
    protected $model = BedType::class;

    public function definition(): array
    {
        return ['name' => fake()->unique()->randomElement(['General', 'AC', 'Non-AC', 'ICU', 'NICU', 'VIP', 'Cabin', 'Deluxe']), 'is_active' => true];
    }
}

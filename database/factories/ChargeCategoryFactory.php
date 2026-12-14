<?php

namespace Database\Factories;

use App\Models\ChargeCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChargeCategoryFactory extends Factory
{
    protected $model = ChargeCategory::class;

    public function definition(): array
    {
        return ['name' => fake()->unique()->words(2, true), 'type' => 'general', 'is_active' => true];
    }
}

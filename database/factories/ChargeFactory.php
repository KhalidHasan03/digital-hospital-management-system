<?php

namespace Database\Factories;

use App\Models\Charge;
use App\Models\ChargeCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

class ChargeFactory extends Factory
{
    protected $model = Charge::class;

    public function definition(): array
    {
        return ['charge_category_id' => ChargeCategory::factory(), 'name' => fake()->unique()->words(3, true), 'standard_charge' => 1000, 'tax_percent' => 0, 'tpa_charge' => 900, 'is_active' => true];
    }
}

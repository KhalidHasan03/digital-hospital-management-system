<?php

namespace Database\Factories;

use App\Models\Bed;
use App\Models\BedGroup;
use App\Models\BedType;
use Illuminate\Database\Eloquent\Factories\Factory;

class BedFactory extends Factory
{
    protected $model = Bed::class;

    public function definition(): array
    {
        return ['name' => 'Bed '.fake()->unique()->numerify('###'), 'bed_group_id' => BedGroup::factory(), 'bed_type_id' => BedType::factory(), 'daily_charge' => 500, 'status' => 'active', 'is_active' => true];
    }
}

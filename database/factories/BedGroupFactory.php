<?php

namespace Database\Factories;

use App\Models\BedGroup;
use App\Models\BedType;
use App\Models\Floor;
use Illuminate\Database\Eloquent\Factories\Factory;

class BedGroupFactory extends Factory
{
    protected $model = BedGroup::class;

    public function definition(): array
    {
        return ['name' => 'Ward '.fake()->unique()->numerify('##'), 'floor_id' => Floor::factory(), 'bed_type_id' => BedType::factory(), 'is_active' => true];
    }
}

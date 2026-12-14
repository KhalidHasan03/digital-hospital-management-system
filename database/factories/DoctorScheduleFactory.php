<?php

namespace Database\Factories;

use App\Models\DoctorSchedule;
use App\Models\Shift;
use App\Models\Staff;
use Illuminate\Database\Eloquent\Factories\Factory;

class DoctorScheduleFactory extends Factory
{
    protected $model = DoctorSchedule::class;

    public function definition(): array
    {
        return ['doctor_id' => Staff::factory()->doctor(), 'weekday' => fake()->numberBetween(0, 6), 'shift_id' => Shift::factory(), 'slot_minutes' => 15, 'max_patients' => 20, 'is_active' => true];
    }
}

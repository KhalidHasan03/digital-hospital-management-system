<?php

namespace Database\Factories;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class StaffFactory extends Factory
{
    protected $model = Staff::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'employee_no' => strtoupper(fake()->unique()->bothify('EMP######')),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->phoneNumber(),
            'gender' => fake()->randomElement(['male', 'female']),
            'dob' => fake()->date(),
            'is_doctor' => false,
            'consultation_fee' => 0,
            'is_active' => true,
            'joined_on' => now()->toDateString(),
        ];
    }

    public function doctor(): static
    {
        return $this->state(fn () => ['is_doctor' => true, 'consultation_fee' => 500]);
    }
}

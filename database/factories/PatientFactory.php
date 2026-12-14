<?php

namespace Database\Factories;

use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class PatientFactory extends Factory
{
    protected $model = Patient::class;

    public function definition(): array
    {
        return [
            'patient_no' => strtoupper(fake()->unique()->bothify('PAT######')),
            'name' => fake()->name(),
            'guardian_name' => fake()->name(),
            'gender' => fake()->randomElement(['male', 'female', 'other']),
            'dob' => fake()->date('2015-01-01'),
            'blood_group' => fake()->randomElement(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-']),
            'marital_status' => fake()->randomElement(['single', 'married']),
            'phone' => fake()->numerify('01#########'),
            'email' => fake()->safeEmail(),
            'address' => fake()->address(),
            'national_id' => fake()->unique()->numerify('##########'),
            'is_dead' => false,
            'is_active' => true,
        ];
    }
}

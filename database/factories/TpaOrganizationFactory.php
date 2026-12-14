<?php

namespace Database\Factories;

use App\Models\TpaOrganization;
use Illuminate\Database\Eloquent\Factories\Factory;

class TpaOrganizationFactory extends Factory
{
    protected $model = TpaOrganization::class;

    public function definition(): array
    {
        return [
            'name' => fake()->company().' TPA',
            'code' => strtoupper(fake()->unique()->bothify('TPA###')),
            'contact_person' => fake()->name(),
            'phone' => fake()->phoneNumber(),
            'email' => fake()->safeEmail(),
            'address' => fake()->address(),
            'is_active' => true,
        ];
    }
}

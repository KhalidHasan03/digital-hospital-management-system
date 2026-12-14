<?php

namespace Database\Factories;

use App\Models\CaseReference;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Factories\Factory;

class CaseReferenceFactory extends Factory
{
    protected $model = CaseReference::class;

    public function definition(): array
    {
        return ['case_no' => strtoupper(fake()->unique()->bothify('CASE######')), 'patient_id' => Patient::factory(), 'type' => 'opd', 'opened_at' => now()];
    }
}

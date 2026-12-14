<?php

use App\Models\Patient;
use App\Models\User;
use App\Support\SequenceGenerator;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
});

test('roles without permission get 403 on patient staff and master actions', function () {
    $user = User::factory()->create(); // no roles
    $patient = Patient::factory()->create();

    $this->actingAs($user, 'staff')->get('/patients')->assertForbidden();
    $this->actingAs($user, 'staff')->get('/patients/'.$patient->id)->assertForbidden();
    $this->actingAs($user, 'staff')->get('/staff')->assertForbidden();
    $this->actingAs($user, 'staff')->get('/masters')->assertForbidden();
    $this->actingAs($user, 'staff')->post('/masters/shifts', ['name' => 'X'])->assertForbidden();
});

test('patient sequence stays unique under concurrent-style generation', function () {
    $gen = app(SequenceGenerator::class);
    $numbers = [];
    for ($i = 0; $i < 30; $i++) {
        $numbers[] = $gen->next('PAT');
    }
    expect($numbers)->toHaveCount(30)
        ->and(count(array_unique($numbers)))->toBe(30);
});

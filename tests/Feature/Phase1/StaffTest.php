<?php

use App\Models\Department;
use App\Models\User;
use App\Modules\Staff\Services\StaffService;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');
    $this->actingAs($admin, 'staff');
});

test('staff service creates linked user staff profile and assigns role', function () {
    $service = app(StaffService::class);
    $dept = Department::create(['name' => 'OPD', 'code' => 'OPD', 'is_active' => true]);

    $staff = $service->create([
        'name' => 'Dr. Jane',
        'email' => 'jane@hms.test',
        'password' => 'password123',
        'department_id' => $dept->id,
        'is_doctor' => true,
        'consultation_fee' => 800,
        'roles' => ['Doctor'],
    ]);

    expect($staff->user_id)->not->toBeNull()
        ->and($staff->employee_no)->toStartWith('EMP')
        ->and($staff->user->hasRole('Doctor'))->toBeTrue();

    $this->assertDatabaseHas('staff', ['email' => 'jane@hms.test', 'is_doctor' => 1]);
    $this->assertDatabaseHas('users', ['email' => 'jane@hms.test']);
});

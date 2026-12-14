<?php

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Route;

test('roles and permissions are seeded for staff guard', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    $user = User::factory()->create();
    $user->assignRole('Receptionist');

    expect($user->can('patients.view'))->toBeTrue();
    expect($user->can('settings.delete'))->toBeFalse();
});

test('permission middleware blocks unauthorized staff user', function () {
    $this->seed(RolesAndPermissionsSeeder::class);

    Route::middleware(['auth:staff', 'permission:settings.view'])->get('/_rbac_test', fn () => 'ok');

    $user = User::factory()->create();
    $user->assignRole('Receptionist');

    $this->actingAs($user, 'staff')->get('/_rbac_test')->assertForbidden();

    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');

    $this->actingAs($admin, 'staff')->get('/_rbac_test')->assertOk();
});

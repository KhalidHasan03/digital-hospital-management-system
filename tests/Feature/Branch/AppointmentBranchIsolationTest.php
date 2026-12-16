<?php

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\User;
use App\Support\BranchContext;
use Database\Seeders\RolesAndPermissionsSeeder;

function makeBranch8(array $overrides = []): Branch
{
    static $n = 0;
    $n++;

    return Branch::query()->create(array_merge([
        'name' => "Branch $n", 'code' => "B$n", 'is_active' => true,
    ], $overrides));
}

test('appointment index and show are scoped to active branch', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $b1 = makeBranch8(['code' => 'B1A', 'name' => 'B1A']);
    $b2 = makeBranch8(['code' => 'B2A', 'name' => 'B2A']);

    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');
    $admin->branches()->attach($b1->id, ['is_active' => true, 'is_default' => true]);

    $doctorUser1 = User::factory()->create();
    $doctorUser2 = User::factory()->create();
    $doctor1 = Staff::create(['user_id' => $doctorUser1->id, 'employee_no' => 'E1', 'name' => 'Dr One', 'is_doctor' => true, 'is_active' => true, 'branch_id' => $b1->id, 'email' => $doctorUser1->email]);
    $doctor2 = Staff::create(['user_id' => $doctorUser2->id, 'employee_no' => 'E2', 'name' => 'Dr Two', 'is_doctor' => true, 'is_active' => true, 'branch_id' => $b2->id, 'email' => $doctorUser2->email]);

    $p1 = Patient::factory()->create(['branch_id' => $b1->id, 'name' => 'P1']);
    $p2 = Patient::factory()->create(['branch_id' => $b2->id, 'name' => 'P2']);

    $a1 = Appointment::withoutGlobalScopes()->create([
        'branch_id' => $b1->id, 'appointment_no' => 'APT-A1', 'patient_id' => $p1->id, 'doctor_id' => $doctor1->id,
        'appointment_date' => now()->toDateString(), 'queue_token' => 1, 'status' => Appointment::STATUS_SCHEDULED, 'created_by' => $admin->id,
    ]);
    $a2 = Appointment::withoutGlobalScopes()->create([
        'branch_id' => $b2->id, 'appointment_no' => 'APT-A2', 'patient_id' => $p2->id, 'doctor_id' => $doctor2->id,
        'appointment_date' => now()->toDateString(), 'queue_token' => 1, 'status' => Appointment::STATUS_SCHEDULED, 'created_by' => $admin->id,
    ]);

    $this->actingAs($admin, 'staff')->withSession([BranchContext::SESSION_KEY => $b1->id]);
    $this->get(route('appointments.index'))->assertOk()->assertSee('APT-A1')->assertDontSee('APT-A2');
    $this->get(route('appointments.show', $a1))->assertOk();
    $this->get(route('appointments.show', $a2))->assertNotFound();
});

test('appointment store ignores forged branch_id and uses active branch', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $b1 = makeBranch8(['code' => 'C1', 'name' => 'C1']);
    $b2 = makeBranch8(['code' => 'C2', 'name' => 'C2']);
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');
    $admin->branches()->attach($b1->id, ['is_active' => true, 'is_default' => true]);

    $doctorUser = User::factory()->create();
    $doctor = Staff::create(['user_id' => $doctorUser->id, 'employee_no' => 'E3', 'name' => 'Dr C', 'is_doctor' => true, 'is_active' => true, 'branch_id' => $b1->id, 'email' => $doctorUser->email]);
    $patient = Patient::factory()->create(['branch_id' => $b1->id]);

    $this->actingAs($admin, 'staff')->withSession([BranchContext::SESSION_KEY => $b1->id]);
    $response = $this->post(route('appointments.store'), [
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'appointment_date' => now()->toDateString(),
        'branch_id' => $b2->id,
    ]);

    $response->assertRedirect();
    $appt = Appointment::withoutGlobalScopes()->first();
    expect($appt)->not->toBeNull();
    expect((int) $appt->branch_id)->toBe($b1->id);
});

test('appointment store rejects cross-branch patient', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $b1 = makeBranch8(['code' => 'D1', 'name' => 'D1']);
    $b2 = makeBranch8(['code' => 'D2', 'name' => 'D2']);
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');
    $admin->branches()->attach($b1->id, ['is_active' => true, 'is_default' => true]);

    $doctorUser = User::factory()->create();
    $doctor = Staff::create(['user_id' => $doctorUser->id, 'employee_no' => 'E4', 'name' => 'Dr D', 'is_doctor' => true, 'is_active' => true, 'branch_id' => $b1->id, 'email' => $doctorUser->email]);
    $patientOther = Patient::factory()->create(['branch_id' => $b2->id]);

    $this->actingAs($admin, 'staff')->withSession([BranchContext::SESSION_KEY => $b1->id]);
    $response = $this->from(route('appointments.create'))->post(route('appointments.store'), [
        'patient_id' => $patientOther->id,
        'doctor_id' => $doctor->id,
        'appointment_date' => now()->toDateString(),
    ]);

    $response->assertSessionHasErrors('patient_id');
    expect(Appointment::withoutGlobalScopes()->count())->toBe(0);
});

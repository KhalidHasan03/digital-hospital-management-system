<?php

use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\User;
use App\Modules\Appointment\Services\AppointmentService;
use App\Modules\Opd\Services\OpdService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');
    $this->actingAs($admin, 'staff');
});

function makeDoctor(): Staff
{
    $u = User::factory()->create();

    return Staff::create(['user_id' => $u->id, 'employee_no' => 'EMP'.rand(1000, 9999), 'name' => 'Dr Test', 'email' => $u->email, 'is_doctor' => true, 'is_active' => true, 'consultation_fee' => 500]);
}

test('appointment blocks deceased or inactive patient', function () {
    $doctor = makeDoctor();
    $dead = Patient::factory()->create(['is_dead' => true, 'is_active' => false]);
    $inactive = Patient::factory()->create(['is_active' => false]);

    $svc = app(AppointmentService::class);
    expect(fn () => $svc->create(['patient_id' => $dead->id, 'doctor_id' => $doctor->id, 'appointment_date' => now()->toDateString()]))
        ->toThrow(ValidationException::class);
    expect(fn () => $svc->create(['patient_id' => $inactive->id, 'doctor_id' => $doctor->id, 'appointment_date' => now()->toDateString()]))
        ->toThrow(ValidationException::class);
});

test('appointment creates token and respects schedule max patients', function () {
    $doctor = makeDoctor();
    $shift = Shift::create(['name' => 'Morning', 'start_time' => '09:00:00', 'end_time' => '12:00:00', 'is_active' => true]);
    DoctorSchedule::create(['doctor_id' => $doctor->id, 'weekday' => now()->dayOfWeek, 'shift_id' => $shift->id, 'slot_minutes' => 15, 'max_patients' => 1, 'is_active' => true]);

    $p1 = Patient::factory()->create();
    $p2 = Patient::factory()->create();
    $svc = app(AppointmentService::class);

    $a1 = $svc->create(['patient_id' => $p1->id, 'doctor_id' => $doctor->id, 'appointment_date' => now()->toDateString(), 'start_time' => '09:00']);
    expect($a1->appointment_no)->toStartWith('APT')->and($a1->queue_token)->toBe(1);

    expect(fn () => $svc->create(['patient_id' => $p2->id, 'doctor_id' => $doctor->id, 'appointment_date' => now()->toDateString(), 'start_time' => '09:15']))
        ->toThrow(ValidationException::class);
});

test('opd visit creates visit and checks in appointment and blocks deceased', function () {
    $doctor = makeDoctor();
    $patient = Patient::factory()->create();
    $appt = app(AppointmentService::class)->create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'appointment_date' => now()->toDateString()]);

    $visit = app(OpdService::class)->create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'appointment_id' => $appt->id, 'consultation_fee' => 500]);
    expect($visit->opd_no)->toStartWith('OPD')->and($visit->appointment_id)->toBe($appt->id);
    expect($appt->fresh()->status)->toBe('checked_in');

    $dead = Patient::factory()->create(['is_dead' => true, 'is_active' => false]);
    expect(fn () => app(OpdService::class)->create(['patient_id' => $dead->id, 'doctor_id' => $doctor->id]))
        ->toThrow(ValidationException::class);
});

test('phase 3 routes require permission', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'staff');
    $this->get('/appointments')->assertForbidden();
    $this->get('/opd/visits')->assertForbidden();
    $this->get('/front-office/visitors')->assertForbidden();
});

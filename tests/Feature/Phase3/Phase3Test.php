<?php

use App\Models\Appointment;
use App\Models\CaseReference;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\User;
use App\Modules\Appointment\Services\AppointmentService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Case\Services\CaseService;
use App\Modules\Opd\Services\OpdClinicalService;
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

test('case service reuses open case per patient episode and supports explicit shared case', function () {
    $p = Patient::factory()->create();
    $svc = app(CaseService::class);

    $c1 = $svc->openOrReuse($p->id, 'opd');
    $c2 = $svc->openOrReuse($p->id, 'opd');
    expect($c1->case_no)->toStartWith('CASE')->and($c2->id)->toBe($c1->id);

    $c3 = $svc->openOrReuse($p->id, 'opd', $c1->id);
    expect($c3->id)->toBe($c1->id);

    $other = Patient::factory()->create();
    expect(fn () => $svc->openOrReuse($other->id, 'opd', $c1->id))->toThrow(InvalidArgumentException::class);
    expect(CaseReference::where('patient_id', $p->id)->count())->toBe(1);
});

test('opd registration stores case and can share case across visits when explicitly chosen', function () {
    $doctor = makeDoctor();
    $patient = Patient::factory()->create();
    $opd = app(OpdService::class);

    $v1 = $opd->create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'consultation_fee' => 100]);
    $v2 = $opd->create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'consultation_fee' => 100]);
    expect($v1->case_reference_id)->not->toBeNull()->and($v2->case_reference_id)->toBe($v1->case_reference_id);

    $v3 = $opd->create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'case_reference_id' => $v1->case_reference_id, 'consultation_fee' => 100]);
    expect($v3->case_reference_id)->toBe($v1->case_reference_id);
});

test('appointment fee creates invoice and payment can be recorded', function () {
    $doctor = makeDoctor();
    $patient = Patient::factory()->create();
    $svc = app(AppointmentService::class);

    $appt = $svc->create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'appointment_date' => now()->toDateString(), 'fee' => 500]);
    $appt->load('invoice');
    expect($appt->invoice_id)->not->toBeNull();
    expect($appt->invoice->net_amount)->toBe('500.00')->and($appt->invoice->due_amount)->toBe('500.00');

    app(PaymentService::class)->record($appt->invoice, ['type' => 'payment', 'amount' => '200.00', 'method' => 'cash', 'paid_at' => now()]);
    $appt->refresh()->load('invoice');
    expect($appt->invoice->paid_amount)->toBe('200.00')->and($appt->invoice->due_amount)->toBe('300.00')->and($appt->invoice->status)->toBe('partially_paid');
});

test('appointment status transition map rejects invalid transitions', function () {
    $doctor = makeDoctor();
    $patient = Patient::factory()->create();
    $svc = app(AppointmentService::class);
    $appt = $svc->create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'appointment_date' => now()->toDateString()]);

    expect(fn () => $svc->updateStatus($appt, Appointment::STATUS_COMPLETED))->toThrow(ValidationException::class); // scheduled -> completed invalid
    $svc->updateStatus($appt, Appointment::STATUS_CHECKED_IN);
    $svc->updateStatus($appt->fresh(), Appointment::STATUS_COMPLETED);
    expect(fn () => $svc->updateStatus($appt->fresh(), Appointment::STATUS_CANCELLED))->toThrow(ValidationException::class); // terminal
});

test('max patients cannot be exceeded for a doctor day', function () {
    $doctor = makeDoctor();
    $shift = Shift::create(['name' => 'Morning2', 'start_time' => '09:00:00', 'end_time' => '12:00:00', 'is_active' => true]);
    DoctorSchedule::create(['doctor_id' => $doctor->id, 'weekday' => now()->dayOfWeek, 'shift_id' => $shift->id, 'slot_minutes' => 15, 'max_patients' => 2, 'is_active' => true]);
    $svc = app(AppointmentService::class);

    $p1 = Patient::factory()->create();
    $p2 = Patient::factory()->create();
    $p3 = Patient::factory()->create();
    $svc->create(['patient_id' => $p1->id, 'doctor_id' => $doctor->id, 'appointment_date' => now()->toDateString()]);
    $svc->create(['patient_id' => $p2->id, 'doctor_id' => $doctor->id, 'appointment_date' => now()->toDateString()]);
    expect(fn () => $svc->create(['patient_id' => $p3->id, 'doctor_id' => $doctor->id, 'appointment_date' => now()->toDateString()]))
        ->toThrow(ValidationException::class);
});

test('opd clinical records and prescription print create audit and content', function () {
    $doctor = makeDoctor();
    $patient = Patient::factory()->create();
    $visit = app(OpdService::class)->create(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'consultation_fee' => 0]);
    $clinical = app(OpdClinicalService::class);

    $checkup = $clinical->saveCheckup($visit, ['height_cm' => 170, 'weight_kg' => 70, 'bp' => '120/80', 'pulse' => '72', 'temperature' => 98.6, 'symptoms' => 'Cough', 'findings' => 'Mild', 'advice' => 'Rest', 'next_visit_date' => now()->addDays(3)->toDateString()]);
    expect($checkup->checkup_no)->toStartWith('CHK');

    $rx = $clinical->savePrescription($visit, ['prescription_date' => now()->toDateString(), 'notes' => 'Take after food', 'items' => [['medicine_name' => 'Paracetamol', 'dose' => '1 tab', 'frequency' => 'TDS', 'duration' => '3 days', 'instruction' => 'After food']]]);
    expect($rx->prescription_no)->toStartWith('RX')->and($rx->items)->toHaveCount(1);

    $response = $this->get(route('opd.visits.prescriptions.print', [$visit, $rx]));
    $response->assertOk()->assertSee('Paracetamol');
    $this->assertDatabaseHas('patient_record_access_logs', ['patient_id' => $patient->id, 'action' => 'printed']);
});

test('phase 3 routes require permission', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'staff');
    $this->get('/appointments')->assertForbidden();
    $this->get('/opd/visits')->assertForbidden();
    $this->get('/front-office/visitors')->assertForbidden();
});

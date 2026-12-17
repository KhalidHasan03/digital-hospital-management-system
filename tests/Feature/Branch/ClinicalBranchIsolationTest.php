<?php

namespace Tests\Feature\Branch;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\CaseReference;
use App\Models\DoctorSchedule;
use App\Models\OpdCheckup;
use App\Models\OpdVisit;
use App\Models\Patient;
use App\Models\PatientBranchAccess;
use App\Models\Prescription;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class ClinicalBranchIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_opd_visit_is_scoped_and_cross_branch_show_is_forbidden(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['opd.view']);
        $userB = $this->user($branchB, ['opd.view']);
        $doctorA = $this->doctor($branchA, 'Dr A');
        $doctorB = $this->doctor($branchB, 'Dr B');
        $patientA = $this->patient($branchA, 'Patient A');
        $patientB = $this->patient($branchB, 'Patient B');

        $visitA = OpdVisit::create(['branch_id' => $branchA->id, 'opd_no' => 'OPD-A', 'patient_id' => $patientA->id, 'doctor_id' => $doctorA->id, 'visit_at' => now()]);
        $visitB = OpdVisit::create(['branch_id' => $branchB->id, 'opd_no' => 'OPD-B', 'patient_id' => $patientB->id, 'doctor_id' => $doctorB->id, 'visit_at' => now()]);

        $this->actingAs($userA, 'staff')->get(route('opd.visits.index'))->assertOk()->assertSee('OPD-A')->assertDontSee('OPD-B');
        $this->actingAs($userA, 'staff')->get(route('opd.visits.show', $visitB))->assertNotFound();
        $this->actingAs($userB, 'staff')->get(route('opd.visits.show', $visitB))->assertOk();
    }

    public function test_opd_store_ignores_frontend_branch_and_rejects_cross_branch_appointment(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['opd.add', 'opd.view']);
        $doctorA = $this->doctor($branchA, 'Dr A');
        $doctorB = $this->doctor($branchB, 'Dr B');
        $patientA = $this->patient($branchA, 'Patient A');
        $patientB = $this->patient($branchB, 'Patient B');

        $foreignAppointment = Appointment::create([
            'branch_id' => $branchB->id,
            'appointment_no' => 'APT-B',
            'patient_id' => $patientB->id,
            'doctor_id' => $doctorB->id,
            'appointment_date' => now()->toDateString(),
            'status' => 'scheduled',
        ]);

        $this->actingAs($userA, 'staff')->post(route('opd.visits.store'), [
            'branch_id' => $branchB->id,
            'patient_id' => $patientA->id,
            'doctor_id' => $doctorA->id,
            'visit_at' => now()->toDateTimeString(),
            'consultation_fee' => 100,
        ])->assertRedirect();

        $visit = OpdVisit::query()->where('patient_id', $patientA->id)->latest('id')->firstOrFail();
        $this->assertSame($branchA->id, $visit->branch_id);

        $this->actingAs($userA, 'staff')->from(route('opd.visits.create'))->post(route('opd.visits.store'), [
            'patient_id' => $patientA->id,
            'doctor_id' => $doctorA->id,
            'appointment_id' => $foreignAppointment->id,
            'visit_at' => now()->toDateTimeString(),
        ])->assertNotFound();
    }

    public function test_clinical_records_follow_visit_branch_and_cross_branch_write_is_blocked(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['opd.add', 'opd.view']);
        $userB = $this->user($branchB, ['opd.add', 'opd.view']);
        $doctorB = $this->doctor($branchB, 'Dr B');
        $patientB = $this->patient($branchB, 'Patient B');
        $visitB = OpdVisit::create(['branch_id' => $branchB->id, 'opd_no' => 'OPD-B2', 'patient_id' => $patientB->id, 'doctor_id' => $doctorB->id, 'visit_at' => now()]);

        $this->actingAs($userA, 'staff')->post(route('opd.visits.checkups.store', $visitB), ['bp' => '120/80'])->assertNotFound();
        $this->actingAs($userA, 'staff')->post(route('opd.visits.prescriptions.store', $visitB), [
            'prescription_date' => now()->toDateString(),
            'items' => [['medicine_name' => 'Tab', 'dose' => '1']],
        ])->assertNotFound();

        $this->actingAs($userB, 'staff')->post(route('opd.visits.checkups.store', $visitB), ['bp' => '120/80'])->assertRedirect();
        $this->actingAs($userB, 'staff')->post(route('opd.visits.prescriptions.store', $visitB), [
            'prescription_date' => now()->toDateString(),
            'items' => [['medicine_name' => 'Tab', 'dose' => '1']],
        ])->assertRedirect();

        $checkup = OpdCheckup::query()->withoutBranchScope()->firstOrFail();
        $rx = Prescription::query()->withoutBranchScope()->firstOrFail();
        $this->assertSame($branchB->id, $checkup->branch_id);
        $this->assertSame($branchB->id, $rx->branch_id);
    }

    public function test_doctor_schedule_is_branch_scoped(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['settings.view', 'settings.edit']);
        $doctorA = $this->doctor($branchA, 'Dr A');
        $shift = Shift::create(['name' => 'Morning', 'start_time' => '09:00:00', 'end_time' => '12:00:00', 'is_active' => true]);

        $this->actingAs($userA, 'staff')->post(route('masters.doctor-schedules.store'), [
            'doctor_id' => $doctorA->id,
            'weekday' => 1,
            'shift_id' => $shift->id,
            'slot_minutes' => 15,
            'max_patients' => 10,
            'is_active' => 1,
        ])->assertRedirect();

        $schedule = DoctorSchedule::query()->withoutBranchScope()->firstOrFail();
        $this->assertSame($branchA->id, $schedule->branch_id);

        $this->actingAs($userA, 'staff');
        app(BranchContext::class)->setActiveBranch($branchB);
        $this->assertSame(0, DoctorSchedule::query()->count());
    }

    public function test_invalid_cross_branch_case_reference_returns_validation_error(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['opd.add', 'opd.view']);
        $doctorA = $this->doctor($branchA, 'Dr A');
        $patientA = $this->patient($branchA, 'Patient A');
        $patientB = $this->patient($branchB, 'Patient B');
        $foreignCase = CaseReference::create(['branch_id' => $branchB->id, 'case_no' => 'CASE-B', 'patient_id' => $patientB->id, 'type' => 'opd', 'opened_at' => now()]);

        $this->actingAs($userA, 'staff')->from(route('opd.visits.create'))->post(route('opd.visits.store'), [
            'patient_id' => $patientA->id,
            'doctor_id' => $doctorA->id,
            'case_reference_id' => $foreignCase->id,
            'visit_at' => now()->toDateTimeString(),
        ])->assertRedirect(route('opd.visits.create'))->assertSessionHasErrors('case_reference_id');
    }

    private function branches(): array
    {
        return [
            Branch::create(['name' => 'Main', 'code' => 'MAIN', 'is_active' => true]),
            Branch::create(['name' => 'Branch B', 'code' => 'BRB', 'is_active' => true]),
        ];
    }

    private function user(Branch $branch, array $permissions): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'staff');
        }
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);
        $user->branches()->attach($branch->id, ['is_default' => true]);

        return $user;
    }

    private function doctor(Branch $branch, string $name): Staff
    {
        $user = User::factory()->create(['name' => $name, 'email' => strtolower(str_replace(' ', '.', $name)).'@example.test']);

        return Staff::create(['user_id' => $user->id, 'branch_id' => $branch->id, 'employee_no' => 'EMP-'.uniqid(), 'name' => $name, 'is_doctor' => true, 'is_active' => true]);
    }

    private function patient(Branch $branch, string $name): Patient
    {
        $patient = Patient::factory()->create(['branch_id' => $branch->id, 'name' => $name, 'is_active' => true, 'is_dead' => false]);
        PatientBranchAccess::create(['patient_id' => $patient->id, 'branch_id' => $branch->id, 'access_type' => 'granted', 'granted_at' => now()]);

        return $patient;
    }
}

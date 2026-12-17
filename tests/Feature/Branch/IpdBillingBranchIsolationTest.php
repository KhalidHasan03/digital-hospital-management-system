<?php

namespace Tests\Feature\Branch;

use App\Models\Bed;
use App\Models\BedAllotment;
use App\Models\BedGroup;
use App\Models\BedType;
use App\Models\Branch;
use App\Models\Floor;
use App\Models\IpdAdmission;
use App\Models\Patient;
use App\Models\PatientBranchAccess;
use App\Models\Payment;
use App\Models\Staff;
use App\Models\User;
use App\Modules\Billing\Services\InvoiceService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class IpdBillingBranchIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_ipd_admission_and_bed_status_are_branch_scoped(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['ipd.view', 'beds.view']);
        $userB = $this->user($branchB, ['ipd.view']);
        $doctorA = $this->doctor($branchA, 'Dr A');
        $doctorB = $this->doctor($branchB, 'Dr B');
        $patientA = $this->patient($branchA, 'Patient A');
        $patientB = $this->patient($branchB, 'Patient B');
        $bedA = $this->bed($branchA, 'Bed A');
        $bedB = $this->bed($branchB, 'Bed B');

        $admA = IpdAdmission::create(['branch_id' => $branchA->id, 'ipd_no' => 'IPD-A', 'patient_id' => $patientA->id, 'doctor_id' => $doctorA->id, 'admission_at' => now(), 'status' => 'admitted']);
        $admB = IpdAdmission::create(['branch_id' => $branchB->id, 'ipd_no' => 'IPD-B', 'patient_id' => $patientB->id, 'doctor_id' => $doctorB->id, 'admission_at' => now(), 'status' => 'admitted']);
        BedAllotment::create(['branch_id' => $branchA->id, 'ipd_admission_id' => $admA->id, 'bed_id' => $bedA->id, 'patient_id' => $patientA->id, 'allotted_from' => now(), 'is_active' => true]);
        BedAllotment::create(['branch_id' => $branchB->id, 'ipd_admission_id' => $admB->id, 'bed_id' => $bedB->id, 'patient_id' => $patientB->id, 'allotted_from' => now(), 'is_active' => true]);
        $bedA->update(['status' => 'occupied']);
        $bedB->update(['status' => 'occupied']);

        $this->actingAs($userA, 'staff')->get(route('ipd.admissions.index'))->assertOk()->assertSee('IPD-A')->assertDontSee('IPD-B');
        $this->actingAs($userA, 'staff')->get(route('ipd.admissions.show', $admB))->assertNotFound();
        $this->actingAs($userA, 'staff')->get(route('beds.status'))->assertOk()->assertSee('Bed A')->assertDontSee('Bed B');
        $this->actingAs($userB, 'staff')->get(route('ipd.admissions.show', $admB))->assertOk();
    }

    public function test_ipd_store_rejects_cross_branch_patient_doctor_or_bed(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['ipd.add', 'ipd.view']);
        $doctorA = $this->doctor($branchA, 'Dr A');
        $doctorB = $this->doctor($branchB, 'Dr B');
        $patientA = $this->patient($branchA, 'Patient A');
        $patientB = $this->patient($branchB, 'Patient B');
        $bedA = $this->bed($branchA, 'Bed A');
        $bedB = $this->bed($branchB, 'Bed B');

        $this->actingAs($userA, 'staff')->from(route('ipd.admissions.create'))->post(route('ipd.admissions.store'), [
            'patient_id' => $patientB->id,
            'doctor_id' => $doctorA->id,
            'bed_id' => $bedA->id,
            'admission_at' => now()->toDateTimeString(),
        ])->assertSessionHasErrors('patient_id');

        $this->actingAs($userA, 'staff')->from(route('ipd.admissions.create'))->post(route('ipd.admissions.store'), [
            'patient_id' => $patientA->id,
            'doctor_id' => $doctorB->id,
            'bed_id' => $bedA->id,
            'admission_at' => now()->toDateTimeString(),
        ])->assertSessionHasErrors('doctor_id');

        $this->actingAs($userA, 'staff')->from(route('ipd.admissions.create'))->post(route('ipd.admissions.store'), [
            'patient_id' => $patientA->id,
            'doctor_id' => $doctorA->id,
            'bed_id' => $bedB->id,
            'admission_at' => now()->toDateTimeString(),
        ])->assertNotFound();

        $this->assertDatabaseCount('ipd_admissions', 0);
    }

    public function test_invoice_and_payment_are_branch_scoped_and_cross_branch_access_blocked(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['billing.view', 'billing.add']);
        $userB = $this->user($branchB, ['billing.view', 'billing.add']);
        $patientA = $this->patient($branchA, 'Patient A');
        $patientB = $this->patient($branchB, 'Patient B');

        $this->actingAs($userA, 'staff');
        $invoiceA = app(InvoiceService::class)->create([
            'patient_id' => $patientA->id,
            'visit_type' => 'opd',
            'invoice_date' => now()->toDateString(),
            'items' => [['description' => 'Consult', 'quantity' => 1, 'unit_price' => 100]],
        ]);

        $this->actingAs($userB, 'staff');
        $invoiceB = app(InvoiceService::class)->create([
            'patient_id' => $patientB->id,
            'visit_type' => 'opd',
            'invoice_date' => now()->toDateString(),
            'items' => [['description' => 'Consult', 'quantity' => 1, 'unit_price' => 200]],
        ]);

        $this->actingAs($userA, 'staff')->get(route('billing.invoices.index'))->assertOk()->assertSee($invoiceA->invoice_no)->assertDontSee($invoiceB->invoice_no);
        $this->actingAs($userA, 'staff')->get(route('billing.invoices.show', $invoiceB))->assertNotFound();
        $this->actingAs($userA, 'staff')->post(route('billing.invoices.payments.store', $invoiceB), [
            'type' => 'payment', 'amount' => '10.00', 'method' => 'cash', 'paid_at' => now()->toDateTimeString(),
        ])->assertNotFound();

        $this->assertSame($branchA->id, $invoiceA->fresh()->branch_id);
        $this->assertSame(0, Payment::query()->withoutBranchScope()->count());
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
        $user = User::factory()->create(['name' => $name, 'email' => strtolower(str_replace(' ', '.', $name)).uniqid().'@example.test']);

        return Staff::create(['user_id' => $user->id, 'branch_id' => $branch->id, 'employee_no' => 'EMP-'.uniqid(), 'name' => $name, 'is_doctor' => true, 'is_active' => true]);
    }

    private function patient(Branch $branch, string $name): Patient
    {
        $patient = Patient::factory()->create(['branch_id' => $branch->id, 'name' => $name, 'is_active' => true, 'is_dead' => false]);
        PatientBranchAccess::create(['patient_id' => $patient->id, 'branch_id' => $branch->id, 'access_type' => 'granted', 'granted_at' => now()]);

        return $patient;
    }

    private function bed(Branch $branch, string $name): Bed
    {
        $floor = Floor::create(['branch_id' => $branch->id, 'name' => $name.' Floor', 'code' => strtoupper(substr(md5($name), 0, 6)), 'is_active' => true]);
        $type = BedType::create(['name' => $name.' Type', 'is_active' => true]);
        $group = BedGroup::create(['branch_id' => $branch->id, 'name' => $name.' Group', 'floor_id' => $floor->id, 'bed_type_id' => $type->id, 'is_active' => true]);

        return Bed::create(['branch_id' => $branch->id, 'name' => $name, 'bed_group_id' => $group->id, 'bed_type_id' => $type->id, 'daily_charge' => 100, 'status' => 'available', 'is_active' => true]);
    }
}

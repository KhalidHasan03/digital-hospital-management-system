<?php

namespace Tests\Feature\Branch;

use App\Models\Ambulance;
use App\Models\AmbulanceCall;
use App\Models\BloodBag;
use App\Models\BloodComponent;
use App\Models\BloodDonation;
use App\Models\BloodDonor;
use App\Models\BloodGroup;
use App\Models\BloodIssue;
use App\Models\Branch;
use App\Models\CaseReference;
use App\Models\LabBill;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use App\Models\OpdVisit;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Staff;
use App\Models\User;
use App\Modules\Ambulance\Services\AmbulanceService;
use App\Modules\BloodBank\Services\BloodBankService;
use App\Modules\Lab\Services\LabBillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class LabRadiologyBloodAmbulanceIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_lab_and_radiology_records_are_scoped_and_cross_branch_access_is_blocked(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->labUser($branchA, ['pathology.view', 'pathology.add', 'radiology.view']);
        $userB = $this->labUser($branchB, ['pathology.view', 'pathology.add', 'radiology.view']);
        $patientA = $this->patient($branchA, 'Pat A');
        $patientB = $this->patient($branchB, 'Pat B');
        $doctorA = $this->doctor($branchA, 'Dr A');
        $doctorB = $this->doctor($branchB, 'Dr B');
        $testA = $this->labTest('pathology', 'CBC');
        $caseA = $this->case($branchA, $patientA);
        $caseB = $this->case($branchB, $patientB);
        $opd = $this->opdVisit($branchA, $patientA, $doctorA);
        $rxA = $this->prescription($branchA, $patientA, $doctorA, $opd->id);

        $this->actingAs($userA, 'staff');
        $bill = app(LabBillingService::class)->create('pathology', [
            'patient_id' => $patientA->id,
            'case_reference_id' => $caseA->id,
            'prescription_id' => $rxA->id,
            'doctor_id' => $doctorA->id,
            'bill_date' => now()->toDateString(),
            'items' => [['lab_test_id' => $testA->id, 'price' => '100.00']],
        ]);

        $this->assertSame($branchA->id, $bill->branch_id);
        $this->assertSame($branchA->id, $bill->invoice->branch_id);
        $this->assertDatabaseHas('lab_bills', ['id' => $bill->id, 'branch_id' => $branchA->id, 'lab_type' => 'pathology']);

        $this->get(route('pathology.bills.index'))->assertOk()->assertSee($bill->bill_no);
        $this->get(route('pathology.bills.show', $bill))->assertOk();
        $this->get(route('pathology.bills.report.pdf', $bill))->assertOk();

        try {
            app(LabBillingService::class)->create('pathology', [
                'patient_id' => $patientB->id,
                'doctor_id' => $doctorA->id,
                'bill_date' => now()->toDateString(),
                'items' => [['lab_test_id' => $testA->id, 'price' => '100.00']],
            ]);
            $this->fail('Cross-branch lab patient was accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('patient_id', $e->errors());
        }

        try {
            app(LabBillingService::class)->create('pathology', [
                'patient_id' => $patientA->id,
                'case_reference_id' => $caseB->id,
                'doctor_id' => $doctorA->id,
                'bill_date' => now()->toDateString(),
                'items' => [['lab_test_id' => $testA->id, 'price' => '100.00']],
            ]);
            $this->fail('Cross-branch lab case was accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('case_reference_id', $e->errors());
        }

        $this->actingAs($userB, 'staff');
        $this->get(route('pathology.bills.index'))->assertOk()->assertDontSee($bill->bill_no);
        $this->get(route('pathology.bills.show', $bill))->assertNotFound();
        $this->get(route('pathology.bills.report.pdf', $bill))->assertNotFound();
        $this->assertNull(LabBill::query()->find($bill->id));
    }

    public function test_blood_bank_records_are_scoped_and_cross_branch_issue_is_blocked(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->bloodUser($branchA);
        $userB = $this->bloodUser($branchB);
        $patientA = $this->patient($branchA, 'Pat A');
        $patientB = $this->patient($branchB, 'Pat B');
        $doctorA = $this->doctor($branchA, 'Dr A');
        $group = BloodGroup::create(['name' => 'O+', 'is_active' => true]);
        $component = BloodComponent::create(['name' => 'Whole Blood', 'is_active' => true]);

        $this->actingAs($userA, 'staff');
        $donorA = BloodDonor::create(['branch_id' => $branchA->id, 'donor_no' => 'DNR-A', 'name' => 'Donor A', 'blood_group_id' => $group->id, 'is_active' => true]);
        $donationA = BloodDonation::create(['branch_id' => $branchA->id, 'blood_donor_id' => $donorA->id, 'blood_group_id' => $group->id, 'donated_at' => now()->toDateString(), 'bag_no' => 'BAG-A', 'quantity_ml' => 450]);
        $bagA = BloodBag::create(['branch_id' => $branchA->id, 'blood_donation_id' => $donationA->id, 'bag_no' => 'BAG-A', 'blood_group_id' => $group->id, 'blood_component_id' => $component->id, 'collected_at' => now()->toDateString(), 'expiry_date' => now()->addDays(10)->toDateString(), 'status' => 'available', 'quantity_ml' => 450]);

        $issue = app(BloodBankService::class)->createIssue([
            'patient_id' => $patientA->id,
            'doctor_id' => $doctorA->id,
            'issue_date' => now()->toDateString(),
            'items' => [['blood_bag_id' => $bagA->id, 'amount' => '500.00']],
        ]);

        $this->assertSame($branchA->id, $issue->branch_id);
        $this->assertSame('issued', $bagA->fresh()->status);
        $this->get(route('blood-bank.index'))->assertOk()->assertSee($issue->issue_no);
        $this->get(route('blood-bank.issues.show', $issue))->assertOk();

        $this->actingAs($userB, 'staff');
        $donorB = BloodDonor::create(['branch_id' => $branchB->id, 'donor_no' => 'DNR-B', 'name' => 'Donor B', 'blood_group_id' => $group->id, 'is_active' => true]);
        $donationB = BloodDonation::create(['branch_id' => $branchB->id, 'blood_donor_id' => $donorB->id, 'blood_group_id' => $group->id, 'donated_at' => now()->toDateString(), 'bag_no' => 'BAG-B', 'quantity_ml' => 450]);
        $bagB = BloodBag::create(['branch_id' => $branchB->id, 'blood_donation_id' => $donationB->id, 'bag_no' => 'BAG-B', 'blood_group_id' => $group->id, 'blood_component_id' => $component->id, 'collected_at' => now()->toDateString(), 'expiry_date' => now()->addDays(10)->toDateString(), 'status' => 'available', 'quantity_ml' => 450]);

        $this->get(route('blood-bank.index'))->assertOk()->assertDontSee($issue->issue_no);
        $this->get(route('blood-bank.issues.show', $issue))->assertNotFound();
        $this->assertNull(BloodIssue::query()->find($issue->id));
        $this->assertNull(BloodBag::query()->find($bagA->id));

        try {
            app(BloodBankService::class)->createIssue([
                'patient_id' => $patientB->id,
                'issue_date' => now()->toDateString(),
                'items' => [['blood_bag_id' => $bagA->id, 'amount' => '500.00']],
            ]);
            $this->fail('Cross-branch blood bag was accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('items', $e->errors());
        }

        $this->assertSame('issued', $bagA->fresh()->status);
        $this->assertSame('available', $bagB->fresh()->status);
        $this->assertSame($branchB->id, BloodDonor::withoutBranchScope()->find($donorB->id)->branch_id);
        $this->assertNull(BloodDonor::query()->find($donorA->id));
    }

    public function test_ambulance_records_are_scoped_and_cross_branch_calls_are_blocked(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->ambulanceUser($branchA);
        $userB = $this->ambulanceUser($branchB);
        $patientA = $this->patient($branchA, 'Pat A');
        $patientB = $this->patient($branchB, 'Pat B');

        $ambulanceA = Ambulance::create(['branch_id' => $branchA->id, 'vehicle_number' => 'AMB-A', 'status' => 'available', 'is_active' => true]);
        $ambulanceB = Ambulance::create(['branch_id' => $branchB->id, 'vehicle_number' => 'AMB-B', 'status' => 'available', 'is_active' => true]);

        $this->actingAs($userA, 'staff');
        $call = app(AmbulanceService::class)->createCall([
            'ambulance_id' => $ambulanceA->id,
            'patient_id' => $patientA->id,
            'charge' => 100,
            'call_at' => now(),
        ]);

        $this->assertSame($branchA->id, $call->branch_id);
        $this->assertSame($branchA->id, $call->invoice->branch_id);
        $this->get(route('ambulance.index'))->assertOk()->assertSee('AMB-A')->assertSee($call->case_reference);

        try {
            app(AmbulanceService::class)->createCall([
                'ambulance_id' => $ambulanceB->id,
                'patient_id' => $patientA->id,
                'charge' => 100,
            ]);
            $this->fail('Cross-branch ambulance was accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ambulance_id', $e->errors());
        }

        $this->actingAs($userB, 'staff');
        $this->get(route('ambulance.index'))->assertOk()->assertSee('AMB-B')->assertDontSee('AMB-A')->assertDontSee($call->case_reference);
        $this->assertNull(AmbulanceCall::query()->find($call->id));
        $this->assertNull(Ambulance::query()->find($ambulanceA->id));

        try {
            app(AmbulanceService::class)->createCall([
                'ambulance_id' => $ambulanceA->id,
                'patient_id' => $patientB->id,
                'charge' => 100,
            ]);
            $this->fail('Cross-branch ambulance was accepted for branch B.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('ambulance_id', $e->errors());
        }
    }

    public function test_legacy_null_branch_records_are_fail_closed_under_active_branch_context(): void
    {
        [$branchA] = $this->branches();
        $userA = $this->labUser($branchA, ['pathology.view', 'radiology.view']);
        $patientA = $this->patient($branchA, 'Pat A');
        $doctorA = $this->doctor($branchA, 'Dr A');
        $test = $this->labTest('pathology', 'Legacy Test');
        $group = BloodGroup::create(['name' => 'A+', 'is_active' => true]);
        $component = BloodComponent::create(['name' => 'Plasma', 'is_active' => true]);

        $legacyLab = LabBill::withoutBranchScope()->create([
            'branch_id' => null,
            'bill_no' => 'PATH-LEGACY',
            'lab_type' => 'pathology',
            'patient_id' => $patientA->id,
            'doctor_id' => $doctorA->id,
            'bill_date' => now()->toDateString(),
            'net_amount' => 0,
            'status' => 'pending',
        ]);
        $legacyDonor = BloodDonor::withoutBranchScope()->create(['branch_id' => null, 'donor_no' => 'DNR-L', 'name' => 'Legacy Donor', 'blood_group_id' => $group->id, 'is_active' => true]);
        $legacyDonation = BloodDonation::withoutBranchScope()->create(['branch_id' => null, 'blood_donor_id' => $legacyDonor->id, 'blood_group_id' => $group->id, 'donated_at' => now()->toDateString(), 'bag_no' => 'BAG-L', 'quantity_ml' => 450]);
        $legacyBag = BloodBag::withoutBranchScope()->create(['branch_id' => null, 'blood_donation_id' => $legacyDonation->id, 'bag_no' => 'BAG-L', 'blood_group_id' => $group->id, 'blood_component_id' => $component->id, 'collected_at' => now()->toDateString(), 'expiry_date' => now()->addDays(10)->toDateString(), 'status' => 'available', 'quantity_ml' => 450]);
        $legacyAmbulance = Ambulance::withoutBranchScope()->create(['branch_id' => null, 'vehicle_number' => 'AMB-L', 'status' => 'available', 'is_active' => true]);

        $this->actingAs($userA, 'staff');
        $this->get(route('pathology.bills.index'))->assertOk()->assertDontSee('PATH-LEGACY');
        $this->get(route('pathology.bills.show', $legacyLab->id))->assertNotFound();
        $this->assertNull(LabBill::query()->find($legacyLab->id));
        $this->assertNull(BloodDonor::query()->find($legacyDonor->id));
        $this->assertNull(BloodBag::query()->find($legacyBag->id));
        $this->assertNull(Ambulance::query()->find($legacyAmbulance->id));
        $this->assertNotNull(LabBill::withoutBranchScope()->find($legacyLab->id));
        $this->assertNotNull($test->id);
    }

    private function branches(): array
    {
        return [
            Branch::create(['name' => 'Main', 'code' => 'MAIN', 'is_active' => true]),
            Branch::create(['name' => 'Branch B', 'code' => 'BRB', 'is_active' => true]),
        ];
    }

    private function labUser(Branch $branch, array $permissions): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'staff']);
        }
        $role = Role::create(['name' => 'lab_'.uniqid(), 'guard_name' => 'staff']);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create();
        $user->assignRole($role);
        $user->branches()->attach($branch->id, ['is_default' => true, 'is_active' => true]);

        return $user;
    }

    private function bloodUser(Branch $branch): User
    {
        return $this->labUser($branch, ['blood-bank.view', 'blood-bank.add', 'blood-bank.edit']);
    }

    private function ambulanceUser(Branch $branch): User
    {
        return $this->labUser($branch, ['ambulance.view', 'ambulance.add', 'ambulance.edit']);
    }

    private function patient(Branch $branch, string $name): Patient
    {
        return Patient::factory()->create([
            'branch_id' => $branch->id,
            'name' => $name,
            'is_active' => true,
            'is_dead' => false,
        ]);
    }

    private function doctor(Branch $branch, string $name): Staff
    {
        $user = User::factory()->create(['name' => $name]);

        return Staff::create([
            'user_id' => $user->id,
            'employee_no' => 'EMP-'.uniqid(),
            'branch_id' => $branch->id,
            'name' => $name,
            'is_doctor' => true,
            'is_active' => true,
        ]);
    }

    private function labTest(string $labType, string $name): LabTest
    {
        $category = LabTestCategory::create(['name' => $name.' Cat', 'lab_type' => $labType, 'is_active' => true]);

        return LabTest::create([
            'lab_test_category_id' => $category->id,
            'lab_type' => $labType,
            'name' => $name,
            'code' => strtoupper(substr($labType, 0, 1)).'-001',
            'standard_charge' => 100,
            'is_active' => true,
        ]);
    }

    private function case(Branch $branch, Patient $patient): CaseReference
    {
        return CaseReference::create([
            'branch_id' => $branch->id,
            'case_no' => 'CASE-'.uniqid(),
            'patient_id' => $patient->id,
            'type' => 'opd',
            'opened_at' => now(),
        ]);
    }

    private function prescription(Branch $branch, Patient $patient, Staff $doctor, int $opdVisitId): Prescription
    {
        return Prescription::create([
            'branch_id' => $branch->id,
            'opd_visit_id' => $opdVisitId,
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'prescription_no' => 'RX-'.uniqid(),
            'prescription_date' => now()->toDateString(),
        ]);
    }

    private function opdVisit(Branch $branch, Patient $patient, Staff $doctor)
    {
        return OpdVisit::create([
            'branch_id' => $branch->id,
            'opd_no' => 'OPD-'.uniqid(),
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'visit_at' => now(),
        ]);
    }
}

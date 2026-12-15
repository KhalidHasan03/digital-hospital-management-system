<?php

namespace Tests\Feature\Phase5;

use App\Models\CaseReference;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use App\Models\LabTestParameter;
use App\Models\OpdVisit;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Staff;
use App\Models\User;
use App\Modules\Lab\Services\LabBillingService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Phase5cLabTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'Admin'): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makePatient(): Patient
    {
        return Patient::create(['patient_no' => 'PAT-L-'.uniqid(), 'name' => 'Lab Patient', 'gender' => 'Male', 'is_active' => true, 'is_dead' => false]);
    }

    private function makeDoctor(): Staff
    {
        $u = User::factory()->create();

        return Staff::create(['user_id' => $u->id, 'employee_no' => 'EMP'.rand(10000, 99999), 'name' => 'Dr Lab', 'email' => $u->email, 'is_doctor' => true, 'is_active' => true]);
    }

    private function makeTest(string $labType = 'pathology', float $charge = 500): LabTest
    {
        $cat = LabTestCategory::create(['name' => 'Blood', 'lab_type' => $labType, 'is_active' => true]);
        $test = LabTest::create(['lab_test_category_id' => $cat->id, 'lab_type' => $labType, 'name' => $labType === 'pathology' ? 'CBC' : 'Chest X-Ray', 'standard_charge' => $charge, 'is_active' => true]);
        if ($labType === 'pathology') {
            LabTestParameter::create(['lab_test_id' => $test->id, 'name' => 'HB', 'reference_range' => '12-16', 'unit' => 'g/dl']);
        }

        return $test;
    }

    public function test_pathology_bill_uses_calculator_and_creates_invoice(): void
    {
        $this->actingAs($this->makeUser('Admin'));
        $patient = $this->makePatient();
        $test = $this->makeTest('pathology', 500);

        $bill = app(LabBillingService::class)->create('pathology', [
            'patient_id' => $patient->id,
            'bill_date' => now()->toDateString(),
            'discount_percent' => 10,
            'items' => [['lab_test_id' => $test->id, 'price' => 500]],
        ]);

        $this->assertDatabaseHas('lab_bills', ['id' => $bill->id, 'lab_type' => 'pathology', 'subtotal' => 500.00, 'discount_amount' => 50.00, 'net_amount' => 450.00]);
        $this->assertNotNull($bill->invoice_id);
        $this->assertDatabaseHas('invoices', ['id' => $bill->invoice_id, 'net_amount' => 450.00, 'due_amount' => 450.00]);
        $this->assertSame('pathology', $bill->invoice->bill->visit_type);
        $this->assertDatabaseCount('lab_results', 1);
    }

    public function test_case_and_prescription_linkage_is_saved(): void
    {
        $this->actingAs($this->makeUser('Admin'));
        $patient = $this->makePatient();
        $doctor = $this->makeDoctor();
        $test = $this->makeTest('radiology', 1000);
        $case = CaseReference::create(['case_no' => 'CASE-L-1', 'patient_id' => $patient->id, 'type' => 'opd', 'opened_at' => now()]);
        $visit = OpdVisit::create([
            'opd_no' => 'OPD-L-1',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'case_reference_id' => $case->id,
            'visit_at' => now(),
            'status' => 'completed',
            'consultation_fee' => 0,
        ]);
        $prescription = Prescription::create([
            'opd_visit_id' => $visit->id,
            'case_reference_id' => $case->id,
            'prescription_no' => 'RX-L-2',
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'prescription_date' => now()->toDateString(),
        ]);

        $bill = app(LabBillingService::class)->create('radiology', [
            'patient_id' => $patient->id,
            'case_reference_id' => $case->id,
            'prescription_id' => $prescription->id,
            'doctor_id' => $doctor->id,
            'bill_date' => now()->toDateString(),
            'items' => [['lab_test_id' => $test->id]],
        ]);

        $this->assertSame($case->id, $bill->case_reference_id);
        $this->assertSame($prescription->id, $bill->prescription_id);
        $this->assertSame($doctor->id, $bill->doctor_id);
    }

    public function test_result_status_flow_updates_bill_status(): void
    {
        $this->actingAs($this->makeUser('Admin'));
        $patient = $this->makePatient();
        $test = $this->makeTest('pathology', 100);
        $bill = app(LabBillingService::class)->create('pathology', [
            'patient_id' => $patient->id,
            'bill_date' => now()->toDateString(),
            'items' => [['lab_test_id' => $test->id]],
        ]);
        $item = $bill->items->first();
        $result = $item->results->first();

        $bill = app(LabBillingService::class)->saveResults($bill, [
            'items' => [
                $item->id => [
                    'report_status' => 'collected',
                    'result_notes' => 'sample collected',
                    'results' => [$result->id => ['result_value' => '13.5', 'remark' => 'ok']],
                ],
            ],
        ]);
        $this->assertSame('collected', $bill->status);
        $this->assertSame('collected', $bill->items->first()->report_status);
        $this->assertDatabaseHas('lab_results', ['id' => $result->id, 'result_value' => '13.5']);

        $bill = app(LabBillingService::class)->saveResults($bill, [
            'items' => [
                $item->id => [
                    'report_status' => 'reported',
                    'results' => [$result->id => ['result_value' => '13.5', 'remark' => 'final']],
                ],
            ],
        ]);
        $this->assertSame('reported', $bill->status);
        $this->assertNotNull($bill->items->first()->reported_at);
    }

    public function test_permissions_are_scoped_per_lab_type(): void
    {
        $user = $this->makeUser('Pathologist');
        $this->actingAs($user);

        $this->get(route('pathology.bills.index'))->assertOk();
        $this->get(route('radiology.bills.index'))->assertForbidden();
    }
}

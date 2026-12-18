<?php

use App\Models\Appointment;
use App\Models\Bed;
use App\Models\BedAllotment;
use App\Models\BedGroup;
use App\Models\BedType;
use App\Models\Bill;
use App\Models\Branch;
use App\Models\CaseReference;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\IpdAdmission;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\User;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Dashboard\Services\DashboardService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Support\Facades\Cache;
use Spatie\Permission\Models\Role;

function phase6Admin(): array
{
    test()->seed(RolesAndPermissionsSeeder::class);
    $user = User::factory()->create();
    $user->assignRole(Role::findByName('Admin', 'staff'));
    $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN']);

    $user->branches()->attach($branch->id, ['is_active' => true, 'is_default' => true]);

    return [$user, $branch];
}

it('uses one shared occupancy query for dashboard and bed board', function () {
    [$admin, $branch] = phase6Admin();
    $floor = Floor::create(['name' => 'Ground', 'code' => 'GF', 'is_active' => true]);
    $type = BedType::create(['name' => 'Standard', 'is_active' => true]);
    $group = BedGroup::create(['name' => 'General', 'floor_id' => $floor->id, 'bed_type_id' => $type->id, 'is_active' => true]);
    $bed1 = Bed::create(['branch_id' => $branch->id, 'bed_group_id' => $group->id, 'bed_type_id' => $type->id, 'name' => 'B1', 'code' => 'B1', 'is_active' => true, 'status' => 'available']);
    $bed2 = Bed::create(['branch_id' => $branch->id, 'bed_group_id' => $group->id, 'bed_type_id' => $type->id, 'name' => 'B2', 'code' => 'B2', 'is_active' => true, 'status' => 'available']);
    $patient = Patient::create(['uhid' => 'UHID-D1', 'patient_no' => 'PAT-D1', 'name' => 'P', 'is_active' => true]);
    $docUser = User::factory()->create();
    $doctor = Staff::create(['user_id' => $docUser->id, 'employee_no' => 'EMP-DOC1', 'name' => 'Dr Bed', 'is_doctor' => true, 'is_active' => true]);
    $case = CaseReference::create(['case_no' => 'CASE-D1', 'patient_id' => $patient->id, 'type' => 'ipd', 'opened_at' => now()]);
    $admission = IpdAdmission::create(['branch_id' => $branch->id, 'ipd_no' => 'IPD-D1', 'patient_id' => $patient->id, 'case_reference_id' => $case->id, 'doctor_id' => $doctor->id, 'admission_at' => now(), 'status' => 'admitted', 'created_by' => $admin->id]);
    BedAllotment::create(['branch_id' => $branch->id, 'ipd_admission_id' => $admission->id, 'bed_id' => $bed1->id, 'patient_id' => $patient->id, 'allotted_from' => now(), 'is_active' => true, 'created_by' => $admin->id]);

    $service = app(DashboardService::class);
    $occupancy = $service->occupancy();

    $this->actingAs($admin, 'staff');
    $response = $this->get(route('beds.status'));
    $response->assertOk();
    $viewOccupancy = $response->viewData('occupancy');

    expect($viewOccupancy)->toBe($occupancy);
    expect($occupancy['total'])->toBe(2);
    expect($occupancy['occupied'])->toBe(1);
    expect($occupancy['available'])->toBe(1);
    expect($occupancy['percent'])->toBe(50.0);
});

it('reconciles dashboard numbers with underlying tables and invalidates cache on payment', function () {
    [$admin, $branch] = phase6Admin();
    $this->actingAs($admin, 'staff');
    $patient = Patient::create(['branch_id' => $branch->id, 'uhid' => 'UHID-D2', 'patient_no' => 'PAT-D2', 'name' => 'P2', 'is_active' => true]);
    $doctorUser = User::factory()->create();
    $doctor = Staff::create(['branch_id' => $branch->id, 'user_id' => $doctorUser->id, 'employee_no' => 'EMP-D1', 'name' => 'Dr D', 'is_doctor' => true, 'is_active' => true]);
    Appointment::create([
        'branch_id' => $branch->id,
        'appointment_no' => 'APT-D1', 'patient_id' => $patient->id, 'doctor_id' => $doctor->id,
        'appointment_date' => now()->toDateString(), 'start_time' => '09:00:00', 'end_time' => '09:10:00',
        'queue_token' => 1, 'status' => Appointment::STATUS_SCHEDULED, 'created_by' => $admin->id,
    ]);
    $bill = Bill::create(['branch_id' => $branch->id, 'bill_no' => 'BILL-D1', 'patient_id' => $patient->id, 'visit_type' => 'opd', 'bill_date' => now()->toDateString(), 'status' => 'closed', 'created_by' => $admin->id]);
    $invoice = Invoice::create([
        'branch_id' => $branch->id, 'invoice_no' => 'INV-D1', 'bill_id' => $bill->id, 'patient_id' => $patient->id, 'invoice_date' => now()->toDateString(),
        'subtotal' => '100.00', 'discount_percent' => '0.00', 'discount_amount' => '0.00', 'tax_percent' => '0.00', 'tax_amount' => '0.00',
        'gross_amount' => '100.00', 'net_amount' => '100.00', 'paid_amount' => '0.00', 'due_amount' => '100.00', 'refund_amount' => '0.00',
        'status' => 'issued', 'created_by' => $admin->id,
    ]);

    $service = app(DashboardService::class);
    Cache::flush();
    $summary = $service->summary();
    expect($summary['appointments_today'])->toBe(1);
    expect($summary['appointments_pending'])->toBe(1);
    expect((float) $summary['outstanding_sum'])->toBe(100.0);
    expect((float) $summary['net_revenue_mtd'])->toBe(0.0);
    expect(Cache::has('dashboard.summary.branch.'.$branch->id))->toBeTrue();

    app(PaymentService::class)->record($invoice, ['amount' => '100.00', 'method' => 'cash', 'type' => 'payment']);
    expect(Cache::has('dashboard.summary.branch.'.$branch->id))->toBeFalse();

    $summary2 = $service->summary();
    expect((float) $summary2['net_revenue_mtd'])->toBe(100.0);
    expect((float) $summary2['outstanding_sum'])->toBe(0.0);
});

it('exports reports and enforces permissions', function () {
    [$admin, $branch] = phase6Admin();
    $user = User::factory()->create(); // no roles

    $this->actingAs($user, 'staff')->get(route('reports.income-by-module'))->assertRedirect(route('branches.select'));
    $this->actingAs($user, 'staff')->get(route('reports.income-by-module', ['export' => 'csv']))->assertRedirect(route('branches.select'));

    $this->actingAs($admin, 'staff');
    $this->get(route('reports.income-by-module'))->assertOk();
    $csv = $this->get(route('reports.income-by-module', ['export' => 'csv']));
    $csv->assertOk();
    expect($csv->headers->get('content-type'))->toContain('text/csv');

    $pdf = $this->get(route('reports.income-by-module', ['export' => 'pdf']));
    $pdf->assertOk();
    expect($pdf->headers->get('content-type'))->toContain('pdf');
});

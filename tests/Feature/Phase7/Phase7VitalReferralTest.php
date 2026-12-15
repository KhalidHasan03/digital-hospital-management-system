<?php

use App\Models\Bed;
use App\Models\BedGroup;
use App\Models\BedType;
use App\Models\Bill;
use App\Models\DeathRecord;
use App\Models\Floor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\ReferralPerson;
use App\Models\ReferralRecord;
use App\Models\Staff;
use App\Models\User;
use App\Modules\Appointment\Services\AppointmentService;
use App\Modules\Ipd\Services\IpdAdmissionService;
use App\Modules\Referral\Services\ReferralService;
use App\Modules\Vital\Services\CertificateService;
use App\Support\Dashboard\WidgetRegistry;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

function makeStaffUserForPhase7Vital(string $roleName): User
{
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    $user = User::factory()->create();
    $role = Role::findOrCreate($roleName, 'staff');
    $user->assignRole($role);
    Staff::query()->create([
        'user_id' => $user->id,
        'name' => $user->name,
        'employee_no' => 'EMP-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
        'is_active' => true,
    ]);

    Auth::guard('staff')->setUser($user);

    return $user;
}

function phase7Patient(string $no = 'P-VITAL-1'): Patient
{
    return Patient::query()->create([
        'patient_no' => $no,
        'name' => 'Vital Patient',
        'is_active' => true,
    ]);
}

it('marks patient deceased and blocks appointment and admission', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    makeStaffUserForPhase7Vital('Super Admin');
    $patient = phase7Patient();

    $record = app(CertificateService::class)->createDeath([
        'patient_id' => $patient->id,
        'death_at' => now()->toDateString(),
        'cause' => 'Test',
    ]);

    expect($patient->fresh()->is_dead)->toBeTrue();
    expect($record->certificate_no)->toStartWith('DEATH');

    expect(fn () => app(AppointmentService::class)->create([
        'patient_id' => $patient->id,
        'doctor_id' => Staff::query()->firstOrFail()->id,
        'appointment_date' => now()->addDay()->toDateString(),
        'start_time' => '10:00',
        'end_time' => '10:30',
    ]))->toThrow(ValidationException::class);

    expect(fn () => app(IpdAdmissionService::class)->admit([
        'patient_id' => $patient->id,
        'doctor_id' => Staff::query()->firstOrFail()->id,
        'admission_at' => now(),
        'bed_id' => 1,
    ]))->toThrow(ValidationException::class);
});

it('creates commission from paid opd pharmacy and lab invoices with correct math and no duplicates', function (string $visitType) {
    $this->seed(RolesAndPermissionsSeeder::class);
    makeStaffUserForPhase7Vital('Super Admin');
    $patient = phase7Patient('P-REF-1-'.$visitType);
    $person = ReferralPerson::query()->create(['name' => 'Ref Person', 'commission_percent' => 12.5, 'is_active' => true]);
    $bill = Bill::query()->create([
        'bill_no' => 'REF-BILL-'.$visitType,
        'patient_id' => $patient->id,
        'visit_type' => $visitType,
        'bill_date' => now()->toDateString(),
        'status' => 'closed',
    ]);
    $invoice = Invoice::query()->create([
        'invoice_no' => 'REF-INV-'.$visitType,
        'bill_id' => $bill->id,
        'patient_id' => $patient->id,
        'invoice_date' => now()->toDateString(),
        'subtotal' => 1000,
        'discount_percent' => 0,
        'discount_amount' => 0,
        'tax_percent' => 0,
        'tax_amount' => 0,
        'gross_amount' => 1000,
        'net_amount' => 1000,
        'paid_amount' => 1000,
        'due_amount' => 0,
        'refund_amount' => 0,
        'status' => 'paid',
    ]);
    $service = app(ReferralService::class);

    $record = $service->generateForInvoice($invoice, $person);
    expect((float) $record->commission_amount)->toBe(125.0);

    expect(fn () => $service->generateForInvoice($invoice->fresh(), $person))->toThrow(ValidationException::class);
    expect(ReferralRecord::query()->where('invoice_id', $invoice->id)->count())->toBe(1);
})->with(['opd', 'pharmacy', 'lab']);

it('has module permissions for vital and referral', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    makeStaffUserForPhase7Vital('Super Admin');

    expect(auth()->user()->can('vital.view'))->toBeTrue();
    expect(auth()->user()->can('vital.add'))->toBeTrue();
    expect(auth()->user()->can('referral.view'))->toBeTrue();
    expect(auth()->user()->can('referral.edit'))->toBeTrue();
    expect(Permission::where('guard_name', 'staff')->whereIn('name', ['vital.view', 'vital.add', 'vital.edit', 'vital.delete', 'referral.view', 'referral.add', 'referral.edit', 'referral.delete'])->count())->toBe(8);
});

it('marks patient deceased from ipd discharge hook', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    makeStaffUserForPhase7Vital('Super Admin');
    $patient = phase7Patient('P-IPD-DEATH');
    $doctor = Staff::query()->firstOrFail();
    $floor = Floor::create(['name' => 'F-'.rand(1, 99999), 'code' => 'C'.rand(1, 99999), 'is_active' => true]);
    $type = BedType::create(['name' => 'T-'.rand(1, 99999), 'is_active' => true]);
    $group = BedGroup::create(['name' => 'G-'.rand(1, 99999), 'floor_id' => $floor->id, 'bed_type_id' => $type->id, 'is_active' => true]);
    $bed = Bed::create(['name' => 'B-'.rand(1, 99999), 'bed_group_id' => $group->id, 'bed_type_id' => $type->id, 'daily_charge' => 1000, 'status' => 'available', 'is_active' => true]);

    $admission = app(IpdAdmissionService::class)->admit([
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'bed_id' => $bed->id,
        'admission_at' => now(),
        'admission_reason' => 'Test',
    ]);

    app(IpdAdmissionService::class)->discharge($admission, [
        'discharge_at' => now(),
        'discharge_summary' => 'Deceased',
        'mark_deceased' => true,
    ]);

    expect($patient->fresh()->is_dead)->toBeTrue();
    expect(DeathRecord::query()->where('patient_id', $patient->id)->count())->toBe(1);
});

it('has permissions for every phase 7 module', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $user = makeStaffUserForPhase7Vital('Super Admin');
    $modules = ['front-office', 'hr', 'finance', 'ambulance', 'vital', 'referral'];
    foreach ($modules as $module) {
        foreach (['view', 'add', 'edit', 'delete'] as $action) {
            expect($user->can($module.'.'.$action))->toBeTrue();
            expect(Permission::where('name', $module.'.'.$action)->where('guard_name', 'staff')->exists())->toBeTrue();
        }
    }
});

it('registers an hr-by-role attendance widget behind hr.view', function () {
    $widgets = app(WidgetRegistry::class)->all();
    $widget = collect($widgets)->firstWhere('key', 'hr.attendance_today');

    expect($widget)->not->toBeNull();
    expect($widget['permission'])->toBe('hr.view');
    expect($widget['title'])->toBe('Staff Attendance Today');
});

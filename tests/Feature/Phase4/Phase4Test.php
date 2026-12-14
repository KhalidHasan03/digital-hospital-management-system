<?php

use App\Models\Bed;
use App\Models\BedAllotment;
use App\Models\BedGroup;
use App\Models\BedType;
use App\Models\Floor;
use App\Models\IpdAdmission;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\User;
use App\Modules\Ipd\Services\IpdAdmissionService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');
    $this->actingAs($admin, 'staff');
});

function makeIpdDoctor(): Staff
{
    $u = User::factory()->create();

    return Staff::create(['user_id' => $u->id, 'employee_no' => 'EMP'.rand(10000, 99999), 'name' => 'Dr IPD', 'email' => $u->email, 'is_doctor' => true, 'is_active' => true]);
}

function makeBed(string $name = 'Bed-1', string $status = 'available'): Bed
{
    $floor = Floor::create(['name' => 'Floor '.rand(1, 9999), 'code' => 'F'.rand(100, 999), 'is_active' => true]);
    $type = BedType::create(['name' => 'Type '.rand(1, 9999), 'is_active' => true]);
    $group = BedGroup::create(['name' => 'Ward '.rand(1, 9999), 'floor_id' => $floor->id, 'bed_type_id' => $type->id, 'is_active' => true]);

    return Bed::create(['name' => $name.'-'.rand(1, 9999), 'bed_group_id' => $group->id, 'bed_type_id' => $type->id, 'daily_charge' => 1000, 'status' => $status, 'is_active' => true]);
}

test('ipd admit creates admission case and occupies bed', function () {
    $doctor = makeIpdDoctor();
    $patient = Patient::factory()->create();
    $bed = makeBed();

    $admission = app(IpdAdmissionService::class)->admit([
        'patient_id' => $patient->id,
        'doctor_id' => $doctor->id,
        'bed_id' => $bed->id,
        'admission_reason' => 'Observation',
        'admission_at' => now(),
    ]);

    expect($admission->ipd_no)->toStartWith('IPD')
        ->and($admission->status)->toBe('admitted')
        ->and($admission->case_reference_id)->not->toBeNull();
    expect($bed->fresh()->status)->toBe('occupied');
    expect(BedAllotment::where('ipd_admission_id', $admission->id)->where('is_active', true)->count())->toBe(1);
});

test('bed transfer closes old allotment and occupies new bed', function () {
    $doctor = makeIpdDoctor();
    $patient = Patient::factory()->create();
    $bed1 = makeBed('B1');
    $bed2 = makeBed('B2');
    $svc = app(IpdAdmissionService::class);
    $admission = $svc->admit(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'bed_id' => $bed1->id]);

    $svc->transferBed($admission, $bed2->id, now()->addHour(), 'Shift to ICU');

    expect($bed1->fresh()->status)->toBe('available');
    expect($bed2->fresh()->status)->toBe('occupied');
    $allotments = BedAllotment::where('ipd_admission_id', $admission->id)->orderBy('id')->get();
    expect($allotments)->toHaveCount(2);
    expect($allotments[0]->is_active)->toBeFalse()->and($allotments[0]->allotted_to)->not->toBeNull();
    expect($allotments[1]->is_active)->toBeTrue()->and($allotments[1]->bed_id)->toBe($bed2->id);
});

test('occupied bed cannot be double allotted', function () {
    $doctor = makeIpdDoctor();
    $p1 = Patient::factory()->create();
    $p2 = Patient::factory()->create();
    $bed = makeBed('B1');
    $svc = app(IpdAdmissionService::class);
    $svc->admit(['patient_id' => $p1->id, 'doctor_id' => $doctor->id, 'bed_id' => $bed->id]);

    expect(fn () => $svc->admit(['patient_id' => $p2->id, 'doctor_id' => $doctor->id, 'bed_id' => $bed->id]))
        ->toThrow(ValidationException::class);
});

test('discharge releases bed and closes case', function () {
    $doctor = makeIpdDoctor();
    $patient = Patient::factory()->create();
    $bed = makeBed('B1');
    $svc = app(IpdAdmissionService::class);
    $admission = $svc->admit(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'bed_id' => $bed->id]);

    $svc->discharge($admission, ['discharge_at' => now()->addDay(), 'discharge_summary' => 'Recovered']);

    $admission->refresh()->load('caseReference', 'currentBedAllotment');
    expect($admission->status)->toBe(IpdAdmission::STATUS_DISCHARGED);
    expect($admission->discharge_at)->not->toBeNull();
    expect($bed->fresh()->status)->toBe('available');
    expect($admission->caseReference->closed_at)->not->toBeNull();
    expect($admission->currentBedAllotment)->toBeNull();
});

test('deceased or inactive patient cannot be admitted', function () {
    $doctor = makeIpdDoctor();
    $dead = Patient::factory()->create(['is_dead' => true, 'is_active' => false]);
    $bed = makeBed('B1');
    expect(fn () => app(IpdAdmissionService::class)->admit(['patient_id' => $dead->id, 'doctor_id' => $doctor->id, 'bed_id' => $bed->id]))
        ->toThrow(ValidationException::class);
});

test('patient with active admission cannot be admitted again', function () {
    $doctor = makeIpdDoctor();
    $patient = Patient::factory()->create();
    $bed1 = makeBed('B1');
    $bed2 = makeBed('B2');
    $svc = app(IpdAdmissionService::class);
    $svc->admit(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'bed_id' => $bed1->id]);

    expect(fn () => $svc->admit(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'bed_id' => $bed2->id]))
        ->toThrow(ValidationException::class);
});

test('transfer and discharge reject invalid admission state', function () {
    $doctor = makeIpdDoctor();
    $patient = Patient::factory()->create();
    $bed1 = makeBed('B1');
    $bed2 = makeBed('B2');
    $svc = app(IpdAdmissionService::class);
    $admission = $svc->admit(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'bed_id' => $bed1->id]);
    $svc->discharge($admission, ['discharge_at' => now()->addDay()]);

    expect(fn () => $svc->transferBed($admission->fresh(), $bed2->id))->toThrow(ValidationException::class);
    expect(fn () => $svc->discharge($admission->fresh(), ['discharge_at' => now()->addDays(2)]))->toThrow(ValidationException::class);
});

test('discharge does not close shared ipd case while another admission is active', function () {
    $doctor = makeIpdDoctor();
    $patient = Patient::factory()->create();
    $bed1 = makeBed('B1');
    $bed2 = makeBed('B2');
    $svc = app(IpdAdmissionService::class);
    $a1 = $svc->admit(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'bed_id' => $bed1->id]);
    $svc->discharge($a1, ['discharge_at' => now()->addDay()]);

    // second admission reuses same open IPD case only if still open; discharge closed it, so create new scenario:
    $patient2 = Patient::factory()->create();
    $b1 = makeBed('C1');
    $b2 = makeBed('C2');
    $first = $svc->admit(['patient_id' => $patient2->id, 'doctor_id' => $doctor->id, 'bed_id' => $b1->id]);
    $caseId = $first->case_reference_id;
    // manually create second active admission sharing same case (edge case) to verify safety
    $second = IpdAdmission::create([
        'ipd_no' => 'IPDTEST0001', 'patient_id' => $patient2->id, 'case_reference_id' => $caseId, 'doctor_id' => $doctor->id,
        'admission_at' => now(), 'status' => IpdAdmission::STATUS_ADMITTED,
    ]);
    BedAllotment::create(['ipd_admission_id' => $second->id, 'bed_id' => $b2->id, 'patient_id' => $patient2->id, 'allotted_from' => now(), 'is_active' => true]);
    $b2->update(['status' => 'occupied']);

    $svc->discharge($first->fresh(), ['discharge_at' => now()->addHours(2)]);
    expect($first->fresh()->caseReference->closed_at)->toBeNull();
});

test('manual bed master update cannot free occupied bed or fake occupancy', function () {
    $doctor = makeIpdDoctor();
    $patient = Patient::factory()->create();
    $bed = makeBed('B1');
    $freeBed = makeBed('B2');
    app(IpdAdmissionService::class)->admit(['patient_id' => $patient->id, 'doctor_id' => $doctor->id, 'bed_id' => $bed->id]);

    $this->put(route('masters.beds.update', $bed->id), [
        'name' => $bed->name,
        'bed_group_id' => $bed->bed_group_id,
        'bed_type_id' => $bed->bed_type_id,
        'daily_charge' => $bed->daily_charge,
        'status' => 'available',
        'is_active' => 1,
    ])->assertSessionHasErrors('status');

    $this->put(route('masters.beds.update', $freeBed->id), [
        'name' => $freeBed->name,
        'bed_group_id' => $freeBed->bed_group_id,
        'bed_type_id' => $freeBed->bed_type_id,
        'daily_charge' => $freeBed->daily_charge,
        'status' => 'occupied',
        'is_active' => 1,
    ])->assertSessionHasErrors('status');

    $this->post(route('masters.beds.store'), [
        'name' => 'ManualOccupied',
        'bed_group_id' => $freeBed->bed_group_id,
        'bed_type_id' => $freeBed->bed_type_id,
        'daily_charge' => 100,
        'status' => 'occupied',
        'is_active' => 1,
    ])->assertSessionHasErrors('status');
});

test('phase 4 routes require permission', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'staff');
    $this->get('/ipd/admissions')->assertForbidden();
    $this->get('/beds/status')->assertForbidden();
    $this->post('/ipd/admissions')->assertForbidden();
});

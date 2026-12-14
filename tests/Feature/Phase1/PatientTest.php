<?php

use App\Models\Patient;
use App\Models\User;
use App\Modules\Patient\Services\PatientService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');
    $this->actingAs($admin, 'staff');
});

test('patient service creates patient with generated no and codes and duplicate check allows override', function () {
    $service = app(PatientService::class);

    $patient = $service->create([
        'name' => 'John Doe',
        'phone' => '01711111111',
        'dob' => '1990-01-01',
        'gender' => 'male',
    ]);

    expect($patient->patient_no)->toStartWith('PAT')
        ->and($patient->qr_code_path)->not->toBeNull()
        ->and($patient->barcode_path)->not->toBeNull();

    expect(fn () => $service->create([
        'name' => 'John Doe',
        'phone' => '01711111111',
        'dob' => '1990-01-01',
    ]))->toThrow(ValidationException::class);

    $duplicate = $service->create([
        'name' => 'John Doe',
        'phone' => '01711111111',
        'dob' => '1990-01-01',
    ], true);

    expect($duplicate->id)->not->toBe($patient->id)
        ->and($duplicate->patient_no)->not->toBe($patient->patient_no);
});

test('patient profile view id card and download are audited', function () {
    $patient = Patient::factory()->create();

    $this->get('/patients/'.$patient->id)->assertOk();
    $this->get('/patients/'.$patient->id.'/id-card')->assertOk();
    $this->get('/patients/'.$patient->id.'/id-card/download')->assertOk();

    $this->assertDatabaseHas('patient_record_access_logs', [
        'patient_id' => $patient->id,
        'action' => 'viewed',
    ]);
    $this->assertDatabaseHas('patient_record_access_logs', [
        'patient_id' => $patient->id,
        'action' => 'printed',
    ]);
    $this->assertDatabaseHas('patient_record_access_logs', [
        'patient_id' => $patient->id,
        'action' => 'downloaded',
    ]);
});

test('patient can be disabled soft deleted and marked deceased', function () {
    $patient = Patient::factory()->create(['is_active' => true, 'is_dead' => false]);

    $this->patch('/patients/'.$patient->id.'/toggle-active')->assertRedirect();
    expect($patient->fresh()->is_active)->toBeFalse();

    $this->patch('/patients/'.$patient->id.'/mark-deceased')->assertRedirect();
    $p = $patient->fresh();
    expect($p->is_dead)->toBeTrue()
        ->and($p->is_active)->toBeFalse()
        ->and($p->canReceiveClinicalServices())->toBeFalse();

    $this->delete('/patients/'.$patient->id)->assertRedirect('/patients');
    $this->assertSoftDeleted('patients', ['id' => $patient->id]);
});

test('patient import validates and imports sample csv', function () {
    $csv = "name,guardian_name,gender,dob,phone,email,address,blood_group\n";
    $csv .= "Rahim Uddin,Karim,male,1985-04-10,01710000001,rahim@example.test,Dhaka,O+\n";
    $csv .= ",Missing,female,1990-01-01,0171,,,\n";
    $file = UploadedFile::fake()->createWithContent('patients.csv', $csv);

    $this->post('/patients/import', ['file' => $file])->assertRedirect();
    $this->assertDatabaseHas('patients', ['name' => 'Rahim Uddin', 'phone' => '01710000001']);
    expect(Patient::where('phone', '0171')->count())->toBe(0);

    $bad = UploadedFile::fake()->createWithContent('patients.csv', "foo,bar\n1,2\n");
    $this->post('/patients/import', ['file' => $bad])->assertSessionHasErrors('file');
});

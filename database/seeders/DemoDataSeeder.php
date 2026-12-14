<?php

namespace Database\Seeders;

use App\Models\Bed;
use App\Models\BedGroup;
use App\Models\BedType;
use App\Models\Charge;
use App\Models\ChargeCategory;
use App\Models\Department;
use App\Models\Designation;
use App\Models\Floor;
use App\Models\Patient;
use App\Models\Specialization;
use App\Models\Staff;
use App\Models\TpaOrganization;
use App\Models\User;
use App\Support\QrBarcodeService;
use App\Support\SequenceGenerator;
use Illuminate\Database\Seeder;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(DemoUsersSeeder::class);

        $departments = collect([
            ['name' => 'General Medicine', 'code' => 'GEN'],
            ['name' => 'Surgery', 'code' => 'SUR'],
            ['name' => 'Pediatrics', 'code' => 'PED'],
        ])->map(fn ($d) => Department::firstOrCreate(['code' => $d['code']], $d + ['is_active' => true]));

        $designations = collect(['Doctor', 'Nurse', 'Receptionist', 'Accountant', 'Lab Technician'])
            ->map(fn ($name) => Designation::firstOrCreate(['name' => $name], ['is_active' => true]));

        $specializations = collect(['General Physician', 'Surgeon', 'Pediatrician'])
            ->map(fn ($name) => Specialization::firstOrCreate(['name' => $name], ['is_active' => true]));

        // ensure demo doctor/nurse/receptionist staff exist with richer data
        $this->ensureStaff('doctor@hms.test', 'Dr. Demo Doctor', ['Doctor'], $departments[0]->id, $designations[0]->id, $specializations[0]->id, true, 800);
        $this->ensureStaff('nurse@hms.test', 'Demo Nurse', ['Nurse'], $departments[0]->id, $designations[1]->id, null, false, 0);
        $this->ensureStaff('receptionist@hms.test', 'Demo Receptionist', ['Receptionist'], $departments[0]->id, $designations[2]->id, null, false, 0);

        $tpas = collect([
            ['name' => 'Green Life TPA', 'code' => 'GLTPA', 'phone' => '01720000001'],
            ['name' => 'Health Shield TPA', 'code' => 'HSTPA', 'phone' => '01720000002'],
        ])->map(fn ($t) => TpaOrganization::firstOrCreate(['code' => $t['code']], $t + ['is_active' => true]));

        $floor = Floor::firstOrCreate(['code' => 'F1'], ['name' => 'First Floor', 'is_active' => true]);
        $bedTypeGeneral = BedType::firstOrCreate(['name' => 'General'], ['is_active' => true]);
        $bedTypeCabin = BedType::firstOrCreate(['name' => 'Cabin'], ['is_active' => true]);
        $ward = BedGroup::firstOrCreate(['name' => 'General Ward A'], ['floor_id' => $floor->id, 'bed_type_id' => $bedTypeGeneral->id, 'is_active' => true]);
        $cabin = BedGroup::firstOrCreate(['name' => 'Cabin Block'], ['floor_id' => $floor->id, 'bed_type_id' => $bedTypeCabin->id, 'is_active' => true]);

        foreach (range(1, 6) as $i) {
            Bed::firstOrCreate(['name' => 'G-'.$i], ['bed_group_id' => $ward->id, 'bed_type_id' => $bedTypeGeneral->id, 'daily_charge' => 1500, 'status' => 'active', 'is_active' => true]);
        }
        foreach (range(1, 3) as $i) {
            Bed::firstOrCreate(['name' => 'C-'.$i], ['bed_group_id' => $cabin->id, 'bed_type_id' => $bedTypeCabin->id, 'daily_charge' => 3500, 'status' => 'active', 'is_active' => true]);
        }

        $cat = ChargeCategory::firstOrCreate(['name' => 'Consultation'], ['type' => 'opd', 'is_active' => true]);
        Charge::firstOrCreate(['name' => 'OPD Consultation'], ['charge_category_id' => $cat->id, 'code' => 'OPD-CONS', 'standard_charge' => 800, 'tax_percent' => 0, 'tpa_charge' => 700, 'is_active' => true]);
        Charge::firstOrCreate(['name' => 'Follow-up Consultation'], ['charge_category_id' => $cat->id, 'code' => 'OPD-FUP', 'standard_charge' => 500, 'tax_percent' => 0, 'tpa_charge' => 400, 'is_active' => true]);

        $seq = app(SequenceGenerator::class);
        $codes = app(QrBarcodeService::class);
        for ($i = 1; $i <= 30; $i++) {
            $phone = '0171000'.str_pad((string) $i, 4, '0', STR_PAD_LEFT);
            $patient = Patient::firstOrCreate(
                ['phone' => $phone, 'name' => 'Demo Patient '.$i],
                [
                    'patient_no' => $seq->next('PAT'),
                    'gender' => $i % 2 === 0 ? 'female' : 'male',
                    'dob' => now()->subYears(20 + ($i % 30))->toDateString(),
                    'blood_group' => ['A+', 'B+', 'O+', 'AB+'][$i % 4],
                    'address' => 'Demo Address '.$i,
                    'tpa_organization_id' => $i % 3 === 0 ? $tpas[0]->id : ($i % 5 === 0 ? $tpas[1]->id : null),
                    'is_active' => true,
                    'is_dead' => false,
                ]
            );
            if (! $patient->qr_code_path || ! $patient->barcode_path) {
                $patient->update($codes->generatePatientCodes($patient->patient_no));
            }
        }
    }

    private function ensureStaff(string $email, string $name, array $roles, ?int $deptId, ?int $desigId, ?int $specId, bool $isDoctor, float $fee): void
    {
        $user = User::query()->where('email', $email)->first();
        if (! $user) {
            return;
        }
        $user->syncRoles($roles);
        $staff = Staff::query()->firstOrCreate(
            ['user_id' => $user->id],
            [
                'employee_no' => app(SequenceGenerator::class)->next('EMP'),
                'name' => $name,
                'email' => $email,
                'is_active' => true,
                'is_doctor' => $isDoctor,
                'consultation_fee' => $fee,
                'department_id' => $deptId,
                'designation_id' => $desigId,
                'specialization_id' => $specId,
                'joined_on' => now()->toDateString(),
            ]
        );
        $staff->update([
            'name' => $name,
            'email' => $email,
            'department_id' => $deptId,
            'designation_id' => $desigId,
            'specialization_id' => $specId,
            'is_doctor' => $isDoctor,
            'consultation_fee' => $fee,
            'is_active' => true,
        ]);
    }
}

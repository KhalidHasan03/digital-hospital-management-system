<?php

namespace Database\Seeders;

use App\Models\Bed;
use App\Models\IpdAdmission;
use App\Models\Patient;
use App\Models\Staff;
use App\Modules\Ipd\Services\IpdAdmissionService;
use Illuminate\Database\Seeder;

class DemoPhase4Seeder extends Seeder
{
    public function run(): void
    {
        $doctor = Staff::query()->where('is_doctor', true)->where('is_active', true)->first();
        $patients = Patient::query()->where('is_active', true)->where('is_dead', false)->take(3)->get();
        $beds = Bed::query()->where('is_active', true)->orderBy('id')->take(3)->get();
        if (! $doctor || $patients->count() < 2 || $beds->count() < 2) {
            return;
        }

        $svc = app(IpdAdmissionService::class);
        $existing = IpdAdmission::query()->count();
        if ($existing > 0) {
            return;
        }

        // admitted patient
        $admission = $svc->admit([
            'patient_id' => $patients[0]->id,
            'doctor_id' => $doctor->id,
            'bed_id' => $beds[0]->id,
            'admission_type' => 'planned',
            'admission_reason' => 'Observation',
            'diagnosis' => 'Dehydration',
        ]);

        // transfer to show allotment history
        if ($beds->count() >= 2) {
            $svc->transferBed($admission, $beds[1]->id, now()->addHours(2), 'Moved for monitoring');
        }

        // discharged patient
        $admission2 = $svc->admit([
            'patient_id' => $patients[1]->id,
            'doctor_id' => $doctor->id,
            'bed_id' => $beds[2]->id ?? $beds[0]->id,
            'admission_type' => 'emergency',
            'admission_reason' => 'Fever',
        ]);
        $svc->discharge($admission2, ['discharge_at' => now()->addDay(), 'discharge_summary' => 'Recovered']);
    }
}

<?php

namespace App\Modules\Opd\Services;

use App\Models\OpdCheckup;
use App\Models\OpdVisit;
use App\Models\Prescription;
use App\Support\PatientRecordAudit;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OpdClinicalService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly PatientRecordAudit $audit,
    ) {}

    public function saveCheckup(OpdVisit $visit, array $data): OpdCheckup
    {
        return DB::transaction(function () use ($visit, $data) {
            $checkup = OpdCheckup::create([
                'branch_id' => $visit->branch_id,
                'opd_visit_id' => $visit->id,
                'case_reference_id' => $visit->case_reference_id,
                'patient_id' => $visit->patient_id,
                'doctor_id' => $visit->doctor_id,
                'checkup_no' => $this->sequences->next('CHK'),
                'height_cm' => $data['height_cm'] ?? null,
                'weight_kg' => $data['weight_kg'] ?? null,
                'bp' => $data['bp'] ?? null,
                'pulse' => $data['pulse'] ?? null,
                'temperature' => $data['temperature'] ?? null,
                'symptoms' => $data['symptoms'] ?? null,
                'findings' => $data['findings'] ?? null,
                'advice' => $data['advice'] ?? null,
                'next_visit_date' => $data['next_visit_date'] ?? null,
                'created_by' => Auth::id(),
            ]);

            return $checkup;
        });
    }

    public function savePrescription(OpdVisit $visit, array $data): Prescription
    {
        return DB::transaction(function () use ($visit, $data) {
            $prescription = Prescription::create([
                'branch_id' => $visit->branch_id,
                'opd_visit_id' => $visit->id,
                'case_reference_id' => $visit->case_reference_id,
                'patient_id' => $visit->patient_id,
                'doctor_id' => $visit->doctor_id,
                'prescription_no' => $this->sequences->next('RX'),
                'prescription_date' => $data['prescription_date'] ?? now()->toDateString(),
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach (($data['items'] ?? []) as $item) {
                if (empty($item['medicine_name'])) {
                    continue;
                }
                $prescription->items()->create([
                    'medicine_id' => $item['medicine_id'] ?? null,
                    'medicine_name' => $item['medicine_name'],
                    'dose' => $item['dose'] ?? null,
                    'frequency' => $item['frequency'] ?? null,
                    'duration' => $item['duration'] ?? null,
                    'instruction' => $item['instruction'] ?? null,
                ]);
            }

            if ($prescription->items()->count() === 0) {
                throw ValidationException::withMessages(['items' => 'At least one prescription item is required.']);
            }

            return $prescription->load('items');
        });
    }

    public function auditView(int $patientId, string $page): void
    {
        $this->audit->log($patientId, 'viewed', ['page' => $page]);
    }

    public function auditPrint(int $patientId, string $page): void
    {
        $this->audit->log($patientId, 'printed', ['page' => $page]);
    }
}

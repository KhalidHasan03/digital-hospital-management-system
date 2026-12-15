<?php

namespace App\Modules\Vital\Services;

use App\Models\BirthRecord;
use App\Models\DeathRecord;
use App\Models\Patient;
use App\Support\PatientRecordAudit;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CertificateService
{
    public function __construct(private readonly SequenceGenerator $sequences, private readonly PatientRecordAudit $audit) {}

    public function createBirth(array $data): BirthRecord
    {
        return DB::transaction(function () use ($data) {
            $certificateNo = $this->sequences->next('BIRTH');
            $record = BirthRecord::create([
                'branch_id' => $data['branch_id'] ?? null,
                'certificate_no' => $certificateNo,
                'child_name' => $data['child_name'],
                'gender' => $data['gender'] ?? null,
                'birth_at' => $data['birth_at'] ?? now(),
                'place' => $data['place'] ?? null,
                'mother_patient_id' => $data['mother_patient_id'] ?? null,
                'father_name' => $data['father_name'] ?? null,
                'doctor_id' => $data['doctor_id'] ?? null,
                'weight_kg' => $data['weight_kg'] ?? null,
                'note' => $data['note'] ?? null,
                'created_by' => Auth::id(),
            ]);
            if ($record->mother_patient_id) {
                $this->audit->log($record->mother_patient_id, 'birth_certificate_created', ['certificate_no' => $certificateNo]);
            }

            return $record;
        });
    }

    public function createDeath(array $data): DeathRecord
    {
        return DB::transaction(function () use ($data) {
            $patient = Patient::query()->lockForUpdate()->findOrFail($data['patient_id']);
            $certificateNo = $this->sequences->next('DEATH');
            $record = DeathRecord::create([
                'branch_id' => $data['branch_id'] ?? null,
                'certificate_no' => $certificateNo,
                'patient_id' => $patient->id,
                'death_at' => $data['death_at'] ?? now(),
                'place' => $data['place'] ?? null,
                'cause' => $data['cause'] ?? null,
                'doctor_id' => $data['doctor_id'] ?? null,
                'note' => $data['note'] ?? null,
                'created_by' => Auth::id(),
            ]);
            $patient->update(['is_dead' => true, 'is_active' => false]);
            $this->audit->log($patient->id, 'death_certificate_created', ['certificate_no' => $certificateNo]);

            return $record;
        });
    }

    public function assertAlive(int $patientId): void
    {
        $patient = Patient::query()->findOrFail($patientId);
        if (! $patient->canReceiveClinicalServices()) {
            throw ValidationException::withMessages(['patient_id' => 'Inactive, deceased, or deleted patient cannot receive services.']);
        }
    }
}

<?php

namespace App\Modules\Vital\Services;

use App\Models\BirthRecord;
use App\Models\DeathRecord;
use App\Models\Patient;
use App\Models\Staff;
use App\Support\BranchContext;
use App\Support\PatientRecordAudit;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CertificateService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly PatientRecordAudit $audit,
        private readonly BranchContext $branchContext,
    ) {}

    public function createBirth(array $data): BirthRecord
    {
        return DB::transaction(function () use ($data) {
            $branchId = $this->requireBranchContext();
            $mother = $this->resolvePatient($data['mother_patient_id'] ?? null, $branchId, 'mother_patient_id');
            $doctor = $this->resolveDoctor($data['doctor_id'] ?? null, $branchId);
            $certificateNo = $this->sequences->next('BIRTH');
            $record = BirthRecord::create([
                'branch_id' => $branchId,
                'certificate_no' => $certificateNo,
                'child_name' => $data['child_name'],
                'gender' => $data['gender'] ?? null,
                'birth_at' => $data['birth_at'] ?? now(),
                'place' => $data['place'] ?? null,
                'mother_patient_id' => $mother?->id,
                'father_name' => $data['father_name'] ?? null,
                'doctor_id' => $doctor?->id,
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
            $branchId = $this->requireBranchContext();
            $patient = $this->resolvePatient((int) $data['patient_id'], $branchId, 'patient_id', true);
            $doctor = $this->resolveDoctor($data['doctor_id'] ?? null, $branchId);
            $certificateNo = $this->sequences->next('DEATH');
            $record = DeathRecord::create([
                'branch_id' => $branchId,
                'certificate_no' => $certificateNo,
                'patient_id' => $patient->id,
                'death_at' => $data['death_at'] ?? now(),
                'place' => $data['place'] ?? null,
                'cause' => $data['cause'] ?? null,
                'doctor_id' => $doctor?->id,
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
        $branchId = $this->branchContext->id();
        $patient = Patient::query()->findOrFail($patientId);
        if ($branchId && ! $patient->hasBranchAccess($branchId)) {
            throw ValidationException::withMessages(['patient_id' => 'Patient is not accessible from the active branch.']);
        }
        if (! $patient->canReceiveClinicalServices()) {
            throw ValidationException::withMessages(['patient_id' => 'Inactive, deceased, or deleted patient cannot receive services.']);
        }
    }

    private function resolvePatient(mixed $patientId, ?int $branchId, string $field, bool $required = false): ?Patient
    {
        if (! $patientId) {
            if ($required) {
                throw ValidationException::withMessages([$field => 'Patient is required.']);
            }

            return null;
        }

        $patient = Patient::query()->lockForUpdate()->find((int) $patientId);
        if (! $patient || ($branchId && ! $patient->hasBranchAccess($branchId)) || (! $branchId && $this->branchContext->hasAnyActiveBranches())) {
            throw ValidationException::withMessages([$field => 'Patient is not accessible from the active branch.']);
        }
        if (! $patient->canReceiveClinicalServices() && $field === 'patient_id') {
            throw ValidationException::withMessages([$field => 'Inactive, deceased, or deleted patient cannot receive services.']);
        }

        return $patient;
    }

    private function resolveDoctor(mixed $doctorId, ?int $branchId): ?Staff
    {
        if (! $doctorId) {
            return null;
        }

        $doctor = Staff::query()
            ->whereKey((int) $doctorId)
            ->where('is_active', true)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId), fn ($q) => $this->branchContext->hasAnyActiveBranches() ? $q->whereRaw('1 = 0') : $q)
            ->first();

        if (! $doctor) {
            throw ValidationException::withMessages(['doctor_id' => 'Selected doctor is invalid for the active branch.']);
        }

        return $doctor;
    }

    private function requireBranchContext(): ?int
    {
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            throw ValidationException::withMessages(['branch_id' => 'Active branch context is required.']);
        }

        return $branchId;
    }
}

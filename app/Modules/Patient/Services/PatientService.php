<?php

namespace App\Modules\Patient\Services;

use App\Models\Patient;
use App\Models\PatientBranchAccess;
use App\Support\BranchContext;
use App\Support\PatientRecordAudit;
use App\Support\QrBarcodeService;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PatientService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly QrBarcodeService $codes,
        private readonly BranchContext $branchContext,
        private readonly PatientRecordAudit $audit,
    ) {}

    public function create(array $data, bool $allowDuplicate = false): Patient
    {
        $this->ensureNotDuplicate($data, null, $allowDuplicate);

        return DB::transaction(function () use ($data) {
            $data['patient_no'] = $data['patient_no'] ?? $this->sequences->next('PAT');
            $data['is_active'] = $data['is_active'] ?? true;
            $data['is_dead'] = $data['is_dead'] ?? false;
            $data['branch_id'] = $this->branchContext->id() ?: ($data['branch_id'] ?? null);

            $patient = Patient::create($data);
            $paths = $this->codes->generatePatientCodes($patient->patient_no);
            $patient->update($paths);

            $this->grantBranchAccess($patient, $this->branchContext->id(), 'origin');

            return $patient->fresh(['branchAccesses']);
        });
    }

    public function update(Patient $patient, array $data, bool $allowDuplicate = false): Patient
    {
        $this->ensureNotDuplicate($data, $patient->id, $allowDuplicate);
        unset($data['branch_id'], $data['patient_no']);
        $patient->update($data);

        return $patient->fresh();
    }

    public function grantBranchAccess(Patient $patient, ?int $branchId, string $source = 'manual'): ?PatientBranchAccess
    {
        if (! $branchId) {
            return null;
        }

        $access = PatientBranchAccess::query()->firstOrCreate(
            ['patient_id' => $patient->id, 'branch_id' => $branchId],
            [
                'access_type' => 'granted',
                'granted_by' => auth('staff')->id(),
                'granted_at' => now(),
                'meta' => ['source' => $source],
            ]
        );

        if ($access->wasRecentlyCreated) {
            $this->audit->log($patient->id, 'branch_access_granted', [
                'target_branch_id' => $branchId,
                'source' => $source,
            ]);
        }

        return $access;
    }

    public function ensureNotDuplicate(array $data, ?int $ignoreId = null, bool $allowDuplicate = false): void
    {
        $name = trim((string) ($data['name'] ?? ''));
        $phone = trim((string) ($data['phone'] ?? ''));
        $dob = $data['dob'] ?? null;

        if ($name === '' || $phone === '' || ! $dob) {
            return;
        }

        $query = Patient::query()
            ->where('name', $name)
            ->where('phone', $phone)
            ->whereDate('dob', $dob);

        if ($ignoreId) {
            $query->where('id', '!=', $ignoreId);
        }

        $existing = $query->first();
        if ($existing && ! $allowDuplicate) {
            throw ValidationException::withMessages([
                'name' => 'A patient with the same name, phone, and date of birth already exists ('.$existing->patient_no.'). Check "Allow duplicate" to save anyway.',
                'duplicate_patient_id' => (string) $existing->id,
            ]);
        }
    }
}

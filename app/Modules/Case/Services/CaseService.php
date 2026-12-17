<?php

namespace App\Modules\Case\Services;

use App\Models\CaseReference;
use App\Support\BranchContext;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CaseService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly BranchContext $branchContext,
    ) {}

    public function openOrReuse(int $patientId, string $type = 'opd', ?int $caseId = null): CaseReference
    {
        return DB::transaction(function () use ($patientId, $type, $caseId) {
            $branchId = $this->branchContext->id();

            if ($caseId) {
                $case = CaseReference::query()->lockForUpdate()->findOrFail($caseId);
                if ($case->patient_id !== $patientId) {
                    throw ValidationException::withMessages(['case_reference_id' => 'Selected case is invalid for this patient.']);
                }
                if ($branchId && $case->branch_id && (int) $case->branch_id !== (int) $branchId) {
                    throw ValidationException::withMessages(['case_reference_id' => 'Selected case is invalid for the active branch.']);
                }
                if ($case->closed_at) {
                    return $this->createCase($patientId, $type);
                }

                return $case;
            }

            $existing = CaseReference::query()
                ->where('patient_id', $patientId)
                ->where('type', $type)
                ->whereNull('closed_at')
                ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
                ->lockForUpdate()
                ->latest('id')
                ->first();

            if ($existing) {
                return $existing;
            }

            return $this->createCase($patientId, $type);
        });
    }

    public function createCase(int $patientId, string $type = 'opd'): CaseReference
    {
        return CaseReference::create([
            'branch_id' => $this->branchContext->id(),
            'case_no' => $this->sequences->next('CASE'),
            'patient_id' => $patientId,
            'type' => $type,
            'opened_at' => now(),
        ]);
    }

    public function openCasesForPatient(int $patientId)
    {
        $branchId = $this->branchContext->id();

        return CaseReference::query()
            ->where('patient_id', $patientId)
            ->whereNull('closed_at')
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->orderByDesc('id')
            ->get();
    }
}

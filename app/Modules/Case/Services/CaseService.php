<?php

namespace App\Modules\Case\Services;

use App\Models\CaseReference;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class CaseService
{
    public function __construct(private readonly SequenceGenerator $sequences) {}

    public function openOrReuse(int $patientId, string $type = 'opd', ?int $caseId = null): CaseReference
    {
        return DB::transaction(function () use ($patientId, $type, $caseId) {
            if ($caseId) {
                $case = CaseReference::query()->lockForUpdate()->findOrFail($caseId);
                if ($case->patient_id !== $patientId) {
                    throw new InvalidArgumentException('Selected case does not belong to this patient.');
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
            'case_no' => $this->sequences->next('CASE'),
            'patient_id' => $patientId,
            'type' => $type,
            'opened_at' => now(),
        ]);
    }

    public function openCasesForPatient(int $patientId)
    {
        return CaseReference::query()
            ->where('patient_id', $patientId)
            ->whereNull('closed_at')
            ->orderByDesc('id')
            ->get();
    }
}

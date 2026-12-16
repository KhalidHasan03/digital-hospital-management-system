<?php

namespace App\Support;

use App\Models\PatientRecordAccessLog;
use Illuminate\Support\Facades\Auth;

class PatientRecordAudit
{
    public function __construct(private ?BranchContext $branchContext = null) {}

    public function log(int $patientId, string $action, array $meta = []): void
    {
        $branchId = $this->branchContext?->id();

        PatientRecordAccessLog::create([
            'patient_id' => $patientId,
            'branch_id' => $branchId,
            'user_id' => Auth::id(),
            'action' => $action,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 1000),
            'meta' => $meta ?: null,
            'accessed_at' => now(),
        ]);
    }
}

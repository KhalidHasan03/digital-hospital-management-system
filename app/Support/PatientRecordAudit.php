<?php

namespace App\Support;

use App\Models\PatientRecordAccessLog;
use Illuminate\Support\Facades\Auth;

class PatientRecordAudit
{
    public function log(int $patientId, string $action, array $meta = []): void
    {
        PatientRecordAccessLog::create([
            'patient_id' => $patientId,
            'user_id' => Auth::id(),
            'action' => $action,
            'ip_address' => request()->ip(),
            'user_agent' => substr((string) request()->userAgent(), 0, 1000),
            'meta' => $meta ?: null,
            'accessed_at' => now(),
        ]);
    }
}

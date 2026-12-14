<?php

namespace App\Modules\Opd\Services;

use App\Models\Appointment;
use App\Models\OpdVisit;
use App\Models\Patient;
use App\Modules\Case\Services\CaseService;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OpdService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly CaseService $cases,
    ) {}

    public function create(array $data): OpdVisit
    {
        return DB::transaction(function () use ($data) {
            $patient = Patient::query()->findOrFail($data['patient_id']);
            if (! $patient->canReceiveClinicalServices()) {
                throw ValidationException::withMessages(['patient_id' => 'Patient is inactive, deceased, or deleted and cannot be registered for OPD.']);
            }

            $appointment = null;
            if (! empty($data['appointment_id'])) {
                $appointment = Appointment::query()->lockForUpdate()->findOrFail($data['appointment_id']);
            }

            $caseId = $data['case_reference_id'] ?? $appointment?->case_reference_id;
            $case = $this->cases->openOrReuse($patient->id, 'opd', $caseId ? (int) $caseId : null);

            $visit = OpdVisit::create([
                'branch_id' => $data['branch_id'] ?? null,
                'opd_no' => $this->sequences->next('OPD'),
                'appointment_id' => $appointment?->id,
                'case_reference_id' => $case->id,
                'patient_id' => $patient->id,
                'doctor_id' => $data['doctor_id'],
                'visit_at' => $data['visit_at'] ?? now(),
                'status' => $data['status'] ?? 'registered',
                'visit_type' => $data['visit_type'] ?? 'opd',
                'consultation_fee' => $data['consultation_fee'] ?? 0,
                'symptoms' => $data['symptoms'] ?? null,
                'notes' => $data['notes'] ?? null,
                'invoice_id' => $data['invoice_id'] ?? null,
                'created_by' => Auth::id(),
            ]);

            if ($appointment) {
                $appointment->update([
                    'status' => $appointment->canTransitionTo(Appointment::STATUS_CHECKED_IN) ? Appointment::STATUS_CHECKED_IN : $appointment->status,
                    'case_reference_id' => $appointment->case_reference_id ?: $case->id,
                ]);
            }

            return $visit->fresh(['patient', 'doctor', 'appointment', 'invoice', 'caseReference']);
        });
    }
}

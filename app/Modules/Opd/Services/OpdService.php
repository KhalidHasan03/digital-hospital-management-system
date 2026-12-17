<?php

namespace App\Modules\Opd\Services;

use App\Models\Appointment;
use App\Models\OpdVisit;
use App\Models\Patient;
use App\Models\Staff;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Case\Services\CaseService;
use App\Modules\Dashboard\Services\DashboardService;
use App\Support\BranchContext;
use App\Support\SequenceGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OpdService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly InvoiceService $invoices,
        private readonly CaseService $cases,
        private readonly BranchContext $branchContext,
    ) {}

    public function create(array $data): OpdVisit
    {
        return DB::transaction(function () use ($data) {
            $patient = Patient::query()->findOrFail($data['patient_id']);
            if (! $patient->canReceiveClinicalServices()) {
                throw ValidationException::withMessages(['patient_id' => 'Patient is inactive, deceased, or deleted and cannot receive OPD services.']);
            }

            $branchId = $this->branchContext->id();
            if ($branchId && $this->branchContext->hasAnyActiveBranches() && ! $patient->hasBranchAccess((int) $branchId)) {
                throw ValidationException::withMessages(['patient_id' => 'Selected patient is not accessible from the active branch.']);
            }

            $doctor = Staff::query()->findOrFail($data['doctor_id']);
            $this->assertSameBranch('doctor_id', $doctor->branch_id ?? null, $branchId);

            $appointment = null;
            if (! empty($data['appointment_id'])) {
                $appointment = Appointment::query()->findOrFail($data['appointment_id']);
                $this->assertSameBranch('appointment_id', $appointment->branch_id ?? null, $branchId);
                if ((int) $appointment->patient_id !== (int) $data['patient_id']) {
                    throw ValidationException::withMessages(['appointment_id' => 'Appointment does not belong to the selected patient.']);
                }
                if ((int) $appointment->doctor_id !== (int) $data['doctor_id']) {
                    throw ValidationException::withMessages(['appointment_id' => 'Appointment does not belong to the selected doctor.']);
                }
            }

            $case = $this->cases->openOrReuse(
                (int) $data['patient_id'],
                'opd',
                isset($data['case_reference_id']) ? (int) $data['case_reference_id'] : null,
            );
            $this->assertSameBranch('case_reference_id', $case?->branch_id, $branchId);

            $visit = OpdVisit::create([
                'branch_id' => $branchId,
                'opd_no' => $this->sequences->next('OPD'),
                'case_reference_id' => $case?->id,
                'patient_id' => $data['patient_id'],
                'appointment_id' => $data['appointment_id'] ?? null,
                'doctor_id' => $data['doctor_id'],
                'visit_at' => Carbon::parse($data['visit_at'] ?? now()),
                'is_follow_up' => (bool) ($data['is_follow_up'] ?? false),
                'source' => $data['source'] ?? 'walk_in',
                'consultation_fee' => $data['consultation_fee'] ?? $data['fee'] ?? 0,
                'symptoms' => $data['symptoms'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $fee = (float) ($data['consultation_fee'] ?? $data['fee'] ?? 0);
            if ($fee > 0) {
                $invoice = $this->invoices->create([
                    'patient_id' => $visit->patient_id,
                    'case_reference_id' => $visit->case_reference_id,
                    'visit_type' => 'opd',
                    'invoice_date' => $visit->visit_at->toDateString(),
                    'notes' => 'OPD registration '.$visit->opd_no,
                    'items' => [[
                        'description' => 'OPD registration fee ('.$visit->opd_no.')',
                        'quantity' => '1',
                        'unit_price' => (string) $fee,
                    ]],
                ]);
                $visit->update(['invoice_id' => $invoice->id]);
            }

            if ($appointment) {
                $appointment->update(['status' => 'checked_in']);
            }

            DashboardService::flush();

            return $visit->fresh(['invoice', 'patient', 'doctor', 'caseReference']);
        });
    }

    private function assertSameBranch(string $field, $recordBranchId, $contextBranchId): void
    {
        if (! $contextBranchId || ! $this->branchContext->hasAnyActiveBranches()) {
            return;
        }

        if ($recordBranchId === null || (int) $recordBranchId !== (int) $contextBranchId) {
            throw ValidationException::withMessages([$field => 'Selected record does not belong to the active branch.']);
        }
    }
}

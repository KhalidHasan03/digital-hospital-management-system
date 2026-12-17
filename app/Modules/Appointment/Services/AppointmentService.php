<?php

namespace App\Modules\Appointment\Services;

use App\Models\Appointment;
use App\Models\CaseReference;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Staff;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Dashboard\Services\DashboardService;
use App\Support\BranchContext;
use App\Support\SequenceGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly InvoiceService $invoices,
        private readonly BranchContext $branchContext,
    ) {}

    public function create(array $data): Appointment
    {
        return DB::transaction(function () use ($data) {
            $branchId = $this->branchContext->id();

            $patient = Patient::query()->findOrFail($data['patient_id']);
            if (! $patient->canReceiveClinicalServices()) {
                throw ValidationException::withMessages(['patient_id' => 'Patient is inactive, deceased, or deleted and cannot be booked.']);
            }

            $this->assertPatientBranchAccess($patient, $branchId);

            $doctor = Staff::query()->findOrFail($data['doctor_id']);
            $this->assertSameBranch('doctor_id', $doctor->branch_id ?? null, $branchId);

            $date = Carbon::parse($data['appointment_date']);
            $this->lockDoctorDay($data['doctor_id'], $date);
            $this->assertScheduleAllows($data, $date);

            $token = (int) (Appointment::query()
                ->where('doctor_id', $data['doctor_id'])
                ->whereDate('appointment_date', $date->toDateString())
                ->lockForUpdate()
                ->max('queue_token') ?? 0) + 1;

            $this->assertNoConflict($data, $date);

            $scheduleId = $data['doctor_schedule_id'] ?? null;
            if ($scheduleId) {
                $schedule = DoctorSchedule::query()->findOrFail($scheduleId);
                if ((int) $schedule->doctor_id !== (int) $data['doctor_id']) {
                    throw ValidationException::withMessages(['doctor_schedule_id' => 'Selected schedule does not belong to the selected doctor.']);
                }
                $this->assertSameBranch('doctor_schedule_id', $schedule->branch_id ?? null, $branchId);
            }

            $caseReferenceId = $data['case_reference_id'] ?? null;
            if ($caseReferenceId) {
                $case = CaseReference::query()->findOrFail($caseReferenceId);
                if ((int) $case->patient_id !== (int) $data['patient_id']) {
                    throw ValidationException::withMessages(['case_reference_id' => 'Selected case is invalid for this patient.']);
                }
                $this->assertSameBranch('case_reference_id', $case->branch_id ?? null, $branchId);
            }

            $appointment = Appointment::create([
                'branch_id' => $branchId,
                'appointment_no' => $this->sequences->next('APT'),
                'patient_id' => $data['patient_id'],
                'doctor_id' => $data['doctor_id'],
                'doctor_schedule_id' => $scheduleId,
                'case_reference_id' => $caseReferenceId,
                'appointment_date' => $date->toDateString(),
                'start_time' => $data['start_time'] ?? null,
                'end_time' => $data['end_time'] ?? null,
                'queue_token' => $token,
                'status' => $data['status'] ?? Appointment::STATUS_SCHEDULED,
                'source' => $data['source'] ?? 'front_office',
                'fee' => $data['fee'] ?? 0,
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $fee = (float) ($data['fee'] ?? 0);
            if ($fee > 0) {
                $invoice = $this->invoices->create([
                    'patient_id' => $appointment->patient_id,
                    'case_reference_id' => $appointment->case_reference_id,
                    'visit_type' => 'appointment',
                    'invoice_date' => $appointment->appointment_date->toDateString(),
                    'notes' => 'Appointment fee '.$appointment->appointment_no,
                    'items' => [[
                        'description' => 'Appointment fee ('.$appointment->appointment_no.')',
                        'quantity' => '1',
                        'unit_price' => (string) $fee,
                    ]],
                ]);
                $appointment->update(['invoice_id' => $invoice->id]);
            }

            DashboardService::flush();

            return $appointment->fresh(['invoice', 'patient', 'doctor']);
        });
    }

    public function updateStatus(Appointment $appointment, string $status): Appointment
    {
        if ($status === $appointment->status) {
            return $appointment;
        }
        if (! $appointment->canTransitionTo($status)) {
            throw ValidationException::withMessages([
                'status' => "Invalid status transition: {$appointment->status} -> {$status}.",
            ]);
        }
        $appointment->update(['status' => $status]);
        DashboardService::flush();

        return $appointment->fresh();
    }

    private function assertPatientBranchAccess(Patient $patient, $contextBranchId): void
    {
        if (! $contextBranchId) {
            return;
        }

        if (! $this->branchContext->hasAnyActiveBranches()) {
            return;
        }

        if (! $patient->hasBranchAccess((int) $contextBranchId)) {
            throw ValidationException::withMessages(['patient_id' => 'Selected patient is not accessible from the active branch.']);
        }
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

    private function lockDoctorDay(int $doctorId, Carbon $date): void
    {
        Appointment::query()
            ->where('doctor_id', $doctorId)
            ->whereDate('appointment_date', $date->toDateString())
            ->lockForUpdate()
            ->get();
        DoctorSchedule::query()
            ->where('doctor_id', $doctorId)
            ->where('weekday', (int) $date->dayOfWeek)
            ->where('is_active', true)
            ->lockForUpdate()
            ->get();
    }

    private function assertScheduleAllows(array $data, Carbon $date): void
    {
        $weekday = (int) $date->dayOfWeek;
        $scheduleQuery = DoctorSchedule::query()
            ->where('doctor_id', $data['doctor_id'])
            ->where('weekday', $weekday)
            ->where('is_active', true);

        if (! empty($data['doctor_schedule_id'])) {
            $scheduleQuery->where('id', $data['doctor_schedule_id']);
        }

        $schedules = $scheduleQuery->get();
        if ($schedules->isEmpty()) {
            return;
        }

        $max = (int) $schedules->sum('max_patients');
        $count = Appointment::query()
            ->where('doctor_id', $data['doctor_id'])
            ->whereDate('appointment_date', $date->toDateString())
            ->whereNotIn('status', [Appointment::STATUS_CANCELLED, Appointment::STATUS_NO_SHOW])
            ->count();

        if ($max > 0 && $count >= $max) {
            throw ValidationException::withMessages(['appointment_date' => 'Doctor is fully booked for the selected date.']);
        }
    }

    private function assertNoConflict(array $data, Carbon $date): void
    {
        $query = Appointment::query()
            ->where('doctor_id', $data['doctor_id'])
            ->whereDate('appointment_date', $date->toDateString())
            ->whereNotIn('status', [Appointment::STATUS_CANCELLED, Appointment::STATUS_NO_SHOW]);

        if (! empty($data['start_time'])) {
            $query->where('start_time', $data['start_time']);
        }

        $exists = $query->where('patient_id', $data['patient_id'])->exists();
        if ($exists) {
            throw ValidationException::withMessages(['appointment_date' => 'This patient already has an appointment for this doctor/time.']);
        }
    }
}

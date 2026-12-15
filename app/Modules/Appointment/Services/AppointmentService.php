<?php

namespace App\Modules\Appointment\Services;

use App\Models\Appointment;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Dashboard\Services\DashboardService;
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
    ) {}

    public function create(array $data): Appointment
    {
        return DB::transaction(function () use ($data) {
            $patient = Patient::query()->findOrFail($data['patient_id']);
            if (! $patient->canReceiveClinicalServices()) {
                throw ValidationException::withMessages(['patient_id' => 'Patient is inactive, deceased, or deleted and cannot be booked.']);
            }

            $date = Carbon::parse($data['appointment_date']);
            $this->lockDoctorDay($data['doctor_id'], $date);
            $this->assertScheduleAllows($data, $date);

            $token = (int) (Appointment::query()
                ->where('doctor_id', $data['doctor_id'])
                ->whereDate('appointment_date', $date->toDateString())
                ->lockForUpdate()
                ->max('queue_token') ?? 0) + 1;

            $this->assertNoConflict($data, $date);

            $appointment = Appointment::create([
                'branch_id' => $data['branch_id'] ?? null,
                'appointment_no' => $this->sequences->next('APT'),
                'patient_id' => $data['patient_id'],
                'doctor_id' => $data['doctor_id'],
                'doctor_schedule_id' => $data['doctor_schedule_id'] ?? null,
                'case_reference_id' => $data['case_reference_id'] ?? null,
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

    private function lockDoctorDay(int $doctorId, Carbon $date): void
    {
        // lock existing appointments for doctor/day to serialize capacity checks
        Appointment::query()
            ->where('doctor_id', $doctorId)
            ->whereDate('appointment_date', $date->toDateString())
            ->lockForUpdate()
            ->get();
        // also lock matching schedule rows if any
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
            return; // MVP flexibility when no schedule configured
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

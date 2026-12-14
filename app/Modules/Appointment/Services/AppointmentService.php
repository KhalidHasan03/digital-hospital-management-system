<?php

namespace App\Modules\Appointment\Services;

use App\Models\Appointment;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Support\SequenceGenerator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AppointmentService
{
    public function __construct(private readonly SequenceGenerator $sequences) {}

    public function create(array $data): Appointment
    {
        return DB::transaction(function () use ($data) {
            $patient = Patient::query()->findOrFail($data['patient_id']);
            if (! $patient->canReceiveClinicalServices()) {
                throw ValidationException::withMessages(['patient_id' => 'Patient is inactive, deceased, or deleted and cannot be booked.']);
            }

            $date = Carbon::parse($data['appointment_date']);
            $this->assertScheduleAllows($data, $date);

            $token = (int) (Appointment::query()
                ->where('doctor_id', $data['doctor_id'])
                ->whereDate('appointment_date', $date->toDateString())
                ->lockForUpdate()
                ->max('queue_token') ?? 0) + 1;

            $this->assertNoConflict($data, $date);

            return Appointment::create([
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
                'status' => $data['status'] ?? 'scheduled',
                'source' => $data['source'] ?? 'front_office',
                'reason' => $data['reason'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);
        });
    }

    public function updateStatus(Appointment $appointment, string $status): Appointment
    {
        $appointment->update(['status' => $status]);

        return $appointment->fresh();
    }

    private function assertScheduleAllows(array $data, Carbon $date): void
    {
        $weekday = (int) $date->dayOfWeek; // 0=Sun
        $scheduleQuery = DoctorSchedule::query()
            ->where('doctor_id', $data['doctor_id'])
            ->where('weekday', $weekday)
            ->where('is_active', true);

        if (! empty($data['doctor_schedule_id'])) {
            $scheduleQuery->where('id', $data['doctor_schedule_id']);
        }

        $schedules = $scheduleQuery->get();
        if ($schedules->isEmpty()) {
            // allow booking if no schedule configured (MVP flexibility) but keep note in validation? no - be permissive
            return;
        }

        $max = (int) $schedules->sum('max_patients');
        $count = Appointment::query()
            ->where('doctor_id', $data['doctor_id'])
            ->whereDate('appointment_date', $date->toDateString())
            ->whereNotIn('status', ['cancelled', 'no_show'])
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
            ->whereNotIn('status', ['cancelled', 'no_show']);

        if (! empty($data['start_time'])) {
            $query->where('start_time', $data['start_time']);
        }

        $exists = $query->where('patient_id', $data['patient_id'])->exists();
        if ($exists) {
            throw ValidationException::withMessages(['appointment_date' => 'This patient already has an appointment for this doctor/time.']);
        }
    }
}

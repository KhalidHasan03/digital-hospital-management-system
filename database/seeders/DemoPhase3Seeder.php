<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Branch;
use App\Models\DoctorSchedule;
use App\Models\Patient;
use App\Models\Shift;
use App\Models\Staff;
use App\Modules\Appointment\Services\AppointmentService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Opd\Services\OpdClinicalService;
use App\Modules\Opd\Services\OpdService;
use App\Support\BranchContext;
use Illuminate\Database\Seeder;

class DemoPhase3Seeder extends Seeder
{
    public function run(): void
    {
        $branch = Branch::query()->where('code', 'MAIN')->first();
        if ($branch) {
            app(BranchContext::class)->setActiveBranch($branch);
        }

        $doctor = Staff::query()->where('is_doctor', true)->where('is_active', true)->first();
        $patients = Patient::query()->where('is_active', true)->where('is_dead', false)->take(6)->get();
        if (! $doctor || $patients->count() < 4) {
            return;
        }

        $shift = Shift::firstOrCreate(['name' => 'OPD Morning'], ['start_time' => '09:00:00', 'end_time' => '13:00:00', 'is_active' => true]);
        foreach ([1, 2, 3, 4, 5] as $weekday) {
            DoctorSchedule::updateOrCreate(
                ['doctor_id' => $doctor->id, 'branch_id' => $branch?->id, 'weekday' => $weekday, 'shift_id' => $shift->id],
                ['slot_minutes' => 15, 'max_patients' => 20, 'is_active' => true]
            );
        }

        $apptService = app(AppointmentService::class);
        $opd = app(OpdService::class);
        $clinical = app(OpdClinicalService::class);
        $payments = app(PaymentService::class);

        $date = now()->toDateString();
        $statuses = [
            Appointment::STATUS_SCHEDULED,
            Appointment::STATUS_CHECKED_IN,
            Appointment::STATUS_COMPLETED,
            Appointment::STATUS_CANCELLED,
            Appointment::STATUS_NO_SHOW,
        ];

        $appointments = [];
        foreach ($statuses as $i => $status) {
            $p = $patients[$i % $patients->count()];
            $minutes = 9 * 60 + ($i * 15);
            $start = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
            $appt = $apptService->create([
                'patient_id' => $p->id,
                'doctor_id' => $doctor->id,
                'appointment_date' => $date,
                'start_time' => $start,
                'source' => 'front_office',
                'fee' => $i < 3 ? 500 : 0,
                'reason' => 'Demo '.$status,
            ]);
            if ($status !== Appointment::STATUS_SCHEDULED) {
                // move through valid path
                if ($status === Appointment::STATUS_CANCELLED) {
                    $apptService->updateStatus($appt, Appointment::STATUS_CANCELLED);
                } elseif ($status === Appointment::STATUS_NO_SHOW) {
                    $apptService->updateStatus($appt, Appointment::STATUS_NO_SHOW);
                } else {
                    $apptService->updateStatus($appt, Appointment::STATUS_CHECKED_IN);
                    if ($status === Appointment::STATUS_COMPLETED) {
                        $apptService->updateStatus($appt->fresh(), Appointment::STATUS_COMPLETED);
                    }
                }
            }
            $appointments[$status] = $appt->fresh();
        }

        // paid and partially paid appointment invoices
        $paidAppt = $appointments[Appointment::STATUS_SCHEDULED];
        if ($paidAppt?->invoice) {
            $payments->record($paidAppt->invoice, ['type' => 'payment', 'amount' => '500.00', 'method' => 'cash', 'paid_at' => now()]);
        }
        $partialAppt = $appointments[Appointment::STATUS_CHECKED_IN];
        if ($partialAppt?->invoice) {
            $payments->record($partialAppt->invoice, ['type' => 'payment', 'amount' => '200.00', 'method' => 'cash', 'paid_at' => now()]);
        }

        // OPD visit with case/checkup/prescription
        $checkedAppointment = $appointments[Appointment::STATUS_CHECKED_IN];
        $visit = $opd->create([
            'patient_id' => $checkedAppointment->patient_id,
            'doctor_id' => $doctor->id,
            'appointment_id' => $checkedAppointment->id,
            'visit_at' => now(),
            'consultation_fee' => 500,
            'symptoms' => 'Fever and cough',
        ]);
        $clinical->saveCheckup($visit, [
            'height_cm' => 170, 'weight_kg' => 70, 'bp' => '120/80', 'pulse' => '78', 'temperature' => 99.5,
            'symptoms' => 'Fever, cough', 'findings' => 'Mild URTI', 'advice' => 'Rest and fluids', 'next_visit_date' => now()->addDays(5)->toDateString(),
        ]);
        $clinical->savePrescription($visit, [
            'prescription_date' => now()->toDateString(),
            'notes' => 'Take after food',
            'items' => [
                ['medicine_name' => 'Paracetamol 500mg', 'dose' => '1 tab', 'frequency' => 'TDS', 'duration' => '3 days', 'instruction' => 'After food'],
                ['medicine_name' => 'Cough Syrup', 'dose' => '10 ml', 'frequency' => 'BD', 'duration' => '5 days', 'instruction' => 'At night'],
            ],
        ]);

        // second visit shares same open case (explicit reuse)
        $visit2 = $opd->create([
            'patient_id' => $checkedAppointment->patient_id,
            'doctor_id' => $doctor->id,
            'case_reference_id' => $visit->case_reference_id,
            'visit_at' => now()->addDay(),
            'consultation_fee' => 300,
            'symptoms' => 'Follow up',
        ]);
        $clinical->saveCheckup($visit2, ['symptoms' => 'Follow up', 'findings' => 'Improving', 'advice' => 'Continue meds']);
    }
}

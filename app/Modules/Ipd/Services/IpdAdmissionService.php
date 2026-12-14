<?php

namespace App\Modules\Ipd\Services;

use App\Models\Bed;
use App\Models\BedAllotment;
use App\Models\IpdAdmission;
use App\Models\Patient;
use App\Modules\Case\Services\CaseService;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IpdAdmissionService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly CaseService $cases,
    ) {}

    public function admit(array $data): IpdAdmission
    {
        return DB::transaction(function () use ($data) {
            $patient = Patient::query()->lockForUpdate()->findOrFail($data['patient_id']);
            if (! $patient->canReceiveClinicalServices()) {
                throw ValidationException::withMessages(['patient_id' => 'Inactive, deceased, or deleted patients cannot be admitted.']);
            }

            $existingAdmission = IpdAdmission::query()
                ->where('patient_id', $patient->id)
                ->where('status', IpdAdmission::STATUS_ADMITTED)
                ->lockForUpdate()
                ->exists();
            if ($existingAdmission) {
                throw ValidationException::withMessages(['patient_id' => 'Patient already has an active IPD admission.']);
            }

            $bed = Bed::query()->lockForUpdate()->findOrFail($data['bed_id']);
            $occupied = BedAllotment::query()
                ->where('bed_id', $bed->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->exists();
            if ($occupied || $bed->status === 'occupied' || ! $bed->is_active) {
                throw ValidationException::withMessages(['bed_id' => 'Selected bed is not available.']);
            }

            $case = $this->cases->openOrReuse($patient->id, 'ipd', isset($data['case_reference_id']) ? (int) $data['case_reference_id'] : null);

            $admission = IpdAdmission::create([
                'branch_id' => $data['branch_id'] ?? null,
                'ipd_no' => $this->sequences->next('IPD'),
                'patient_id' => $patient->id,
                'case_reference_id' => $case->id,
                'doctor_id' => $data['doctor_id'],
                'admission_at' => $data['admission_at'] ?? now(),
                'status' => IpdAdmission::STATUS_ADMITTED,
                'admission_type' => $data['admission_type'] ?? null,
                'admission_reason' => $data['admission_reason'] ?? null,
                'diagnosis' => $data['diagnosis'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            BedAllotment::create([
                'branch_id' => $data['branch_id'] ?? null,
                'ipd_admission_id' => $admission->id,
                'bed_id' => $bed->id,
                'patient_id' => $patient->id,
                'allotted_from' => $data['admission_at'] ?? now(),
                'is_active' => true,
                'notes' => $data['bed_notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $bed->update(['status' => 'occupied']);

            return $admission->fresh(['patient', 'doctor', 'caseReference', 'currentBedAllotment.bed']);
        });
    }

    public function transferBed(IpdAdmission $admission, int $newBedId, $when = null, ?string $notes = null): IpdAdmission
    {
        return DB::transaction(function () use ($admission, $newBedId, $when, $notes) {
            $admission = IpdAdmission::query()->lockForUpdate()->findOrFail($admission->id);
            if ($admission->status !== IpdAdmission::STATUS_ADMITTED) {
                throw ValidationException::withMessages(['admission' => 'Only admitted patients can be transferred.']);
            }

            $current = BedAllotment::query()->where('ipd_admission_id', $admission->id)->where('is_active', true)->lockForUpdate()->first();
            $newBed = Bed::query()->lockForUpdate()->findOrFail($newBedId);
            if ($current && $current->bed_id === $newBed->id) {
                throw ValidationException::withMessages(['bed_id' => 'Patient is already in this bed.']);
            }
            $occupied = BedAllotment::query()->where('bed_id', $newBed->id)->where('is_active', true)->lockForUpdate()->exists();
            if ($occupied || $newBed->status === 'occupied' || ! $newBed->is_active) {
                throw ValidationException::withMessages(['bed_id' => 'Selected bed is not available.']);
            }

            $at = $when ?: now();
            if ($current) {
                $current->update(['allotted_to' => $at, 'is_active' => false]);
                Bed::whereKey($current->bed_id)->update(['status' => 'available']);
            }

            BedAllotment::create([
                'branch_id' => $admission->branch_id,
                'ipd_admission_id' => $admission->id,
                'bed_id' => $newBed->id,
                'patient_id' => $admission->patient_id,
                'allotted_from' => $at,
                'is_active' => true,
                'notes' => $notes,
                'created_by' => Auth::id(),
            ]);
            $newBed->update(['status' => 'occupied']);

            return $admission->fresh(['patient', 'doctor', 'caseReference', 'currentBedAllotment.bed', 'bedAllotments.bed']);
        });
    }

    public function discharge(IpdAdmission $admission, array $data): IpdAdmission
    {
        return DB::transaction(function () use ($admission, $data) {
            $admission = IpdAdmission::query()->lockForUpdate()->findOrFail($admission->id);
            if ($admission->status !== IpdAdmission::STATUS_ADMITTED) {
                throw ValidationException::withMessages(['admission' => 'Only admitted patients can be discharged.']);
            }

            $at = $data['discharge_at'] ?? now();
            $current = BedAllotment::query()->where('ipd_admission_id', $admission->id)->where('is_active', true)->lockForUpdate()->first();
            if ($current) {
                $current->update(['allotted_to' => $at, 'is_active' => false]);
                Bed::whereKey($current->bed_id)->update(['status' => 'available']);
            }

            $admission->update([
                'status' => IpdAdmission::STATUS_DISCHARGED,
                'discharge_at' => $at,
                'discharge_summary' => $data['discharge_summary'] ?? $admission->discharge_summary,
                'notes' => $data['notes'] ?? $admission->notes,
            ]);

            if ($admission->caseReference && ! $admission->caseReference->closed_at && $admission->caseReference->type === 'ipd') {
                $otherActive = IpdAdmission::query()
                    ->where('case_reference_id', $admission->case_reference_id)
                    ->where('id', '!=', $admission->id)
                    ->where('status', IpdAdmission::STATUS_ADMITTED)
                    ->lockForUpdate()
                    ->exists();
                if (! $otherActive) {
                    $admission->caseReference->update(['closed_at' => $at]);
                }
            }

            return $admission->fresh(['patient', 'doctor', 'caseReference', 'currentBedAllotment.bed', 'bedAllotments.bed']);
        });
    }
}

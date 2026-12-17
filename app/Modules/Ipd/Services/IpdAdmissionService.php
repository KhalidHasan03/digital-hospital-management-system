<?php

namespace App\Modules\Ipd\Services;

use App\Models\Bed;
use App\Models\BedAllotment;
use App\Models\DeathRecord;
use App\Models\IpdAdmission;
use App\Models\Patient;
use App\Models\Staff;
use App\Modules\Case\Services\CaseService;
use App\Modules\Dashboard\Services\DashboardService;
use App\Support\BranchContext;
use App\Support\PatientRecordAudit;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class IpdAdmissionService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly CaseService $cases,
        private readonly BranchContext $branchContext,
    ) {}

    public function admit(array $data): IpdAdmission
    {
        return DB::transaction(function () use ($data) {
            $branchId = $this->branchContext->id();
            $patient = Patient::query()->lockForUpdate()->findOrFail($data['patient_id']);
            if (! $patient->canReceiveClinicalServices()) {
                throw ValidationException::withMessages(['patient_id' => 'Inactive, deceased, or deleted patients cannot be admitted.']);
            }
            if (! $patient->hasBranchAccess($branchId)) {
                throw ValidationException::withMessages(['patient_id' => 'Selected patient is not accessible from the active branch.']);
            }

            $existingAdmission = IpdAdmission::query()
                ->where('patient_id', $patient->id)
                ->where('status', IpdAdmission::STATUS_ADMITTED)
                ->lockForUpdate()
                ->exists();
            if ($existingAdmission) {
                throw ValidationException::withMessages(['patient_id' => 'Patient already has an active IPD admission.']);
            }

            $doctor = Staff::query()->findOrFail($data['doctor_id']);
            $this->assertSameBranch('doctor_id', $doctor->branch_id ?? null, $branchId);

            $bed = Bed::query()->lockForUpdate()->findOrFail($data['bed_id']);
            $this->assertSameBranch('bed_id', $bed->branch_id ?? null, $branchId);
            $occupied = BedAllotment::query()
                ->where('bed_id', $bed->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->exists();
            if ($occupied || $bed->status === 'occupied' || ! $bed->is_active) {
                throw ValidationException::withMessages(['bed_id' => 'Selected bed is not available.']);
            }

            $case = $this->cases->openOrReuse($patient->id, 'ipd', isset($data['case_reference_id']) ? (int) $data['case_reference_id'] : null);
            $this->assertSameBranch('case_reference_id', $case->branch_id ?? null, $branchId);

            $admission = IpdAdmission::create([
                'branch_id' => $branchId,
                'ipd_no' => $this->sequences->next('IPD'),
                'patient_id' => $patient->id,
                'case_reference_id' => $case->id,
                'doctor_id' => $doctor->id,
                'admission_at' => $data['admission_at'] ?? now(),
                'status' => IpdAdmission::STATUS_ADMITTED,
                'admission_type' => $data['admission_type'] ?? null,
                'admission_reason' => $data['admission_reason'] ?? null,
                'diagnosis' => $data['diagnosis'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            BedAllotment::create([
                'branch_id' => $branchId,
                'ipd_admission_id' => $admission->id,
                'bed_id' => $bed->id,
                'patient_id' => $patient->id,
                'allotted_from' => $data['admission_at'] ?? now(),
                'is_active' => true,
                'notes' => $data['bed_notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $bed->update(['status' => 'occupied']);
            DashboardService::flush();

            return $admission->fresh(['patient', 'doctor', 'caseReference', 'currentBedAllotment.bed']);
        });
    }

    public function transferBed(IpdAdmission $admission, int|array $bedIdOrData, $transferAt = null, ?string $notes = null): IpdAdmission
    {
        $data = is_array($bedIdOrData) ? $bedIdOrData : [
            'bed_id' => $bedIdOrData,
            'transfer_at' => $transferAt,
            'notes' => $notes,
        ];

        return DB::transaction(function () use ($admission, $data) {
            $branchId = $this->branchContext->id();
            $admission = IpdAdmission::query()->lockForUpdate()->findOrFail($admission->id);
            $this->assertSameBranch('admission', $admission->branch_id ?? null, $branchId);
            if ($admission->status !== IpdAdmission::STATUS_ADMITTED) {
                throw ValidationException::withMessages(['admission' => 'Only admitted patients can be transferred.']);
            }

            $newBed = Bed::query()->lockForUpdate()->findOrFail($data['bed_id']);
            $this->assertSameBranch('bed_id', $newBed->branch_id ?? null, $branchId);
            $occupied = BedAllotment::query()
                ->where('bed_id', $newBed->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->exists();
            if ($occupied || $newBed->status === 'occupied' || ! $newBed->is_active) {
                throw ValidationException::withMessages(['bed_id' => 'Selected bed is not available.']);
            }

            $current = BedAllotment::query()
                ->where('ipd_admission_id', $admission->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            $at = $data['transfer_at'] ?? now();
            if ($current) {
                $current->update([
                    'allotted_to' => $at,
                    'is_active' => false,
                ]);
                Bed::query()->whereKey($current->bed_id)->update(['status' => 'available']);
            }

            BedAllotment::create([
                'branch_id' => $admission->branch_id,
                'ipd_admission_id' => $admission->id,
                'bed_id' => $newBed->id,
                'patient_id' => $admission->patient_id,
                'allotted_from' => $at,
                'is_active' => true,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $newBed->update(['status' => 'occupied']);
            DashboardService::flush();

            return $admission->fresh(['patient', 'doctor', 'caseReference', 'currentBedAllotment.bed']);
        });
    }

    public function discharge(IpdAdmission $admission, array $data): IpdAdmission
    {
        return DB::transaction(function () use ($admission, $data) {
            $branchId = $this->branchContext->id();
            $admission = IpdAdmission::query()->lockForUpdate()->findOrFail($admission->id);
            $this->assertSameBranch('admission', $admission->branch_id ?? null, $branchId);
            if ($admission->status !== IpdAdmission::STATUS_ADMITTED) {
                throw ValidationException::withMessages(['admission' => 'Admission is not active.']);
            }

            $dischargeAt = $data['discharge_at'] ?? now();
            $current = BedAllotment::query()
                ->where('ipd_admission_id', $admission->id)
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if ($current) {
                $current->update(['allotted_to' => $dischargeAt, 'is_active' => false]);
                Bed::query()->whereKey($current->bed_id)->update(['status' => 'available']);
            }

            $admission->update([
                'status' => IpdAdmission::STATUS_DISCHARGED,
                'discharge_at' => $dischargeAt,
                'discharge_summary' => $data['discharge_summary'] ?? null,
                'notes' => $data['notes'] ?? $admission->notes,
            ]);

            $admission->loadMissing('caseReference');
            if ($admission->caseReference && ! $admission->caseReference->closed_at && $admission->caseReference->type === 'ipd') {
                $otherActive = IpdAdmission::query()
                    ->where('case_reference_id', $admission->case_reference_id)
                    ->where('id', '!=', $admission->id)
                    ->where('status', IpdAdmission::STATUS_ADMITTED)
                    ->lockForUpdate()
                    ->exists();
                if (! $otherActive) {
                    $admission->caseReference->update(['closed_at' => $dischargeAt]);
                }
            }

            if (! empty($data['mark_deceased'])) {
                $patient = Patient::query()->lockForUpdate()->findOrFail($admission->patient_id);
                if (! $patient->is_dead) {
                    $patient->update(['is_dead' => true, 'is_active' => false]);
                    DeathRecord::create([
                        'branch_id' => $admission->branch_id ?? $patient->branch_id,
                        'certificate_no' => app(SequenceGenerator::class)->next('DEATH'),
                        'patient_id' => $patient->id,
                        'death_at' => $dischargeAt,
                        'place' => 'IPD',
                        'cause' => $data['discharge_summary'] ?? null,
                        'doctor_id' => $admission->doctor_id,
                        'note' => 'Created by IPD discharge hook',
                        'created_by' => Auth::id(),
                    ]);
                    app(PatientRecordAudit::class)->log($patient->id, 'death_marked_on_discharge', ['admission_id' => $admission->id]);
                }
            }

            DashboardService::flush();

            return $admission->fresh(['patient', 'doctor', 'caseReference', 'bedAllotments.bed', 'currentBedAllotment.bed']);
        });
    }

    private function assertSameBranch(string $field, $valueBranchId, ?int $branchId): void
    {
        if (! $branchId || ! $this->branchContext->hasAnyActiveBranches()) {
            return;
        }

        if ($valueBranchId === null || (int) $valueBranchId !== (int) $branchId) {
            throw ValidationException::withMessages([$field => 'Selected record does not belong to the active branch.']);
        }
    }
}

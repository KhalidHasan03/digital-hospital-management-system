<?php

namespace App\Modules\Hr\Services;

use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Support\BranchContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function mark(array $data): StaffAttendance
    {
        return DB::transaction(function () use ($data) {
            $branchId = $this->requireBranchContext();
            $staff = $this->resolveStaff((int) $data['staff_id'], $branchId);
            $existing = StaffAttendance::query()
                ->where('staff_id', $staff->id)
                ->whereDate('attendance_date', $data['attendance_date'])
                ->lockForUpdate()
                ->first();
            if ($existing) {
                throw ValidationException::withMessages(['attendance_date' => 'Attendance already marked for this staff and date.']);
            }

            return StaffAttendance::create([
                'branch_id' => $branchId,
                'staff_id' => $staff->id,
                'attendance_date' => $data['attendance_date'],
                'status' => $data['status'] ?? 'present',
                'check_in' => $data['check_in'] ?? null,
                'check_out' => $data['check_out'] ?? null,
                'source' => $data['source'] ?? 'manual',
                'note' => $data['note'] ?? null,
                'marked_by' => Auth::id(),
            ]);
        });
    }

    public function qrCheckIn(string $employeeNo, ?string $date = null): StaffAttendance
    {
        $branchId = $this->requireBranchContext();
        $staff = Staff::query()
            ->where('employee_no', $employeeNo)
            ->where('is_active', true)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId), fn ($q) => $this->branchContext->hasAnyActiveBranches() ? $q->whereRaw('1 = 0') : $q)
            ->first();
        if (! $staff) {
            throw ValidationException::withMessages(['employee_no' => 'Active staff not found for employee number in the active branch.']);
        }
        $date = $date ?: now()->toDateString();
        $existing = StaffAttendance::query()->where('staff_id', $staff->id)->whereDate('attendance_date', $date)->first();
        if ($existing) {
            throw ValidationException::withMessages(['attendance_date' => 'Attendance already marked for this staff and date.']);
        }

        return $this->mark([
            'staff_id' => $staff->id,
            'attendance_date' => $date,
            'status' => 'present',
            'check_in' => now()->format('H:i:s'),
            'source' => 'qr',
            'note' => 'QR check-in',
        ]);
    }

    private function resolveStaff(int $staffId, ?int $branchId): Staff
    {
        $staff = Staff::query()
            ->whereKey($staffId)
            ->where('is_active', true)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId), fn ($q) => $this->branchContext->hasAnyActiveBranches() ? $q->whereRaw('1 = 0') : $q)
            ->first();
        if (! $staff) {
            throw ValidationException::withMessages(['staff_id' => 'Selected staff is invalid for the active branch.']);
        }

        return $staff;
    }

    private function requireBranchContext(): ?int
    {
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            throw ValidationException::withMessages(['branch_id' => 'Active branch context is required.']);
        }

        return $branchId;
    }
}

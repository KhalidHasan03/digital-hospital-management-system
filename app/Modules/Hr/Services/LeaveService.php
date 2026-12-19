<?php

namespace App\Modules\Hr\Services;

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Staff;
use App\Support\BranchContext;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveService
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function createRequest(array $data): LeaveRequest
    {
        $from = Carbon::parse($data['from_date']);
        $to = Carbon::parse($data['to_date']);
        if ($to->lt($from)) {
            throw ValidationException::withMessages(['to_date' => 'To date must be after or equal to from date.']);
        }
        $days = $from->diffInDays($to) + 1;
        $branchId = $this->requireBranchContext();
        $staff = $this->resolveStaff((int) $data['staff_id'], $branchId);
        $balance = $this->balance($staff->id, (int) $data['leave_type_id'], null, $branchId);
        if ($days > $balance) {
            throw ValidationException::withMessages(['leave_type_id' => "Insufficient leave balance. Available: {$balance}, requested: {$days}."]);
        }

        return LeaveRequest::create([
            'branch_id' => $branchId,
            'staff_id' => $staff->id,
            'leave_type_id' => $data['leave_type_id'],
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),
            'days' => $days,
            'reason' => $data['reason'] ?? null,
            'status' => 'pending',
            'created_by' => Auth::id(),
        ]);
    }

    public function balance(int $staffId, int $leaveTypeId, ?int $year = null, ?int $branchId = null): int
    {
        $year = $year ?: (int) now()->format('Y');
        $type = LeaveType::findOrFail($leaveTypeId);
        $branchId = $branchId ?? $this->branchContext->id();
        $used = (int) LeaveRequest::query()
            ->where('staff_id', $staffId)
            ->where('leave_type_id', $leaveTypeId)
            ->whereIn('status', ['approved', 'pending'])
            ->whereYear('from_date', $year)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId), fn ($q) => $this->branchContext->hasAnyActiveBranches() ? $q->whereRaw('1 = 0') : $q)
            ->sum('days');

        return max(0, (int) $type->default_days - $used);
    }

    public function decide(LeaveRequest $request, string $status, ?string $note = null): LeaveRequest
    {
        return DB::transaction(function () use ($request, $status, $note) {
            $branchId = $this->requireBranchContext();
            $request = LeaveRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($this->branchContext->hasAnyActiveBranches() && (! $branchId || $request->branch_id === null || (int) $request->branch_id !== (int) $branchId)) {
                throw ValidationException::withMessages(['status' => 'Leave request is not available in the active branch.']);
            }
            if ($request->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Only pending requests can be decided.']);
            }
            if (! in_array($status, ['approved', 'rejected'], true)) {
                throw ValidationException::withMessages(['status' => 'Invalid status.']);
            }
            if ($status === 'approved') {
                $balance = $this->balance($request->staff_id, $request->leave_type_id, (int) $request->from_date->format('Y'), $branchId);
                if ($request->days > $balance) {
                    throw ValidationException::withMessages(['status' => 'Insufficient leave balance at approval time.']);
                }
            }
            $request->update([
                'status' => $status,
                'approved_by' => Auth::id(),
                'approved_at' => now(),
                'admin_note' => $note,
            ]);

            return $request->fresh();
        });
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

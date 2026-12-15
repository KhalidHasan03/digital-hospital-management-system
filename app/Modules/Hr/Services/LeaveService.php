<?php

namespace App\Modules\Hr\Services;

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LeaveService
{
    public function createRequest(array $data): LeaveRequest
    {
        $from = Carbon::parse($data['from_date']);
        $to = Carbon::parse($data['to_date']);
        if ($to->lt($from)) {
            throw ValidationException::withMessages(['to_date' => 'To date must be after or equal to from date.']);
        }
        $days = $from->diffInDays($to) + 1;
        $balance = $this->balance((int) $data['staff_id'], (int) $data['leave_type_id']);
        if ($days > $balance) {
            throw ValidationException::withMessages(['leave_type_id' => "Insufficient leave balance. Available: {$balance}, requested: {$days}."]);
        }

        return LeaveRequest::create([
            'branch_id' => $data['branch_id'] ?? null,
            'staff_id' => $data['staff_id'],
            'leave_type_id' => $data['leave_type_id'],
            'from_date' => $from->toDateString(),
            'to_date' => $to->toDateString(),
            'days' => $days,
            'reason' => $data['reason'] ?? null,
            'status' => 'pending',
            'created_by' => Auth::id(),
        ]);
    }

    public function balance(int $staffId, int $leaveTypeId, ?int $year = null): int
    {
        $year = $year ?: (int) now()->format('Y');
        $type = LeaveType::findOrFail($leaveTypeId);
        $used = (int) LeaveRequest::query()
            ->where('staff_id', $staffId)
            ->where('leave_type_id', $leaveTypeId)
            ->whereIn('status', ['approved', 'pending'])
            ->whereYear('from_date', $year)
            ->sum('days');

        return max(0, (int) $type->default_days - $used);
    }

    public function decide(LeaveRequest $request, string $status, ?string $note = null): LeaveRequest
    {
        return DB::transaction(function () use ($request, $status, $note) {
            $request = LeaveRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($request->status !== 'pending') {
                throw ValidationException::withMessages(['status' => 'Only pending requests can be decided.']);
            }
            if (! in_array($status, ['approved', 'rejected'], true)) {
                throw ValidationException::withMessages(['status' => 'Invalid status.']);
            }
            if ($status === 'approved') {
                $balance = $this->balance($request->staff_id, $request->leave_type_id, (int) $request->from_date->format('Y'));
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
}

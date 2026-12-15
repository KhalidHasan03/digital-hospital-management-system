<?php

namespace App\Modules\Hr\Services;

use App\Models\Staff;
use App\Models\StaffAttendance;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function mark(array $data): StaffAttendance
    {
        return DB::transaction(function () use ($data) {
            $existing = StaffAttendance::query()
                ->where('staff_id', $data['staff_id'])
                ->whereDate('attendance_date', $data['attendance_date'])
                ->lockForUpdate()
                ->first();
            if ($existing) {
                throw ValidationException::withMessages(['attendance_date' => 'Attendance already marked for this staff and date.']);
            }

            return StaffAttendance::create([
                'branch_id' => $data['branch_id'] ?? null,
                'staff_id' => $data['staff_id'],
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
        $staff = Staff::query()->where('employee_no', $employeeNo)->where('is_active', true)->first();
        if (! $staff) {
            throw ValidationException::withMessages(['employee_no' => 'Active staff not found for employee number.']);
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
}

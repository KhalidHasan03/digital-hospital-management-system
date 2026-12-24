<?php

namespace Database\Seeders;

use App\Models\Complaint;
use App\Models\DutyRoster;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Models\PhoneCallLog;
use App\Models\PostalDispatch;
use App\Models\Shift;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Support\BranchContext;
use Illuminate\Database\Seeder;

class FrontOfficeHrDemoSeeder extends Seeder
{
    public function run(): void
    {
        $staff = Staff::query()->first();
        if (! $staff) {
            return;
        }

        PhoneCallLog::firstOrCreate(['name' => 'Demo Caller', 'call_date' => now()->toDateString(), 'call_type' => 'incoming'], [
            'branch_id' => app(BranchContext::class)->id(),
            'phone' => '01700000000',
            'subject' => 'Appointment inquiry',
            'note' => 'Seeded demo call',
        ]);
        PostalDispatch::firstOrCreate(['reference_no' => 'POST-0001'], [
            'branch_id' => app(BranchContext::class)->id(),
            'type' => 'receive',
            'from_title' => 'City Lab',
            'to_title' => 'Hospital Admin',
            'address' => 'Main campus',
            'date' => now()->toDateString(),
            'note' => 'Seeded postal record',
        ]);
        Complaint::firstOrCreate(['complainant_name' => 'Demo Complainant', 'date' => now()->toDateString()], [
            'branch_id' => app(BranchContext::class)->id(),
            'phone' => '01800000000',
            'complaint_type' => 'Service',
            'source' => 'Front Desk',
            'description' => 'Seeded complaint',
            'status' => 'open',
            'assigned_to' => $staff->id,
        ]);

        StaffAttendance::updateOrCreate([
            'staff_id' => $staff->id,
            'attendance_date' => now()->toDateString(),
        ], [
            'branch_id' => app(BranchContext::class)->id(),
            'status' => 'present',
            'check_in' => '09:00:00',
            'check_out' => '17:00:00',
            'source' => 'manual',
            'note' => 'Seeded attendance',
        ]);

        $shift = Shift::query()->first();
        DutyRoster::updateOrCreate([
            'staff_id' => $staff->id,
            'roster_date' => now()->toDateString(),
        ], [
            'branch_id' => app(BranchContext::class)->id(),
            'shift_id' => $shift?->id,
            'note' => 'Seeded roster',
        ]);

        $type = LeaveType::firstOrCreate(['name' => 'Casual Leave'], ['default_days' => 10, 'is_active' => true]);
        LeaveRequest::firstOrCreate([
            'staff_id' => $staff->id,
            'leave_type_id' => $type->id,
            'from_date' => now()->addDays(7)->toDateString(),
        ], [
            'branch_id' => app(BranchContext::class)->id(),
            'to_date' => now()->addDays(8)->toDateString(),
            'days' => 2,
            'reason' => 'Seeded leave request',
            'status' => 'pending',
        ]);

        $month = now()->format('Y-m');
        Payroll::updateOrCreate([
            'staff_id' => $staff->id,
            'month' => $month,
        ], [
            'branch_id' => app(BranchContext::class)->id(),
            'basic_salary' => 30000,
            'allowances' => 2000,
            'deductions' => 500,
            'net_salary' => 31500,
            'status' => 'generated',
        ]);
    }
}

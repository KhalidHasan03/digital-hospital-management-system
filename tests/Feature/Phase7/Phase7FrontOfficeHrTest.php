<?php

use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\Payroll;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\User;
use App\Modules\Hr\Services\LeaveService;
use App\Modules\Hr\Services\PayrollService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

function makeStaffUserForPhase7(string $roleName, array $perms = []): User
{
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    $user = User::factory()->create();
    $role = Role::findOrCreate($roleName, 'staff');
    if ($perms) {
        $role->syncPermissions($perms);
    }
    $user->assignRole($role);
    Staff::query()->create([
        'user_id' => $user->id,
        'name' => $user->name,
        'employee_no' => 'EMP-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
        'is_active' => true,
    ]);

    return $user;
}

it('enforces attendance uniqueness per staff per day', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    makeStaffUserForPhase7('Super Admin');
    $staff = Staff::query()->firstOrFail();

    StaffAttendance::query()->create([
        'staff_id' => $staff->id,
        'attendance_date' => '2026-12-15',
        'status' => 'present',
        'source' => 'manual',
    ]);

    expect(fn () => StaffAttendance::query()->create([
        'staff_id' => $staff->id,
        'attendance_date' => '2026-12-15',
        'status' => 'late',
        'source' => 'manual',
    ]))->toThrow(QueryException::class);
});

it('calculates leave balance from type days minus approved and pending', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    makeStaffUserForPhase7('Super Admin');
    $staff = Staff::query()->firstOrFail();
    $type = LeaveType::query()->create(['name' => 'Annual', 'default_days' => 10, 'is_active' => true]);

    LeaveRequest::query()->create([
        'staff_id' => $staff->id,
        'leave_type_id' => $type->id,
        'from_date' => '2026-12-01',
        'to_date' => '2026-12-02',
        'days' => 2,
        'status' => 'approved',
    ]);
    LeaveRequest::query()->create([
        'staff_id' => $staff->id,
        'leave_type_id' => $type->id,
        'from_date' => '2026-12-10',
        'to_date' => '2026-12-10',
        'days' => 1,
        'status' => 'pending',
    ]);
    LeaveRequest::query()->create([
        'staff_id' => $staff->id,
        'leave_type_id' => $type->id,
        'from_date' => '2026-12-20',
        'to_date' => '2026-12-20',
        'days' => 1,
        'status' => 'rejected',
    ]);

    $balance = app(LeaveService::class)->balance($staff->id, $type->id);
    expect($balance)->toBe(7);
});

it('calculates payroll net and enforces uniqueness per staff per month', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    makeStaffUserForPhase7('Super Admin');
    $staff = Staff::query()->firstOrFail();
    $service = app(PayrollService::class);

    $service->generate('2026-12', [[
        'staff_id' => $staff->id,
        'basic_salary' => 30000,
        'allowances' => 2500,
        'deductions' => 500,
    ]]);

    $payroll = Payroll::query()->where('staff_id', $staff->id)->where('month', '2026-12')->firstOrFail();
    expect((float) $payroll->net_salary)->toBe(32000.0);

    $service->generate('2026-12', [[
        'staff_id' => $staff->id,
        'basic_salary' => 31000,
        'allowances' => 1000,
        'deductions' => 0,
    ]]);

    expect(Payroll::query()->where('staff_id', $staff->id)->where('month', '2026-12')->count())->toBe(1);
    expect((float) $payroll->fresh()->net_salary)->toBe(32000.0);
});

<?php

namespace Tests\Feature\Branch;

use App\Models\Branch;
use App\Models\Complaint;
use App\Models\Expense;
use App\Models\ExpenseHead;
use App\Models\Income;
use App\Models\IncomeHead;
use App\Models\LeaveRequest;
use App\Models\LeaveType;
use App\Models\PhoneCallLog;
use App\Models\PostalDispatch;
use App\Models\Staff;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class HrFinanceFrontOfficeIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_and_front_office_records_are_scoped_to_active_branch(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['finance.view', 'finance.add', 'front-office.view', 'front-office.add']);
        $userB = $this->user($branchB, ['finance.view', 'front-office.view']);

        $incomeHead = IncomeHead::create(['name' => 'Consultation', 'is_active' => true]);
        $expenseHead = ExpenseHead::create(['name' => 'Utilities', 'is_active' => true]);

        $this->actingAs($userA, 'staff');
        $this->post(route('finance.income.store'), [
            'income_head_id' => $incomeHead->id,
            'name' => 'OPD Income',
            'date' => now()->toDateString(),
            'amount' => 100,
        ])->assertRedirect();
        $this->post(route('finance.expense.store'), [
            'expense_head_id' => $expenseHead->id,
            'name' => 'Electricity',
            'date' => now()->toDateString(),
            'amount' => 50,
        ])->assertRedirect();
        $this->post(route('front-office.phone-calls.store'), [
            'name' => 'Caller A',
            'phone' => '123',
            'call_type' => 'incoming',
            'call_date' => now()->toDateString(),
        ])->assertRedirect();
        $this->post(route('front-office.postal.store'), [
            'type' => 'receive',
            'from_title' => 'Govt',
            'reference_no' => 'R1',
            'date' => now()->toDateString(),
        ])->assertRedirect();

        $this->assertDatabaseHas('incomes', ['name' => 'OPD Income', 'branch_id' => $branchA->id]);
        $this->assertDatabaseHas('expenses', ['name' => 'Electricity', 'branch_id' => $branchA->id]);
        $this->assertDatabaseHas('phone_call_logs', ['name' => 'Caller A', 'branch_id' => $branchA->id]);
        $this->assertDatabaseHas('postal_dispatches', ['reference_no' => 'R1', 'branch_id' => $branchA->id]);

        Income::withoutBranchScope()->create(['branch_id' => $branchB->id, 'income_head_id' => $incomeHead->id, 'name' => 'Other Branch Income', 'date' => now()->toDateString(), 'amount' => 10, 'created_by' => $userB->id]);
        Expense::withoutBranchScope()->create(['branch_id' => $branchB->id, 'expense_head_id' => $expenseHead->id, 'name' => 'Other Branch Expense', 'date' => now()->toDateString(), 'amount' => 10, 'created_by' => $userB->id]);
        PhoneCallLog::withoutBranchScope()->create(['branch_id' => $branchB->id, 'name' => 'Caller B', 'phone' => '999', 'call_type' => 'incoming', 'call_date' => now()->toDateString(), 'created_by' => $userB->id]);
        PostalDispatch::withoutBranchScope()->create(['branch_id' => $branchB->id, 'type' => 'dispatch', 'reference_no' => 'R2', 'date' => now()->toDateString(), 'created_by' => $userB->id]);

        $this->get(route('finance.income.index'))->assertOk()->assertSee('OPD Income')->assertDontSee('Other Branch Income');
        $this->get(route('finance.expense.index'))->assertOk()->assertSee('Electricity')->assertDontSee('Other Branch Expense');
        $this->get(route('front-office.phone-calls.index'))->assertOk()->assertSee('Caller A')->assertDontSee('Caller B');
        $this->get(route('front-office.postal.index'))
            ->assertOk()
            ->assertSee('>R1</td>', escape: false)
            ->assertDontSee('>R2</td>', escape: false);

        $this->actingAs($userB, 'staff');
        $this->get(route('finance.income.index'))->assertOk()->assertDontSee('OPD Income')->assertSee('Other Branch Income');
    }

    public function test_hr_attendance_leave_payroll_and_complaint_are_branch_isolated(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['hr.view', 'hr.add', 'hr.edit', 'front-office.view', 'front-office.add', 'front-office.edit']);
        $userB = $this->user($branchB, ['hr.view']);

        $staffA = $this->staff($branchA, 'SA1', 'Staff A');
        $staffB = $this->staff($branchB, 'SB1', 'Staff B');
        $leaveType = LeaveType::create(['name' => 'Annual', 'default_days' => 10, 'is_active' => true]);

        $this->actingAs($userA, 'staff');
        $this->post(route('hr.attendance.store'), [
            'staff_id' => $staffA->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'present',
        ])->assertRedirect();
        $this->assertDatabaseHas('staff_attendances', ['staff_id' => $staffA->id, 'branch_id' => $branchA->id]);

        $this->from(route('hr.attendance.index'))->post(route('hr.attendance.store'), [
            'staff_id' => $staffB->id,
            'attendance_date' => now()->toDateString(),
            'status' => 'present',
        ])->assertStatus(422);

        $this->post(route('hr.leaves.request.store'), [
            'staff_id' => $staffA->id,
            'leave_type_id' => $leaveType->id,
            'from_date' => now()->toDateString(),
            'to_date' => now()->toDateString(),
            'reason' => 'Test',
        ])->assertRedirect();
        $leave = LeaveRequest::withoutBranchScope()->firstOrFail();
        $this->assertSame($branchA->id, $leave->branch_id);

        $this->post(route('hr.payroll.generate'), [
            'month' => now()->format('Y-m'),
            'rows' => [
                ['staff_id' => $staffA->id, 'basic_salary' => 1000, 'allowances' => 100, 'deductions' => 50],
            ],
        ])->assertRedirect();
        $this->assertDatabaseHas('payrolls', ['staff_id' => $staffA->id, 'branch_id' => $branchA->id]);

        $this->post(route('front-office.complaints.store'), [
            'complainant_name' => 'Comp A',
            'date' => now()->toDateString(),
            'assigned_to' => $staffA->id,
        ])->assertRedirect();
        $complaint = Complaint::withoutBranchScope()->firstOrFail();
        $this->assertSame($branchA->id, $complaint->branch_id);

        $this->from(route('front-office.complaints.index'))->post(route('front-office.complaints.store'), [
            'complainant_name' => 'Bad',
            'date' => now()->toDateString(),
            'assigned_to' => $staffB->id,
        ])->assertStatus(422);

        $foreignLeave = LeaveRequest::withoutBranchScope()->create([
            'branch_id' => $branchB->id,
            'staff_id' => $staffB->id,
            'leave_type_id' => $leaveType->id,
            'from_date' => now()->toDateString(),
            'to_date' => now()->toDateString(),
            'days' => 1,
            'status' => 'pending',
            'created_by' => $userB->id,
        ]);

        $this->patch(route('hr.leaves.decide', $foreignLeave), ['status' => 'approved'])->assertNotFound();
    }

    private function branches(): array
    {
        $a = Branch::create(['name' => 'A', 'code' => 'BA', 'is_active' => true]);
        $b = Branch::create(['name' => 'B', 'code' => 'BB', 'is_active' => true]);

        return [$a, $b];
    }

    private function user(Branch $branch, array $permissions): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'staff']);
        }
        $role = Role::create(['name' => 'role_'.uniqid(), 'guard_name' => 'staff']);
        $role->givePermissionTo($permissions);
        $user = User::factory()->create();
        $user->assignRole($role);
        $user->branches()->syncWithoutDetaching([$branch->id => ['is_active' => true]]);
        app(BranchContext::class)->setActiveBranchId($branch->id);

        return $user;
    }

    private function staff(Branch $branch, string $employeeNo, string $name): Staff
    {
        $user = User::factory()->create();

        return Staff::create([
            'user_id' => $user->id,
            'employee_no' => $employeeNo,
            'name' => $name,
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);
    }
}

<?php

use App\Models\Ambulance;
use App\Models\Expense;
use App\Models\ExpenseHead;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Staff;
use App\Models\User;
use App\Modules\Ambulance\Services\AmbulanceService;
use App\Modules\Dashboard\Services\DashboardService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

uses(RefreshDatabase::class);

function makeStaffUserForPhase7Finance(string $roleName): User
{
    app()[PermissionRegistrar::class]->forgetCachedPermissions();
    $user = User::factory()->create();
    $role = Role::findOrCreate($roleName, 'staff');
    $user->assignRole($role);
    Staff::query()->create([
        'user_id' => $user->id,
        'name' => $user->name,
        'employee_no' => 'EMP-'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
        'is_active' => true,
    ]);

    return $user;
}

it('feeds finance expense totals into dashboard monthly income expense', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    makeStaffUserForPhase7Finance('Super Admin');

    $head = ExpenseHead::create(['name' => 'Utilities', 'is_active' => true]);
    Expense::create(['expense_head_id' => $head->id, 'name' => 'Electricity', 'date' => now()->toDateString(), 'amount' => 1234.50]);
    DashboardService::flush();

    $rows = app(DashboardService::class)->monthlyIncomeExpense(1);
    expect($rows)->toHaveCount(1);
    expect($rows[0]['expense'])->toBe('1234.50');
    expect($rows[0]['net'])->toBe(bcsub($rows[0]['income'], '1234.50', 2));
});

it('creates ambulance call with bill and invoice math', function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    makeStaffUserForPhase7Finance('Super Admin');

    $patient = Patient::query()->create(['patient_no' => 'P-AMB-TEST', 'name' => 'Amb Patient', 'is_active' => true]);
    $ambulance = Ambulance::query()->create(['vehicle_number' => 'AMB-T1', 'driver_name' => 'D1', 'status' => 'available', 'is_active' => true]);

    $call = app(AmbulanceService::class)->createCall([
        'ambulance_id' => $ambulance->id,
        'patient_id' => $patient->id,
        'pickup_point' => 'A',
        'destination' => 'B',
        'charge' => 1500,
    ]);

    $invoice = Invoice::query()->with('items')->findOrFail($call->invoice_id);
    expect((float) $invoice->net_amount)->toBe(1500.0);
    expect((float) $invoice->gross_amount)->toBe(1500.0);
    expect($invoice->items)->toHaveCount(1);
    expect((float) $invoice->items->first()->amount)->toBe(1500.0);
    expect($call->bill_id)->not->toBeNull();
    expect($ambulance->fresh()->status)->toBe('on_call');
});

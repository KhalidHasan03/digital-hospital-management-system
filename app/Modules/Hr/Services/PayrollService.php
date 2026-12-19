<?php

namespace App\Modules\Hr\Services;

use App\Models\Payroll;
use App\Models\Staff;
use App\Support\BranchContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollService
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function generate(string $month, array $rows): array
    {
        return DB::transaction(function () use ($month, $rows) {
            $branchId = $this->requireBranchContext();
            $created = [];
            foreach ($rows as $row) {
                $staff = Staff::query()
                    ->whereKey($row['staff_id'])
                    ->where('is_active', true)
                    ->when($branchId, fn ($q) => $q->where('branch_id', $branchId), fn ($q) => $this->branchContext->hasAnyActiveBranches() ? $q->whereRaw('1 = 0') : $q)
                    ->first();
                if (! $staff) {
                    throw ValidationException::withMessages(['staff_id' => 'Selected staff is invalid for the active branch.']);
                }
                $existing = Payroll::query()->where('staff_id', $staff->id)->where('month', $month)->lockForUpdate()->first();
                if ($existing) {
                    $created[] = $existing;

                    continue;
                }
                $basic = $this->money($row['basic_salary'] ?? 0);
                $allow = $this->money($row['allowances'] ?? 0);
                $ded = $this->money($row['deductions'] ?? 0);
                $net = bcsub(bcadd($basic, $allow, 2), $ded, 2);
                if (bccomp($net, '0', 2) < 0) {
                    $net = '0.00';
                }
                $created[] = Payroll::create([
                    'branch_id' => $branchId,
                    'staff_id' => $staff->id,
                    'month' => $month,
                    'basic_salary' => $basic,
                    'allowances' => $allow,
                    'deductions' => $ded,
                    'net_salary' => $net,
                    'status' => 'generated',
                    'created_by' => Auth::id(),
                ]);
            }

            return $created;
        });
    }

    private function money(mixed $v): string
    {
        return number_format((float) $v, 2, '.', '');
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

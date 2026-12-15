<?php

namespace App\Modules\Hr\Services;

use App\Models\Payroll;
use App\Models\Staff;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    public function generate(string $month, array $rows): array
    {
        return DB::transaction(function () use ($month, $rows) {
            $created = [];
            foreach ($rows as $row) {
                $staff = Staff::query()->findOrFail($row['staff_id']);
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
                    'branch_id' => $staff->branch_id,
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
}

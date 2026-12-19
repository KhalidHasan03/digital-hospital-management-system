<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AuditNullBranchIds extends Command
{
    protected $signature = 'hospital:audit-null-branch-ids {--backfill= : Backfill NULL branch_id rows to this branch id} {--apply : Actually apply backfill (default is dry-run)}';

    protected $description = 'Audit (and optionally backfill) NULL branch_id values in branch-owned tables';

    public function handle(): int
    {
        $tables = [
            'ambulance_calls', 'ambulances', 'appointments', 'bed_allotments', 'bed_groups', 'beds', 'birth_records',
            'blood_bags', 'blood_donations', 'blood_donors', 'blood_issues', 'case_references', 'complaints',
            'death_records', 'doctor_schedules', 'duty_rosters', 'expenses', 'floors', 'incomes', 'invoices',
            'ipd_admissions', 'lab_bills', 'leave_requests', 'medicine_batches', 'medicine_purchases',
            'opd_checkups', 'opd_visits', 'patients', 'payments', 'payrolls', 'pharmacy_sale_returns',
            'pharmacy_sales', 'phone_call_logs', 'postal_dispatches', 'prescriptions', 'staff', 'staff_attendances',
            'visitors',
        ];

        $rows = [];
        foreach ($tables as $table) {
            if (! Schema::hasTable($table) || ! Schema::hasColumn($table, 'branch_id')) {
                continue;
            }
            $nulls = DB::table($table)->whereNull('branch_id')->count();
            $rows[] = [$table, $nulls];
        }

        $this->table(['Table', 'NULL branch_id rows'], $rows);

        $backfill = $this->option('backfill');
        if ($backfill === null || $backfill === '') {
            return self::SUCCESS;
        }

        $branchId = (int) $backfill;
        $branchExists = Schema::hasTable('branches') && DB::table('branches')->where('id', $branchId)->exists();
        if (! $branchExists) {
            $this->error("Branch {$branchId} not found.");

            return self::FAILURE;
        }

        $apply = (bool) $this->option('apply');
        $this->line($apply ? "Applying backfill to branch {$branchId}..." : "Dry run only. Re-run with --apply to backfill to branch {$branchId}.");

        foreach ($rows as [$table, $nulls]) {
            if ($nulls === 0) {
                continue;
            }
            if ($apply) {
                $updated = DB::table($table)->whereNull('branch_id')->update(['branch_id' => $branchId]);
                $this->line("{$table}: updated {$updated}");
            } else {
                $this->line("{$table}: would update {$nulls}");
            }
        }

        return self::SUCCESS;
    }
}

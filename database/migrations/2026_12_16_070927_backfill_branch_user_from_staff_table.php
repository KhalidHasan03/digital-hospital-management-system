<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $rows = DB::table('staff')
            ->join('branches', 'branches.id', '=', 'staff.branch_id')
            ->whereNotNull('staff.user_id')
            ->whereNotNull('staff.branch_id')
            ->select('staff.user_id', 'staff.branch_id')
            ->orderBy('staff.user_id')
            ->orderBy('staff.branch_id')
            ->distinct()
            ->get();

        $now = now();
        $seenUsers = [];

        foreach ($rows as $row) {
            $exists = DB::table('branch_user')
                ->where('user_id', $row->user_id)
                ->where('branch_id', $row->branch_id)
                ->exists();

            if ($exists) {
                $seenUsers[$row->user_id] = true;

                continue;
            }

            $hasDefault = DB::table('branch_user')
                ->where('user_id', $row->user_id)
                ->where('is_default', true)
                ->exists();

            DB::table('branch_user')->insert([
                'user_id' => $row->user_id,
                'branch_id' => $row->branch_id,
                'is_active' => true,
                'is_default' => ! $hasDefault && ! isset($seenUsers[$row->user_id]),
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $seenUsers[$row->user_id] = true;
        }
    }

    public function down(): void
    {
        // Data backfill is intentionally non-destructive to rollback.
    }
};

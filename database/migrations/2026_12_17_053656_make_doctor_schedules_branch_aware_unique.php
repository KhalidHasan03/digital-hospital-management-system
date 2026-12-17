<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('doctor_schedules') || ! Schema::hasColumn('doctor_schedules', 'branch_id')) {
            return;
        }

        try {
            Schema::table('doctor_schedules', function (Blueprint $table) {
                $table->dropUnique(['doctor_id', 'weekday', 'shift_id']);
            });
        } catch (Throwable) {
            // Existing unique name may differ; continue with additive branch-aware unique.
        }

        try {
            Schema::table('doctor_schedules', function (Blueprint $table) {
                $table->unique(['doctor_id', 'branch_id', 'weekday', 'shift_id'], 'doctor_schedules_doctor_branch_weekday_shift_unique');
            });
        } catch (Throwable) {
            // If duplicates/null-branch legacy data prevent unique creation, keep app-level enforcement.
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('doctor_schedules')) {
            return;
        }

        try {
            Schema::table('doctor_schedules', function (Blueprint $table) {
                $table->dropUnique('doctor_schedules_doctor_branch_weekday_shift_unique');
            });
        } catch (Throwable) {
        }

        try {
            Schema::table('doctor_schedules', function (Blueprint $table) {
                $table->unique(['doctor_id', 'weekday', 'shift_id']);
            });
        } catch (Throwable) {
        }
    }
};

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

        $indexes = collect(Schema::getIndexes('doctor_schedules'));
        $legacyUnique = $indexes->first(fn (array $index) => $index['unique']
            && $index['columns'] === ['doctor_id', 'weekday', 'shift_id']);

        if ($legacyUnique) {
            // MySQL may be using this composite index to support the doctor_id
            // foreign key. Keep an equivalent leading-column index in place
            // before dropping it.
            $doctorIdIndexExists = $indexes->contains(fn (array $index) => ! $index['unique']
                && $index['columns'] === ['doctor_id']);

            if (! $doctorIdIndexExists) {
                Schema::table('doctor_schedules', function (Blueprint $table) {
                    $table->index('doctor_id', 'doctor_schedules_doctor_id_index');
                });
            }

            Schema::table('doctor_schedules', function (Blueprint $table) use ($legacyUnique) {
                $table->dropUnique($legacyUnique['name']);
            });
        }

        $branchUniqueExists = $indexes->contains(fn (array $index) => $index['unique']
            && $index['name'] === 'doctor_schedules_doctor_branch_weekday_shift_unique');

        if (! $branchUniqueExists) {
            Schema::table('doctor_schedules', function (Blueprint $table) {
                $table->unique(['doctor_id', 'branch_id', 'weekday', 'shift_id'], 'doctor_schedules_doctor_branch_weekday_shift_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('doctor_schedules')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('doctor_schedules'));

        $legacyUniqueExists = $indexes->contains(fn (array $index) => $index['unique']
            && $index['columns'] === ['doctor_id', 'weekday', 'shift_id']);

        if (! $legacyUniqueExists) {
            Schema::table('doctor_schedules', function (Blueprint $table) {
                $table->unique(['doctor_id', 'weekday', 'shift_id']);
            });
        }

        if ($indexes->contains(fn (array $index) => $index['name'] === 'doctor_schedules_doctor_branch_weekday_shift_unique')) {
            Schema::table('doctor_schedules', function (Blueprint $table) {
                $table->dropUnique('doctor_schedules_doctor_branch_weekday_shift_unique');
            });
        }
    }
};

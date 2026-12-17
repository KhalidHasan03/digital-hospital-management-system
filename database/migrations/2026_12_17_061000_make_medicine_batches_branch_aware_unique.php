<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('medicine_batches') || ! Schema::hasColumn('medicine_batches', 'branch_id')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('medicine_batches'));
        $legacyUnique = $indexes->first(fn (array $index) => $index['unique']
            && $index['columns'] === ['medicine_id', 'batch_no']);

        if ($legacyUnique) {
            Schema::table('medicine_batches', function (Blueprint $table) use ($legacyUnique) {
                $table->dropUnique($legacyUnique['name']);
            });
        }

        $branchUniqueExists = $indexes->contains(fn (array $index) => $index['unique']
            && $index['name'] === 'medicine_batches_branch_medicine_batch_unique');

        if (! $branchUniqueExists) {
            Schema::table('medicine_batches', function (Blueprint $table) {
                $table->unique(['branch_id', 'medicine_id', 'batch_no'], 'medicine_batches_branch_medicine_batch_unique');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('medicine_batches')) {
            return;
        }

        $indexes = collect(Schema::getIndexes('medicine_batches'));

        if ($indexes->contains(fn (array $index) => $index['name'] === 'medicine_batches_branch_medicine_batch_unique')) {
            Schema::table('medicine_batches', function (Blueprint $table) {
                $table->dropUnique('medicine_batches_branch_medicine_batch_unique');
            });
        }

        if (! $indexes->contains(fn (array $index) => $index['unique']
            && $index['columns'] === ['medicine_id', 'batch_no'])) {
            Schema::table('medicine_batches', function (Blueprint $table) {
                $table->unique(['medicine_id', 'batch_no']);
            });
        }
    }
};

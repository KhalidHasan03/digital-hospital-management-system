<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patient_branch_accesses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('access_type', 30)->default('granted');
            $table->foreignId('granted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('granted_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['patient_id', 'branch_id']);
            $table->index(['branch_id', 'patient_id']);
        });

        Schema::table('patient_record_access_logs', function (Blueprint $table) {
            if (! Schema::hasColumn('patient_record_access_logs', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('patient_id')->constrained()->nullOnDelete();
                $table->index(['branch_id', 'accessed_at']);
            }
        });

        // Preserve existing records: grant access to the patient's origin branch where known.
        if (Schema::hasTable('patients') && Schema::hasTable('patient_branch_accesses')) {
            $now = now();
            DB::table('patients')
                ->whereNotNull('branch_id')
                ->orderBy('id')
                ->select(['id', 'branch_id'])
                ->chunkById(200, function ($patients) use ($now) {
                    $rows = [];
                    foreach ($patients as $patient) {
                        $rows[] = [
                            'patient_id' => $patient->id,
                            'branch_id' => $patient->branch_id,
                            'access_type' => 'granted',
                            'granted_by' => null,
                            'granted_at' => $now,
                            'meta' => json_encode(['source' => 'phase_8_4_backfill_origin_branch']),
                            'created_at' => $now,
                            'updated_at' => $now,
                        ];
                    }

                    if ($rows !== []) {
                        DB::table('patient_branch_accesses')->insertOrIgnore($rows);
                    }
                });
        }
    }

    public function down(): void
    {
        Schema::table('patient_record_access_logs', function (Blueprint $table) {
            if (Schema::hasColumn('patient_record_access_logs', 'branch_id')) {
                $table->dropConstrainedForeignId('branch_id');
            }
        });

        Schema::dropIfExists('patient_branch_accesses');
    }
};

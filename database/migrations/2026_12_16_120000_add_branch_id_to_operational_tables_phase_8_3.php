<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ambulances', function (Blueprint $table) {
            if (! Schema::hasColumn('ambulances', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained()->nullOnDelete();
                $table->index('branch_id');
            }
        });

        Schema::table('floors', function (Blueprint $table) {
            if (! Schema::hasColumn('floors', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained()->nullOnDelete();
                $table->index('branch_id');
            }
        });

        Schema::table('bed_groups', function (Blueprint $table) {
            if (! Schema::hasColumn('bed_groups', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained()->nullOnDelete();
                $table->index('branch_id');
            }
        });

        Schema::table('beds', function (Blueprint $table) {
            if (! Schema::hasColumn('beds', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained()->nullOnDelete();
                $table->index('branch_id');
            }
        });

        Schema::table('doctor_schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('doctor_schedules', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained()->nullOnDelete();
                $table->index('branch_id');
            }
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            if (! Schema::hasColumn('prescriptions', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained()->nullOnDelete();
                $table->index('branch_id');
            }
        });

        Schema::table('opd_checkups', function (Blueprint $table) {
            if (! Schema::hasColumn('opd_checkups', 'branch_id')) {
                $table->foreignId('branch_id')->nullable()->after('id')->constrained()->nullOnDelete();
                $table->index('branch_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('opd_checkups', function (Blueprint $table) {
            if (Schema::hasColumn('opd_checkups', 'branch_id')) {
                $table->dropConstrainedForeignId('branch_id');
            }
        });

        Schema::table('prescriptions', function (Blueprint $table) {
            if (Schema::hasColumn('prescriptions', 'branch_id')) {
                $table->dropConstrainedForeignId('branch_id');
            }
        });

        Schema::table('doctor_schedules', function (Blueprint $table) {
            if (Schema::hasColumn('doctor_schedules', 'branch_id')) {
                $table->dropConstrainedForeignId('branch_id');
            }
        });

        Schema::table('beds', function (Blueprint $table) {
            if (Schema::hasColumn('beds', 'branch_id')) {
                $table->dropConstrainedForeignId('branch_id');
            }
        });

        Schema::table('bed_groups', function (Blueprint $table) {
            if (Schema::hasColumn('bed_groups', 'branch_id')) {
                $table->dropConstrainedForeignId('branch_id');
            }
        });

        Schema::table('floors', function (Blueprint $table) {
            if (Schema::hasColumn('floors', 'branch_id')) {
                $table->dropConstrainedForeignId('branch_id');
            }
        });

        Schema::table('ambulances', function (Blueprint $table) {
            if (Schema::hasColumn('ambulances', 'branch_id')) {
                $table->dropConstrainedForeignId('branch_id');
            }
        });
    }
};

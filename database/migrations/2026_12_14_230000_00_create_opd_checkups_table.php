<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opd_checkups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opd_visit_id')->constrained()->cascadeOnDelete();
            $table->foreignId('case_reference_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('staff')->restrictOnDelete();
            $table->string('checkup_no')->unique();
            $table->decimal('height_cm', 6, 2)->nullable();
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->string('bp', 20)->nullable();
            $table->string('pulse', 20)->nullable();
            $table->decimal('temperature', 5, 2)->nullable();
            $table->text('symptoms')->nullable();
            $table->text('findings')->nullable();
            $table->text('advice')->nullable();
            $table->date('next_visit_date')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opd_checkups');
    }
};

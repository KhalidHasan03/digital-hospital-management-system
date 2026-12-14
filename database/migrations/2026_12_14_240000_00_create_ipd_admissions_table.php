<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ipd_admissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ipd_no', 30)->unique();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('case_reference_id')->nullable()->constrained('case_references')->nullOnDelete();
            $table->foreignId('doctor_id')->constrained('staff')->restrictOnDelete();
            $table->dateTime('admission_at');
            $table->dateTime('discharge_at')->nullable();
            $table->string('status', 20)->default('admitted'); // admitted, discharged, cancelled
            $table->string('admission_type', 30)->nullable(); // planned/emergency
            $table->text('admission_reason')->nullable();
            $table->text('diagnosis')->nullable();
            $table->text('discharge_summary')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['patient_id', 'status']);
            $table->index(['doctor_id', 'admission_at']);
            $table->index('case_reference_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ipd_admissions');
    }
};

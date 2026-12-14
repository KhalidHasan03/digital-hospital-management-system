<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opd_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('opd_no')->unique();
            $table->foreignId('appointment_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('case_reference_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('staff')->restrictOnDelete();
            $table->dateTime('visit_at');
            $table->string('status', 20)->default('registered');
            $table->string('visit_type', 30)->default('opd');
            $table->decimal('consultation_fee', 12, 2)->default(0);
            $table->text('symptoms')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['doctor_id', 'visit_at']);
            $table->index(['patient_id', 'visit_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('opd_visits');
    }
};

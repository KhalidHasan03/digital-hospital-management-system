<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('birth_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('certificate_no')->unique();
            $table->string('child_name');
            $table->string('gender')->nullable();
            $table->dateTime('birth_at');
            $table->string('place')->nullable();
            $table->foreignId('mother_patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->string('father_name')->nullable();
            $table->foreignId('doctor_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('death_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('certificate_no')->unique();
            $table->foreignId('patient_id')->constrained('patients')->restrictOnDelete();
            $table->dateTime('death_at');
            $table->string('place')->nullable();
            $table->string('cause')->nullable();
            $table->foreignId('doctor_id')->nullable()->constrained('staff')->nullOnDelete();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['patient_id']);
        });

        Schema::create('referral_persons', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone')->nullable();
            $table->decimal('commission_percent', 5, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('referral_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('referral_person_id')->constrained('referral_persons')->restrictOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->decimal('invoice_amount', 12, 2);
            $table->decimal('commission_percent', 5, 2);
            $table->decimal('commission_amount', 12, 2);
            $table->string('status')->default('unpaid');
            $table->date('paid_at')->nullable();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_records');
        Schema::dropIfExists('referral_persons');
        Schema::dropIfExists('death_records');
        Schema::dropIfExists('birth_records');
    }
};

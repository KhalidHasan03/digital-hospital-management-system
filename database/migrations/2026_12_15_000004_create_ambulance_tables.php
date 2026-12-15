<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ambulances', function (Blueprint $table) {
            $table->id();
            $table->string('vehicle_number')->unique();
            $table->string('model')->nullable();
            $table->string('driver_name')->nullable();
            $table->string('driver_contact')->nullable();
            $table->string('status')->default('available');
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('ambulance_calls', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('case_reference');
            $table->foreignId('ambulance_id')->constrained('ambulances')->restrictOnDelete();
            $table->foreignId('patient_id')->nullable()->constrained('patients')->nullOnDelete();
            $table->string('patient_name')->nullable();
            $table->string('contact')->nullable();
            $table->string('pickup_point')->nullable();
            $table->string('destination')->nullable();
            $table->dateTime('call_at')->nullable();
            $table->decimal('charge', 12, 2)->default(0);
            $table->string('status')->default('scheduled');
            $table->foreignId('bill_id')->nullable()->constrained('bills')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('invoices')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['case_reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ambulance_calls');
        Schema::dropIfExists('ambulances');
    }
};

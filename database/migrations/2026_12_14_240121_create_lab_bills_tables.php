<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('bill_no', 30)->unique();
            $table->string('lab_type', 20); // pathology|radiology
            $table->foreignId('patient_id')->constrained()->restrictOnDelete();
            $table->foreignId('case_reference_id')->nullable()->constrained('case_references')->nullOnDelete();
            $table->foreignId('prescription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('doctor_id')->nullable()->constrained('staff')->nullOnDelete(); // referral doctor
            $table->boolean('tpa_enabled')->default(false);
            $table->foreignId('tpa_organization_id')->nullable()->constrained('tpa_organizations')->nullOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->date('bill_date');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('net_amount', 12, 2)->default(0);
            $table->string('status', 20)->default('pending'); // pending|collected|reported
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['lab_type', 'bill_date']);
        });

        Schema::create('lab_bill_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_bill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lab_test_id')->constrained()->restrictOnDelete();
            $table->string('test_name');
            $table->decimal('price', 12, 2)->default(0);
            $table->string('report_status', 20)->default('pending'); // pending|collected|reported
            $table->timestamp('collected_at')->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('result_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('lab_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lab_bill_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('lab_test_parameter_id')->nullable()->constrained()->nullOnDelete();
            $table->string('parameter_name');
            $table->string('reference_range')->nullable();
            $table->string('unit')->nullable();
            $table->string('result_value')->nullable();
            $table->string('remark')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_results');
        Schema::dropIfExists('lab_bill_items');
        Schema::dropIfExists('lab_bills');
    }
};

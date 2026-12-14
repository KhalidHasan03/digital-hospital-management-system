<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('patient_no', 30)->unique();
            $table->string('name');
            $table->string('guardian_name')->nullable();
            $table->string('gender', 20)->nullable();
            $table->date('dob')->nullable();
            $table->string('blood_group', 10)->nullable();
            $table->string('marital_status', 20)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('alt_phone', 30)->nullable();
            $table->string('email')->nullable();
            $table->text('address')->nullable();
            $table->string('national_id', 50)->nullable();
            $table->text('allergies')->nullable();
            $table->text('remarks')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('barcode_path')->nullable();
            $table->string('qr_code_path')->nullable();
            $table->foreignId('tpa_organization_id')->nullable()->constrained()->nullOnDelete();
            $table->string('tpa_member_no')->nullable();
            $table->date('tpa_validity')->nullable();
            $table->boolean('is_dead')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('username')->nullable()->unique();
            $table->string('password')->nullable();
            $table->rememberToken();
            $table->timestamps();
            $table->softDeletes();

            $table->index('name');
            $table->index('phone');
            $table->index('dob');
            $table->index(['name', 'phone', 'dob']);
            $table->index('is_active');
            $table->index('is_dead');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patients');
    }
};

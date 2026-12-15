<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('blood_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name', 10)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('blood_components', function (Blueprint $table) {
            $table->id();
            $table->string('name', 50)->unique();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('blood_donors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('donor_no', 30)->unique();
            $table->string('name');
            $table->foreignId('blood_group_id')->constrained()->restrictOnDelete();
            $table->string('gender', 20)->nullable();
            $table->date('dob')->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('address')->nullable();
            $table->date('last_donated_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('blood_donations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('blood_donor_id')->constrained()->restrictOnDelete();
            $table->foreignId('blood_group_id')->constrained()->restrictOnDelete();
            $table->date('donated_at');
            $table->string('bag_no', 50)->unique();
            $table->decimal('quantity_ml', 8, 2)->default(450);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('blood_bags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('blood_donation_id')->nullable()->constrained()->nullOnDelete();
            $table->string('bag_no', 50)->unique();
            $table->foreignId('blood_group_id')->constrained()->restrictOnDelete();
            $table->foreignId('blood_component_id')->constrained()->restrictOnDelete();
            $table->date('collected_at');
            $table->date('expiry_date');
            $table->string('status', 20)->default('available'); // available|issued|expired|discarded
            $table->decimal('quantity_ml', 8, 2)->default(450);
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['blood_group_id', 'status']);
            $table->index(['expiry_date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('blood_bags');
        Schema::dropIfExists('blood_donations');
        Schema::dropIfExists('blood_donors');
        Schema::dropIfExists('blood_components');
        Schema::dropIfExists('blood_groups');
    }
};

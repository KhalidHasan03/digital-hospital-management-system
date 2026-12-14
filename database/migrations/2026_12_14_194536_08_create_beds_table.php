<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('beds', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('bed_group_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bed_type_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('daily_charge', 12, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['bed_group_id', 'name']);
            $table->index(['status', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('beds');
    }
};

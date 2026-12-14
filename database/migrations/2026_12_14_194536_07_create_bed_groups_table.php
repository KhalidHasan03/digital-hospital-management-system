<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bed_groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('floor_id')->constrained()->cascadeOnDelete();
            $table->foreignId('bed_type_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['floor_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bed_groups');
    }
};

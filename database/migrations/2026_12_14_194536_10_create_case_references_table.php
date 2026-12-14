<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('case_references', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('case_no', 30)->unique();
            $table->foreignId('patient_id')->constrained()->cascadeOnDelete();
            $table->string('type', 20); // opd/ipd/casualty
            $table->timestamp('opened_at');
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['patient_id', 'type']);
            $table->index('opened_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('case_references');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('charges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('charge_category_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('code', 50)->nullable()->unique();
            $table->decimal('standard_charge', 12, 2)->default(0);
            $table->decimal('tax_percent', 5, 2)->default(0);
            $table->decimal('tpa_charge', 12, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['charge_category_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('charges');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('medicines', function (Blueprint $table) {
            $table->unsignedInteger('reorder_level')->default(0)->after('min_stock_level');
        });
        Schema::table('pharmacy_sales', function (Blueprint $table) {
            $table->foreignId('prescription_id')->nullable()->after('case_reference_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pharmacy_sales', function (Blueprint $table) {
            $table->dropConstrainedForeignId('prescription_id');
        });
        Schema::table('medicines', function (Blueprint $table) {
            $table->dropColumn('reorder_level');
        });
    }
};

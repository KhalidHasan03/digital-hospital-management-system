<?php

namespace Database\Seeders;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineCompany;
use Illuminate\Database\Seeder;

class DemoPhase5Seeder extends Seeder
{
    public function run(): void
    {
        $cat = MedicineCategory::firstOrCreate(['name' => 'Tablet'], ['is_active' => true]);
        $company = MedicineCompany::firstOrCreate(['name' => 'Demo Pharma'], ['is_active' => true]);

        $med = Medicine::firstOrCreate(
            ['name' => 'Paracetamol 500mg'],
            [
                'medicine_category_id' => $cat->id,
                'medicine_company_id' => $company->id,
                'generic_name' => 'Paracetamol',
                'unit' => 'tab',
                'selling_price' => 2.00,
                'tax_percent' => 0,
                'min_stock_level' => 10,
                'is_active' => true,
            ]
        );

        MedicineBatch::firstOrCreate(
            ['medicine_id' => $med->id, 'batch_no' => 'PARA-001'],
            [
                'expiry_date' => now()->addYear()->toDateString(),
                'purchase_price' => 1.00,
                'sale_price' => 2.00,
                'tax_percent' => 0,
                'stock_qty' => 500,
                'sold_qty' => 0,
                'is_active' => true,
            ]
        );
    }
}

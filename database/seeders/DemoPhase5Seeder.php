<?php

namespace Database\Seeders;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineCompany;
use App\Models\Supplier;
use Illuminate\Database\Seeder;

class DemoPhase5Seeder extends Seeder
{
    public function run(): void
    {
        $cat = MedicineCategory::firstOrCreate(['name' => 'Tablet'], ['is_active' => true]);
        $company = MedicineCompany::firstOrCreate(['name' => 'Demo Pharma'], ['is_active' => true]);
        Supplier::firstOrCreate(['name' => 'MediSupply Ltd'], ['contact_person' => 'Sales', 'phone' => '01700000000', 'is_active' => true]);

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
                'reorder_level' => 20,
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

        $low = Medicine::firstOrCreate(
            ['name' => 'Amoxicillin 250mg'],
            [
                'medicine_category_id' => $cat->id,
                'medicine_company_id' => $company->id,
                'generic_name' => 'Amoxicillin',
                'unit' => 'cap',
                'selling_price' => 5.00,
                'tax_percent' => 0,
                'min_stock_level' => 20,
                'reorder_level' => 30,
                'is_active' => true,
            ]
        );
        MedicineBatch::firstOrCreate(
            ['medicine_id' => $low->id, 'batch_no' => 'AMX-LOW'],
            [
                'expiry_date' => now()->addMonths(6)->toDateString(),
                'purchase_price' => 3.00,
                'sale_price' => 5.00,
                'tax_percent' => 0,
                'stock_qty' => 10,
                'sold_qty' => 0,
                'is_active' => true,
            ]
        );
        MedicineBatch::firstOrCreate(
            ['medicine_id' => $med->id, 'batch_no' => 'PARA-NEAR'],
            [
                'expiry_date' => now()->addDays(10)->toDateString(),
                'purchase_price' => 1.00,
                'sale_price' => 2.00,
                'tax_percent' => 0,
                'stock_qty' => 50,
                'sold_qty' => 0,
                'is_active' => true,
            ]
        );
    }
}

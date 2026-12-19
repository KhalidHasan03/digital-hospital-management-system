<?php

use App\Models\BloodBag;
use App\Models\BloodComponent;
use App\Models\BloodGroup;
use App\Models\Branch;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineCompany;

it('marks expired blood bags and medicine batches', function () {
    $branch = Branch::create(['name' => 'Main', 'code' => 'MAIN', 'is_active' => true]);
    $group = BloodGroup::create(['name' => 'O+', 'is_active' => true]);
    $component = BloodComponent::create(['name' => 'Whole Blood', 'is_active' => true]);

    BloodBag::create([
        'branch_id' => $branch->id,
        'bag_no' => 'BAG-1',
        'blood_group_id' => $group->id,
        'blood_component_id' => $component->id,
        'collected_at' => now()->subDays(40)->toDateString(),
        'expiry_date' => now()->subDay()->toDateString(),
        'status' => 'available',
        'quantity_ml' => 450,
    ]);

    $cat = MedicineCategory::create(['name' => 'Tab', 'is_active' => true]);
    $co = MedicineCompany::create(['name' => 'Co', 'is_active' => true]);
    $medicine = Medicine::create(['medicine_category_id' => $cat->id, 'medicine_company_id' => $co->id, 'name' => 'Med', 'unit' => 'tab', 'selling_price' => 5, 'tax_percent' => 0, 'min_stock_level' => 0, 'reorder_level' => 1, 'is_active' => true]);
    MedicineBatch::create([
        'branch_id' => $branch->id,
        'medicine_id' => $medicine->id,
        'batch_no' => 'B1',
        'expiry_date' => now()->subDay()->toDateString(),
        'purchase_price' => 1,
        'sale_price' => 2,
        'tax_percent' => 0,
        'stock_qty' => 10,
        'sold_qty' => 0,
        'is_active' => true,
    ]);

    $this->artisan('hospital:mark-expired-stock')->assertExitCode(0);

    expect(BloodBag::query()->first()->status)->toBe('expired');
    expect(MedicineBatch::query()->first()->is_active)->toBeFalse();
});

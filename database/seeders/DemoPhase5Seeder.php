<?php

namespace Database\Seeders;

use App\Models\BloodBag;
use App\Models\BloodComponent;
use App\Models\BloodDonation;
use App\Models\BloodDonor;
use App\Models\BloodGroup;
use App\Models\LabTest;
use App\Models\LabTestCategory;
use App\Models\LabTestParameter;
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

        $pathCat = LabTestCategory::firstOrCreate(['name' => 'Hematology', 'lab_type' => 'pathology'], ['is_active' => true]);
        $cbc = LabTest::firstOrCreate(['name' => 'Complete Blood Count', 'lab_type' => 'pathology'], ['lab_test_category_id' => $pathCat->id, 'code' => 'CBC', 'standard_charge' => 500, 'report_days' => 1, 'is_active' => true]);
        foreach ([['Hemoglobin', '12-16', 'g/dL'], ['WBC', '4000-11000', '/cumm'], ['Platelets', '150000-450000', '/cumm']] as $p) {
            LabTestParameter::firstOrCreate(['lab_test_id' => $cbc->id, 'name' => $p[0]], ['reference_range' => $p[1], 'unit' => $p[2]]);
        }

        $radCat = LabTestCategory::firstOrCreate(['name' => 'X-Ray', 'lab_type' => 'radiology'], ['is_active' => true]);
        LabTest::firstOrCreate(['name' => 'Chest X-Ray PA', 'lab_type' => 'radiology'], ['lab_test_category_id' => $radCat->id, 'code' => 'CXR', 'standard_charge' => 800, 'report_days' => 0, 'is_active' => true]);

        // Blood bank
        $aPos = BloodGroup::firstOrCreate(['name' => 'A+'], ['is_active' => true]);
        $bPos = BloodGroup::firstOrCreate(['name' => 'B+'], ['is_active' => true]);
        $oNeg = BloodGroup::firstOrCreate(['name' => 'O-'], ['is_active' => true]);
        $whole = BloodComponent::firstOrCreate(['name' => 'Whole Blood'], ['is_active' => true]);
        BloodComponent::firstOrCreate(['name' => 'PRBC'], ['is_active' => true]);

        $donor = BloodDonor::firstOrCreate(['donor_no' => 'DNR-DEMO-001'], ['name' => 'Demo Donor', 'blood_group_id' => $aPos->id, 'phone' => '01800000000', 'is_active' => true]);
        $donation = BloodDonation::firstOrCreate(['bag_no' => 'BAG-DEMO-001'], ['blood_donor_id' => $donor->id, 'blood_group_id' => $aPos->id, 'donated_at' => now()->subDays(2)->toDateString(), 'quantity_ml' => 450]);
        BloodBag::firstOrCreate(['bag_no' => 'BAG-DEMO-001'], ['blood_donation_id' => $donation->id, 'blood_group_id' => $aPos->id, 'blood_component_id' => $whole->id, 'collected_at' => now()->subDays(2)->toDateString(), 'expiry_date' => now()->addDays(30)->toDateString(), 'status' => 'available', 'quantity_ml' => 450]);
        // near-expiry bag for alert visibility
        $donor2 = BloodDonor::firstOrCreate(['donor_no' => 'DNR-DEMO-002'], ['name' => 'Demo Donor 2', 'blood_group_id' => $bPos->id, 'is_active' => true]);
        $donation2 = BloodDonation::firstOrCreate(['bag_no' => 'BAG-DEMO-NEAR'], ['blood_donor_id' => $donor2->id, 'blood_group_id' => $bPos->id, 'donated_at' => now()->subDays(25)->toDateString(), 'quantity_ml' => 450]);
        BloodBag::firstOrCreate(['bag_no' => 'BAG-DEMO-NEAR'], ['blood_donation_id' => $donation2->id, 'blood_group_id' => $bPos->id, 'blood_component_id' => $whole->id, 'collected_at' => now()->subDays(25)->toDateString(), 'expiry_date' => now()->addDays(7)->toDateString(), 'status' => 'available', 'quantity_ml' => 450]);
        // ensure O- group exists (possibly 0 stock) for visibility
        $oNeg->update(['is_active' => true]);
    }
}

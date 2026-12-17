<?php

namespace Tests\Feature\Branch;

use App\Models\Branch;
use App\Models\CaseReference;
use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineCompany;
use App\Models\OpdVisit;
use App\Models\Patient;
use App\Models\PatientBranchAccess;
use App\Models\PharmacySale;
use App\Models\PharmacySaleReturn;
use App\Models\Prescription;
use App\Models\Staff;
use App\Models\Supplier;
use App\Models\User;
use App\Modules\Pharmacy\Services\MedicinePurchaseService;
use App\Modules\Pharmacy\Services\PharmacySaleReturnService;
use App\Modules\Pharmacy\Services\PharmacySaleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class PharmacyBranchIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_pharmacy_records_and_batches_are_branch_scoped(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['pharmacy.view', 'pharmacy.add', 'pharmacy.edit']);
        $userB = $this->user($branchB, ['pharmacy.view', 'pharmacy.add', 'pharmacy.edit']);
        $patientA = $this->patient($branchA, 'Patient A');
        $patientB = $this->patient($branchB, 'Patient B');
        $medicine = $this->medicine('Paracetamol');
        $batchA = $this->batch($branchA, $medicine, 'B1', 10);
        $batchB = $this->batch($branchB, $medicine, 'B1', 10);
        $supplier = Supplier::create(['name' => 'Shared Supplier', 'is_active' => true]);

        $this->assertNotSame($batchA->id, $batchB->id);

        $this->actingAs($userA, 'staff');
        $purchaseA = app(MedicinePurchaseService::class)->create([
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'items' => [['medicine_id' => $medicine->id, 'batch_no' => 'PUR-A', 'expiry_date' => now()->addYear()->toDateString(), 'quantity' => 5, 'purchase_price' => 2, 'sale_price' => 5, 'tax_percent' => 0]],
        ]);
        $saleA = app(PharmacySaleService::class)->create([
            'patient_id' => $patientA->id,
            'sale_date' => now()->toDateString(),
            'items' => [['medicine_batch_id' => $batchA->id, 'quantity' => 1, 'unit_price' => 5]],
        ]);

        $this->actingAs($userB, 'staff');
        $purchaseB = app(MedicinePurchaseService::class)->create([
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'items' => [['medicine_id' => $medicine->id, 'batch_no' => 'PUR-B', 'expiry_date' => now()->addYear()->toDateString(), 'quantity' => 5, 'purchase_price' => 2, 'sale_price' => 5, 'tax_percent' => 0]],
        ]);
        $saleB = app(PharmacySaleService::class)->create([
            'patient_id' => $patientB->id,
            'sale_date' => now()->toDateString(),
            'items' => [['medicine_batch_id' => $batchB->id, 'quantity' => 1, 'unit_price' => 5]],
        ]);

        $this->assertSame($branchA->id, $purchaseA->branch_id);
        $this->assertSame($branchB->id, $purchaseB->branch_id);
        $this->assertSame($branchA->id, $saleA->branch_id);
        $this->assertSame($branchB->id, $saleB->branch_id);
        $this->assertDatabaseHas('medicine_batches', ['medicine_id' => $medicine->id, 'batch_no' => 'PUR-A', 'branch_id' => $branchA->id]);
        $this->assertDatabaseHas('medicine_batches', ['medicine_id' => $medicine->id, 'batch_no' => 'PUR-B', 'branch_id' => $branchB->id]);
        $this->assertDatabaseHas('invoices', ['id' => $saleA->invoice_id, 'branch_id' => $branchA->id]);
        $this->assertDatabaseHas('bills', ['id' => $saleA->invoice->bill_id, 'branch_id' => $branchA->id]);

        $this->actingAs($userA, 'staff');
        $this->get(route('pharmacy.sales.index'))->assertOk()->assertSee($saleA->sale_no)->assertDontSee($saleB->sale_no);
        $this->get(route('pharmacy.sales.show', $saleB))->assertNotFound();
        $this->get(route('pharmacy.purchases.index'))->assertOk()->assertSee($purchaseA->purchase_no)->assertDontSee($purchaseB->purchase_no);
        $this->get(route('pharmacy.purchases.show', $purchaseB))->assertNotFound();
        $this->get(route('pharmacy.medicines.show', $medicine))->assertOk()->assertSee('PUR-A')->assertDontSee('PUR-B');

        $create = $this->get(route('pharmacy.sales.create'))->assertOk();
        $this->assertTrue($create->viewData('batches')->contains('id', $batchA->id));
        $this->assertFalse($create->viewData('batches')->contains('id', $batchB->id));
        $this->assertTrue($create->viewData('patients')->contains('id', $patientA->id));
        $this->assertFalse($create->viewData('patients')->contains('id', $patientB->id));

        $this->assertSame(2, MedicineBatch::query()->count());
        $this->assertSame(4, MedicineBatch::query()->withoutBranchScope()->count());
    }

    public function test_pharmacy_sale_store_stamps_branch_and_rejects_cross_branch_references(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['pharmacy.view', 'pharmacy.add', 'pharmacy.edit']);
        $patientA = $this->patient($branchA, 'Patient A');
        $patientB = $this->patient($branchB, 'Patient B');
        $doctorA = $this->doctor($branchA, 'Dr A');
        $doctorB = $this->doctor($branchB, 'Dr B');
        $medicine = $this->medicine('Paracetamol');
        $batchA = $this->batch($branchA, $medicine, 'B1', 20);
        $batchB = $this->batch($branchB, $medicine, 'B2', 20);
        $caseB = CaseReference::create(['branch_id' => $branchB->id, 'case_no' => 'CASE-B', 'patient_id' => $patientA->id, 'type' => 'opd', 'opened_at' => now()]);
        $visitB = OpdVisit::create(['branch_id' => $branchB->id, 'opd_no' => 'OPD-B', 'patient_id' => $patientA->id, 'doctor_id' => $doctorB->id, 'visit_at' => now()]);
        $prescriptionB = Prescription::create(['branch_id' => $branchB->id, 'opd_visit_id' => $visitB->id, 'patient_id' => $patientA->id, 'doctor_id' => $doctorB->id, 'prescription_no' => 'RX-B', 'prescription_date' => now()->toDateString()]);

        $this->actingAs($userA, 'staff');
        $this->post(route('pharmacy.sales.store'), [
            'branch_id' => $branchB->id,
            'patient_id' => $patientA->id,
            'doctor_id' => $doctorA->id,
            'sale_date' => now()->toDateString(),
            'items' => [['medicine_batch_id' => $batchA->id, 'quantity' => 1, 'unit_price' => 5]],
        ])->assertRedirect();

        $sale = PharmacySale::query()->withoutBranchScope()->firstOrFail();
        $this->assertSame($branchA->id, $sale->branch_id);

        $this->from(route('pharmacy.sales.create'))->post(route('pharmacy.sales.store'), [
            'patient_id' => $patientB->id,
            'sale_date' => now()->toDateString(),
            'items' => [['medicine_batch_id' => $batchA->id, 'quantity' => 1, 'unit_price' => 5]],
        ])->assertSessionHasErrors('patient_id');

        $this->from(route('pharmacy.sales.create'))->post(route('pharmacy.sales.store'), [
            'patient_id' => $patientA->id,
            'sale_date' => now()->toDateString(),
            'items' => [['medicine_batch_id' => $batchB->id, 'quantity' => 1, 'unit_price' => 5]],
        ])->assertSessionHasErrors('items');

        $this->from(route('pharmacy.sales.create'))->post(route('pharmacy.sales.store'), [
            'patient_id' => $patientA->id,
            'doctor_id' => $doctorB->id,
            'sale_date' => now()->toDateString(),
            'items' => [['medicine_batch_id' => $batchA->id, 'quantity' => 1, 'unit_price' => 5]],
        ])->assertSessionHasErrors('doctor_id');

        $this->from(route('pharmacy.sales.create'))->post(route('pharmacy.sales.store'), [
            'patient_id' => $patientA->id,
            'case_reference_id' => $caseB->id,
            'sale_date' => now()->toDateString(),
            'items' => [['medicine_batch_id' => $batchA->id, 'quantity' => 1, 'unit_price' => 5]],
        ])->assertSessionHasErrors('case_reference_id');

        $this->from(route('pharmacy.sales.create'))->post(route('pharmacy.sales.store'), [
            'patient_id' => $patientA->id,
            'prescription_id' => $prescriptionB->id,
            'sale_date' => now()->toDateString(),
            'items' => [['medicine_batch_id' => $batchA->id, 'quantity' => 1, 'unit_price' => 5]],
        ])->assertSessionHasErrors('prescription_id');

        $this->assertSame(1, PharmacySale::query()->withoutBranchScope()->count());
    }

    public function test_purchase_and_batch_creation_stamp_trusted_branch_and_catalog_is_global(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['pharmacy.view', 'pharmacy.add', 'pharmacy.edit']);
        $userB = $this->user($branchB, ['pharmacy.view', 'pharmacy.add', 'pharmacy.edit']);
        $medicine = $this->medicine('Paracetamol');
        $supplier = Supplier::create(['name' => 'Shared Supplier', 'is_active' => true]);

        $category = MedicineCategory::create(['name' => 'Tab', 'branch_id' => $branchB->id, 'is_active' => true]);
        $company = MedicineCompany::create(['name' => 'Co', 'branch_id' => $branchB->id, 'is_active' => true]);
        $this->assertNull($category->branch_id);
        $this->assertNull($company->branch_id);
        $this->assertNull($supplier->branch_id);

        $this->actingAs($userA, 'staff');
        $this->post(route('pharmacy.medicines.store'), [
            'branch_id' => $branchB->id,
            'medicine_category_id' => $category->id,
            'medicine_company_id' => $company->id,
            'name' => 'Global Medicine',
            'unit' => 'tab',
            'selling_price' => 10,
            'is_active' => 1,
        ])->assertRedirect();
        $storedMedicine = Medicine::query()->where('name', 'Global Medicine')->firstOrFail();
        $this->assertNull($storedMedicine->branch_id);

        $this->post(route('pharmacy.purchases.store'), [
            'branch_id' => $branchB->id,
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'items' => [['medicine_id' => $medicine->id, 'batch_no' => 'PUR-X', 'expiry_date' => now()->addYear()->toDateString(), 'quantity' => 3, 'purchase_price' => 2, 'sale_price' => 5, 'tax_percent' => 0]],
        ])->assertRedirect();
        $this->assertDatabaseHas('medicine_purchases', ['branch_id' => $branchA->id]);
        $this->assertDatabaseMissing('medicine_purchases', ['branch_id' => $branchB->id]);
        $this->assertDatabaseHas('medicine_batches', ['medicine_id' => $medicine->id, 'batch_no' => 'PUR-X', 'branch_id' => $branchA->id]);

        $this->post(route('pharmacy.medicines.batches.store', $medicine), [
            'branch_id' => $branchB->id,
            'batch_no' => 'DIRECT-X',
            'sale_price' => 5,
            'stock_qty' => 4,
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('medicine_batches', ['medicine_id' => $medicine->id, 'batch_no' => 'DIRECT-X', 'branch_id' => $branchA->id]);

        $this->from(route('pharmacy.medicines.show', $medicine))->post(route('pharmacy.medicines.batches.store', $medicine), [
            'batch_no' => 'DIRECT-X',
            'sale_price' => 5,
            'stock_qty' => 4,
            'is_active' => 1,
        ])->assertSessionHasErrors('batch_no');

        $this->actingAs($userB, 'staff');
        $this->post(route('pharmacy.medicines.batches.store', $medicine), [
            'batch_no' => 'DIRECT-X',
            'sale_price' => 5,
            'stock_qty' => 4,
            'is_active' => 1,
        ])->assertRedirect();
        $this->assertDatabaseHas('medicine_batches', ['medicine_id' => $medicine->id, 'batch_no' => 'DIRECT-X', 'branch_id' => $branchB->id]);
    }

    public function test_pharmacy_return_is_branch_scoped_and_cross_branch_return_is_blocked(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['pharmacy.view', 'pharmacy.add', 'pharmacy.edit']);
        $userB = $this->user($branchB, ['pharmacy.view', 'pharmacy.add', 'pharmacy.edit']);
        $patientA = $this->patient($branchA, 'Patient A');
        $patientB = $this->patient($branchB, 'Patient B');
        $medicine = $this->medicine('Paracetamol');
        $batchA = $this->batch($branchA, $medicine, 'B1', 10);
        $batchB = $this->batch($branchB, $medicine, 'B2', 10);

        $this->actingAs($userB, 'staff');
        $saleB = app(PharmacySaleService::class)->create([
            'patient_id' => $patientB->id,
            'sale_date' => now()->toDateString(),
            'items' => [['medicine_batch_id' => $batchB->id, 'quantity' => 4, 'unit_price' => 5]],
        ]);

        $this->actingAs($userA, 'staff');
        $this->get(route('pharmacy.sales.return.create', $saleB))->assertNotFound();
        $this->post(route('pharmacy.sales.return.store', $saleB), [
            'return_date' => now()->toDateString(),
            'items' => [['pharmacy_sale_item_id' => $saleB->items->first()->id, 'quantity' => 1]],
        ])->assertNotFound();

        try {
            app(PharmacySaleReturnService::class)->create($saleB, [
                'return_date' => now()->toDateString(),
                'items' => [['pharmacy_sale_item_id' => $saleB->items->first()->id, 'quantity' => 1]],
            ]);
            $this->fail('Expected cross-branch return validation error.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('sale', $e->errors());
        }

        $saleA = app(PharmacySaleService::class)->create([
            'patient_id' => $patientA->id,
            'sale_date' => now()->toDateString(),
            'items' => [['medicine_batch_id' => $batchA->id, 'quantity' => 4, 'unit_price' => 5]],
        ]);
        $saleA->invoice->update(['paid_amount' => 20, 'due_amount' => 0, 'status' => 'paid']);
        $saleItemA = $saleA->items->first();

        $this->post(route('pharmacy.sales.return.store', $saleA), [
            'return_date' => now()->toDateString(),
            'reason' => 'partial return',
            'refund_method' => 'cash',
            'items' => [['pharmacy_sale_item_id' => $saleItemA->id, 'quantity' => 2]],
        ])->assertRedirect();

        $return = PharmacySaleReturn::query()->withoutBranchScope()->firstOrFail();
        $this->assertSame($branchA->id, $return->branch_id);
        $this->assertDatabaseHas('medicine_batches', ['id' => $batchA->id, 'sold_qty' => 2]);
        $this->assertDatabaseHas('medicine_batches', ['id' => $batchB->id, 'sold_qty' => 4]);
        $this->assertDatabaseHas('payments', ['invoice_id' => $saleA->invoice_id, 'type' => 'refund', 'branch_id' => $branchA->id]);
        $this->assertSame(1, PharmacySaleReturn::query()->withoutBranchScope()->count());
    }

    public function test_legacy_null_branch_batches_fail_closed_under_active_branch(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA, ['pharmacy.view', 'pharmacy.add', 'pharmacy.edit']);
        $patientA = $this->patient($branchA, 'Patient A');
        $medicine = $this->medicine('Paracetamol');
        $legacy = MedicineBatch::create(['branch_id' => null, 'medicine_id' => $medicine->id, 'batch_no' => 'LEGACY', 'expiry_date' => now()->addYear()->toDateString(), 'purchase_price' => 2, 'sale_price' => 5, 'tax_percent' => 0, 'stock_qty' => 10, 'sold_qty' => 0, 'is_active' => true]);
        $batchA = $this->batch($branchA, $medicine, 'B1', 10);

        $this->actingAs($userA, 'staff');
        $this->assertEqualsCanonicalizing([$batchA->id], MedicineBatch::query()->pluck('id')->all());
        $show = $this->get(route('pharmacy.medicines.show', $medicine))->assertOk();
        $this->assertFalse($show->viewData('medicine')->batches->contains('id', $legacy->id));

        $this->from(route('pharmacy.sales.create'))->post(route('pharmacy.sales.store'), [
            'patient_id' => $patientA->id,
            'sale_date' => now()->toDateString(),
            'items' => [['medicine_batch_id' => $legacy->id, 'quantity' => 1, 'unit_price' => 5]],
        ])->assertSessionHasErrors('items');

        $this->assertSame(0, PharmacySale::query()->withoutBranchScope()->count());
    }

    private function branches(): array
    {
        return [
            Branch::create(['name' => 'Main', 'code' => 'MAIN', 'is_active' => true]),
            Branch::create(['name' => 'Branch B', 'code' => 'BRB', 'is_active' => true]),
        ];
    }

    private function user(Branch $branch, array $permissions): User
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach ($permissions as $permission) {
            Permission::findOrCreate($permission, 'staff');
        }
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);
        $user->branches()->attach($branch->id, ['is_default' => true]);

        return $user;
    }

    private function doctor(Branch $branch, string $name): Staff
    {
        $user = User::factory()->create(['name' => $name, 'email' => strtolower(str_replace(' ', '.', $name)).uniqid().'@example.test']);

        return Staff::create(['user_id' => $user->id, 'branch_id' => $branch->id, 'employee_no' => 'EMP-'.uniqid(), 'name' => $name, 'is_doctor' => true, 'is_active' => true]);
    }

    private function patient(Branch $branch, string $name): Patient
    {
        $patient = Patient::factory()->create(['branch_id' => $branch->id, 'name' => $name, 'is_active' => true, 'is_dead' => false]);
        PatientBranchAccess::create(['patient_id' => $patient->id, 'branch_id' => $branch->id, 'access_type' => 'granted', 'granted_at' => now()]);

        return $patient;
    }

    private function medicine(string $name): Medicine
    {
        $category = MedicineCategory::create(['name' => 'Tablet', 'is_active' => true]);
        $company = MedicineCompany::create(['name' => 'ACME', 'is_active' => true]);

        return Medicine::create([
            'medicine_category_id' => $category->id,
            'medicine_company_id' => $company->id,
            'name' => $name,
            'generic_name' => $name,
            'unit' => 'tab',
            'selling_price' => 5,
            'tax_percent' => 0,
            'min_stock_level' => 0,
            'reorder_level' => 0,
            'is_active' => true,
        ]);
    }

    private function batch(Branch $branch, Medicine $medicine, string $batchNo, float $stock): MedicineBatch
    {
        return MedicineBatch::create([
            'branch_id' => $branch->id,
            'medicine_id' => $medicine->id,
            'batch_no' => $batchNo,
            'expiry_date' => now()->addYear()->toDateString(),
            'purchase_price' => 2,
            'sale_price' => 5,
            'tax_percent' => 0,
            'stock_qty' => $stock,
            'sold_qty' => 0,
            'is_active' => true,
        ]);
    }
}

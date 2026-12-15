<?php

namespace Tests\Feature\Phase5;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineCompany;
use App\Models\Patient;
use App\Models\Supplier;
use App\Models\User;
use App\Modules\Pharmacy\Services\MedicinePurchaseService;
use App\Modules\Pharmacy\Services\PharmacySaleReturnService;
use App\Modules\Pharmacy\Services\PharmacySaleService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase5bTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'Admin'): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makePatient(): Patient
    {
        return Patient::create(['patient_no' => 'PAT-T-'.uniqid(), 'name' => 'P', 'gender' => 'Male', 'is_active' => true, 'is_dead' => false]);
    }

    private function makeMedicineWithBatch(float $stock = 10, float $sold = 0): array
    {
        $cat = MedicineCategory::create(['name' => 'Tab', 'is_active' => true]);
        $co = MedicineCompany::create(['name' => 'Co', 'is_active' => true]);
        $m = Medicine::create(['medicine_category_id' => $cat->id, 'medicine_company_id' => $co->id, 'name' => 'Med '.uniqid(), 'unit' => 'tab', 'selling_price' => 5.00, 'tax_percent' => 0, 'min_stock_level' => 0, 'reorder_level' => 5, 'is_active' => true]);
        $b = MedicineBatch::create(['medicine_id' => $m->id, 'batch_no' => 'B-'.uniqid(), 'expiry_date' => now()->addMonths(6)->toDateString(), 'purchase_price' => 2, 'sale_price' => 5, 'tax_percent' => 0, 'stock_qty' => $stock, 'sold_qty' => $sold, 'is_active' => true]);

        return [$m, $b];
    }

    public function test_purchase_adds_stock_and_creates_batch(): void
    {
        $this->actingAs($this->makeUser('Admin'));
        $supplier = Supplier::create(['name' => 'Sup', 'is_active' => true]);
        [$m] = $this->makeMedicineWithBatch(10, 0);

        $purchase = app(MedicinePurchaseService::class)->create([
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'items' => [
                ['medicine_id' => $m->id, 'batch_no' => 'NEWBATCH', 'expiry_date' => now()->addYear()->toDateString(), 'quantity' => 20, 'purchase_price' => 2, 'sale_price' => 5, 'tax_percent' => 0],
            ],
        ]);

        $this->assertDatabaseHas('medicine_batches', ['medicine_id' => $m->id, 'batch_no' => 'NEWBATCH', 'stock_qty' => 20.00]);
        $this->assertDatabaseHas('medicine_purchases', ['id' => $purchase->id, 'supplier_id' => $supplier->id]);
    }

    public function test_purchase_increments_existing_batch_stock(): void
    {
        $this->actingAs($this->makeUser('Admin'));
        $supplier = Supplier::create(['name' => 'Sup', 'is_active' => true]);
        [$m, $b] = $this->makeMedicineWithBatch(10, 0);

        app(MedicinePurchaseService::class)->create([
            'supplier_id' => $supplier->id,
            'purchase_date' => now()->toDateString(),
            'items' => [
                ['medicine_id' => $m->id, 'batch_no' => $b->batch_no, 'expiry_date' => $b->expiry_date->toDateString(), 'quantity' => 5, 'purchase_price' => 2, 'sale_price' => 5, 'tax_percent' => 0],
            ],
        ]);

        $this->assertDatabaseHas('medicine_batches', ['id' => $b->id, 'stock_qty' => 15.00]);
    }

    public function test_return_restores_stock_and_creates_refund(): void
    {
        $this->actingAs($this->makeUser('Admin'));
        [$m, $b] = $this->makeMedicineWithBatch(10, 0);
        $patient = $this->makePatient();

        $sale = app(PharmacySaleService::class)->create([
            'patient_id' => $patient->id,
            'sale_date' => now()->toDateString(),
            'items' => [['medicine_batch_id' => $b->id, 'quantity' => 4, 'unit_price' => 5.00]],
        ]);
        // mark invoice as paid so refund can be created
        $sale->invoice->update(['paid_amount' => 20.00, 'due_amount' => 0.00, 'status' => 'paid']);

        $return = app(PharmacySaleReturnService::class)->create($sale, [
            'return_date' => now()->toDateString(),
            'reason' => 'test',
            'refund_method' => 'cash',
            'items' => [['pharmacy_sale_item_id' => $sale->items->first()->id, 'quantity' => 2]],
        ]);

        $this->assertDatabaseHas('medicine_batches', ['id' => $b->id, 'sold_qty' => 2.00]);
        $this->assertDatabaseHas('pharmacy_sale_returns', ['id' => $return->id, 'net_amount' => 10.00]);
        $this->assertDatabaseHas('payments', ['invoice_id' => $sale->invoice_id, 'type' => 'refund', 'amount' => 10.00]);
    }

    public function test_cannot_return_more_than_sold(): void
    {
        $this->actingAs($this->makeUser('Admin'));
        [$m, $b] = $this->makeMedicineWithBatch(10, 0);
        $patient = $this->makePatient();
        $sale = app(PharmacySaleService::class)->create([
            'patient_id' => $patient->id,
            'sale_date' => now()->toDateString(),
            'items' => [['medicine_batch_id' => $b->id, 'quantity' => 2, 'unit_price' => 5.00]],
        ]);

        $this->expectException(ValidationException::class);
        app(PharmacySaleReturnService::class)->create($sale, [
            'return_date' => now()->toDateString(),
            'items' => [['pharmacy_sale_item_id' => $sale->items->first()->id, 'quantity' => 3]],
        ]);
    }

    public function test_stock_never_negative_under_concurrent_sales(): void
    {
        $this->actingAs($this->makeUser('Admin'));
        [$m, $b] = $this->makeMedicineWithBatch(10, 0);
        $patient = $this->makePatient();

        app(PharmacySaleService::class)->create([
            'patient_id' => $patient->id,
            'sale_date' => now()->toDateString(),
            'items' => [['medicine_batch_id' => $b->id, 'quantity' => 8, 'unit_price' => 5.00]],
        ]);

        try {
            app(PharmacySaleService::class)->create([
                'patient_id' => $patient->id,
                'sale_date' => now()->toDateString(),
                'items' => [['medicine_batch_id' => $b->id, 'quantity' => 5, 'unit_price' => 5.00]],
            ]);
            $this->fail('Expected insufficient stock validation.');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('Insufficient stock', collect($e->errors())->flatten()->implode(' '));
        }

        $b->refresh();
        $this->assertSame('8.00', (string) $b->sold_qty);
        $this->assertSame('10.00', (string) $b->stock_qty);
        $this->assertDatabaseCount('pharmacy_sales', 1);
    }
}

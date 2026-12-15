<?php

namespace Tests\Feature\Phase5;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicineCategory;
use App\Models\MedicineCompany;
use App\Models\Patient;
use App\Models\User;
use App\Modules\Pharmacy\Services\PharmacySaleService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class Phase5Test extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role = 'Admin'): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function makeMedicine(): array
    {
        $cat = MedicineCategory::create(['name' => 'Tablet', 'is_active' => true]);
        $company = MedicineCompany::create(['name' => 'ACME', 'is_active' => true]);
        $medicine = Medicine::create([
            'medicine_category_id' => $cat->id,
            'medicine_company_id' => $company->id,
            'name' => 'Paracetamol 500mg',
            'generic_name' => 'Paracetamol',
            'unit' => 'tab',
            'selling_price' => 2.00,
            'tax_percent' => 0,
            'min_stock_level' => 10,
            'is_active' => true,
        ]);
        $batch = MedicineBatch::create([
            'medicine_id' => $medicine->id,
            'batch_no' => 'B1',
            'expiry_date' => now()->addMonths(6)->toDateString(),
            'purchase_price' => 1.00,
            'sale_price' => 2.00,
            'tax_percent' => 0,
            'stock_qty' => 10,
            'sold_qty' => 0,
            'is_active' => true,
        ]);

        return [$medicine, $batch];
    }

    private function makePatient(array $overrides = []): Patient
    {
        return Patient::create(array_merge([
            'patient_no' => 'PAT-TEST-'.uniqid(),
            'name' => 'Test Patient',
            'gender' => 'Male',
            'is_active' => true,
            'is_dead' => false,
        ], $overrides));
    }

    public function test_pharmacy_sale_creates_invoice_and_deducts_stock(): void
    {
        $user = $this->makeUser('Admin');
        $this->actingAs($user);
        [, $batch] = $this->makeMedicine();
        $patient = $this->makePatient();

        $sale = app(PharmacySaleService::class)->create([
            'patient_id' => $patient->id,
            'sale_date' => now()->toDateString(),
            'discount_percent' => 0,
            'items' => [
                ['medicine_batch_id' => $batch->id, 'quantity' => 3, 'unit_price' => 2.00],
            ],
        ]);

        $this->assertDatabaseHas('pharmacy_sales', ['id' => $sale->id, 'patient_id' => $patient->id, 'net_amount' => 6.00]);
        $this->assertDatabaseHas('medicine_batches', ['id' => $batch->id, 'sold_qty' => 3.00]);
        $this->assertDatabaseHas('invoices', ['id' => $sale->invoice_id, 'patient_id' => $patient->id, 'net_amount' => 6.00, 'due_amount' => 6.00]);
        $this->assertNotNull($sale->invoice_id);
        $this->assertSame('pharmacy', $sale->invoice->bill->visit_type);
    }

    public function test_pharmacy_sale_blocks_insufficient_stock(): void
    {
        $this->makeUser('Admin');
        $this->actingAs(User::first());
        [, $batch] = $this->makeMedicine();
        $patient = $this->makePatient();

        $this->expectException(ValidationException::class);

        app(PharmacySaleService::class)->create([
            'patient_id' => $patient->id,
            'sale_date' => now()->toDateString(),
            'items' => [
                ['medicine_batch_id' => $batch->id, 'quantity' => 999, 'unit_price' => 2.00],
            ],
        ]);
    }

    public function test_pharmacy_sale_blocks_expired_batch(): void
    {
        $this->makeUser('Admin');
        $this->actingAs(User::first());
        [, $batch] = $this->makeMedicine();
        $batch->update(['expiry_date' => now()->subDay()->toDateString()]);
        $patient = $this->makePatient();

        $this->expectException(ValidationException::class);

        app(PharmacySaleService::class)->create([
            'patient_id' => $patient->id,
            'sale_date' => now()->toDateString(),
            'items' => [
                ['medicine_batch_id' => $batch->id, 'quantity' => 1, 'unit_price' => 2.00],
            ],
        ]);
    }

    public function test_pharmacy_sale_blocks_deceased_or_inactive_patient(): void
    {
        $this->makeUser('Admin');
        $this->actingAs(User::first());
        [, $batch] = $this->makeMedicine();
        $deceased = $this->makePatient(['is_dead' => true, 'patient_no' => 'PAT-D1']);
        $inactive = $this->makePatient(['is_active' => false, 'patient_no' => 'PAT-I1']);

        try {
            app(PharmacySaleService::class)->create([
                'patient_id' => $deceased->id,
                'sale_date' => now()->toDateString(),
                'items' => [['medicine_batch_id' => $batch->id, 'quantity' => 1, 'unit_price' => 2.00]],
            ]);
            $this->fail('Expected validation exception for deceased patient.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('patient_id', $e->errors());
        }

        try {
            app(PharmacySaleService::class)->create([
                'patient_id' => $inactive->id,
                'sale_date' => now()->toDateString(),
                'items' => [['medicine_batch_id' => $batch->id, 'quantity' => 1, 'unit_price' => 2.00]],
            ]);
            $this->fail('Expected validation exception for inactive patient.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('patient_id', $e->errors());
        }

        $this->assertDatabaseCount('pharmacy_sales', 0);
    }

    public function test_pharmacy_routes_require_permission(): void
    {
        $user = $this->makeUser('Receptionist'); // no pharmacy permissions
        $this->actingAs($user);

        $this->get(route('pharmacy.medicines.index'))->assertForbidden();
        $this->get(route('pharmacy.sales.index'))->assertForbidden();
    }

    public function test_pharmacy_medicine_index_renders_for_authorized_user(): void
    {
        $user = $this->makeUser('Pharmacist');
        $this->actingAs($user);
        $this->makeMedicine();

        $this->get(route('pharmacy.medicines.index'))->assertOk()->assertSee('Paracetamol 500mg');
    }
}

<?php

use App\Models\Patient;
use App\Models\User;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Billing\Services\PaymentService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');
    $this->actingAs($admin, 'staff');
});

test('invoice service creates 1:1 bill invoice and items with bcmath totals', function () {
    $patient = Patient::factory()->create();
    $svc = app(InvoiceService::class);

    $invoice = $svc->create([
        'patient_id' => $patient->id,
        'visit_type' => 'opd',
        'invoice_date' => '2026-12-14',
        'discount_percent' => '10',
        'tax_percent' => '18',
        'items' => [
            ['description' => 'Service A', 'quantity' => '1', 'unit_price' => '312.00'],
        ],
    ]);

    expect($invoice->invoice_no)->toStartWith('INV')
        ->and($invoice->bill)->not->toBeNull()
        ->and($invoice->bill->bill_no)->toStartWith('BILL')
        ->and($invoice->bill->invoice_id)->toBe($invoice->id)
        ->and($invoice->subtotal)->toBe('312.00')
        ->and($invoice->discount_amount)->toBe('31.20')
        ->and($invoice->tax_amount)->toBe('50.54')
        ->and($invoice->net_amount)->toBe('331.34')
        ->and($invoice->due_amount)->toBe('331.34')
        ->and($invoice->status)->toBe('issued');

    $this->assertDatabaseCount('bills', 1);
    $this->assertDatabaseCount('invoices', 1);
    $this->assertDatabaseHas('bills', ['id' => $invoice->bill_id, 'invoice_id' => $invoice->id]);
});

test('payment service records payments refunds and caches totals in same transaction', function () {
    $patient = Patient::factory()->create();
    $invoice = app(InvoiceService::class)->create([
        'patient_id' => $patient->id,
        'visit_type' => 'opd',
        'invoice_date' => '2026-12-14',
        'discount_percent' => '0',
        'tax_percent' => '0',
        'items' => [
            ['description' => 'Consult', 'quantity' => '1', 'unit_price' => '500.00'],
        ],
    ]);

    $payments = app(PaymentService::class);
    $p1 = $payments->record($invoice, ['type' => 'payment', 'amount' => '200.00', 'method' => 'cash']);
    $invoice->refresh();
    expect($p1->payment_no)->toStartWith('PAY')
        ->and($invoice->paid_amount)->toBe('200.00')
        ->and($invoice->due_amount)->toBe('300.00')
        ->and($invoice->status)->toBe('partially_paid');

    $payments->record($invoice, ['type' => 'payment', 'amount' => '300.00', 'method' => 'cash']);
    $invoice->refresh();
    expect($invoice->paid_amount)->toBe('500.00')
        ->and($invoice->due_amount)->toBe('0.00')
        ->and($invoice->status)->toBe('paid');

    $refund = $payments->record($invoice, ['type' => 'refund', 'amount' => '50.00', 'method' => 'cash']);
    $invoice->refresh();
    expect($refund->payment_no)->toStartWith('REF')
        ->and($invoice->refund_amount)->toBe('50.00')
        ->and($invoice->due_amount)->toBe('50.00')
        ->and($invoice->status)->toBe('partially_paid');
});

test('payment cannot exceed due and refund cannot exceed collected', function () {
    $patient = Patient::factory()->create();
    $invoice = app(InvoiceService::class)->create([
        'patient_id' => $patient->id,
        'visit_type' => 'opd',
        'invoice_date' => '2026-12-14',
        'items' => [['description' => 'X', 'quantity' => '1', 'unit_price' => '100.00']],
    ]);
    $svc = app(PaymentService::class);

    expect(fn () => $svc->record($invoice, ['type' => 'payment', 'amount' => '120.00', 'method' => 'cash']))
        ->toThrow(ValidationException::class);

    $svc->record($invoice, ['type' => 'payment', 'amount' => '60.00', 'method' => 'cash']);
    $invoice->refresh();
    expect(fn () => $svc->record($invoice, ['type' => 'refund', 'amount' => '80.00', 'method' => 'cash']))
        ->toThrow(ValidationException::class);
});

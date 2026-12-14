<?php

use App\Models\Patient;
use App\Models\User;
use App\Modules\Billing\Services\InvoiceService;
use Database\Seeders\RolesAndPermissionsSeeder;

beforeEach(function () {
    $this->seed(RolesAndPermissionsSeeder::class);
    $admin = User::factory()->create();
    $admin->assignRole('Super Admin');
    $this->actingAs($admin, 'staff');
});

test('billing routes require permission and render', function () {
    $patient = Patient::factory()->create();
    $invoice = app(InvoiceService::class)->create([
        'patient_id' => $patient->id,
        'visit_type' => 'opd',
        'invoice_date' => '2026-12-14',
        'items' => [['description' => 'X', 'quantity' => '1', 'unit_price' => '100.00']],
    ]);

    $this->get('/billing/invoices')->assertOk();
    $this->get('/billing/invoices/create')->assertOk();
    $this->get('/billing/invoices/'.$invoice->id)->assertOk();
    $this->get('/billing/invoices/'.$invoice->id.'/print')->assertOk();

    $this->post('/billing/invoices/'.$invoice->id.'/payments', [
        'type' => 'payment', 'amount' => '40.00', 'method' => 'cash', 'paid_at' => now()->toDateTimeString(),
    ])->assertRedirect('/billing/invoices/'.$invoice->id);

    $invoice->refresh();
    expect($invoice->paid_amount)->toBe('40.00')->and($invoice->due_amount)->toBe('60.00');
});

test('user without billing permission gets 403', function () {
    $user = User::factory()->create();
    $this->actingAs($user, 'staff');

    $this->get('/billing/invoices')->assertForbidden();
    $this->get('/billing/invoices/create')->assertForbidden();
});

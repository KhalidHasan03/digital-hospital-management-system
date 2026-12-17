<?php

namespace Tests\Feature\Branch;

use App\Models\Branch;
use App\Models\Expense;
use App\Models\ExpenseHead;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\User;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Billing\Services\PaymentService;
use App\Modules\Dashboard\Services\DashboardService;
use App\Modules\Reports\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Spatie\Activitylog\Models\Activity;
use Tests\TestCase;

class Phase86AuditIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_and_reports_filter_all_manual_aggregates_by_active_branch(): void
    {
        [$branchA, $branchB] = $this->branches();
        $userA = $this->user($branchA);
        $userB = $this->user($branchB);
        $patientA = $this->patient($branchA, 'Patient A');
        $patientB = $this->patient($branchB, 'Patient B');
        $today = now()->toDateString();

        $this->actingAs($userA, 'staff');
        $invoiceA = app(InvoiceService::class)->create([
            'patient_id' => $patientA->id,
            'visit_type' => 'opd',
            'invoice_date' => $today,
            'items' => [['description' => 'Consult', 'quantity' => 1, 'unit_price' => 100]],
        ]);
        $paymentA = app(PaymentService::class)->record($invoiceA, ['type' => 'payment', 'amount' => '100.00', 'method' => 'cash', 'paid_at' => now()]);

        $this->actingAs($userB, 'staff');
        $invoiceB = app(InvoiceService::class)->create([
            'patient_id' => $patientB->id,
            'visit_type' => 'opd',
            'invoice_date' => $today,
            'items' => [['description' => 'Consult', 'quantity' => 1, 'unit_price' => 200]],
        ]);
        $paymentB = app(PaymentService::class)->record($invoiceB, ['type' => 'payment', 'amount' => '200.00', 'method' => 'cash', 'paid_at' => now()]);

        $legacyPayment = Payment::create([
            'branch_id' => null,
            'payment_no' => 'PAY-LEGACY',
            'invoice_id' => $invoiceA->id,
            'patient_id' => $patientA->id,
            'type' => 'payment',
            'amount' => '999.00',
            'method' => 'cash',
            'paid_at' => now(),
        ]);

        $head = ExpenseHead::create(['name' => 'Rent', 'is_active' => true]);
        Expense::create(['branch_id' => $branchA->id, 'expense_head_id' => $head->id, 'name' => 'Rent A', 'date' => $today, 'amount' => '10.00']);
        Expense::create(['branch_id' => $branchB->id, 'expense_head_id' => $head->id, 'name' => 'Rent B', 'date' => $today, 'amount' => '20.00']);
        Expense::create(['branch_id' => null, 'expense_head_id' => $head->id, 'name' => 'Legacy Rent', 'date' => $today, 'amount' => '30.00']);

        Activity::create(['log_name' => 'default', 'description' => 'Payment A', 'subject_type' => Payment::class, 'subject_id' => $paymentA->id, 'causer_type' => User::class, 'causer_id' => $userA->id, 'properties' => []]);
        Activity::create(['log_name' => 'default', 'description' => 'Payment B', 'subject_type' => Payment::class, 'subject_id' => $paymentB->id, 'causer_type' => User::class, 'causer_id' => $userB->id, 'properties' => []]);
        Activity::create(['log_name' => 'default', 'description' => 'Payment Legacy', 'subject_type' => Payment::class, 'subject_id' => $legacyPayment->id, 'causer_type' => User::class, 'causer_id' => $userA->id, 'properties' => []]);

        $from = now()->startOfMonth()->toDateString();
        $to = now()->endOfMonth()->toDateString();

        $this->actingAs($userA, 'staff');
        Cache::flush();

        $reportRows = app(ReportService::class)->incomeByModule($from, $to);
        $reportOpd = $reportRows->firstWhere('module', 'opd');
        $this->assertNotNull($reportOpd);
        $this->assertEquals(100.0, (float) $reportOpd->total);
        $this->assertSame(1, (int) $reportOpd->payments_count);

        $cashierRows = app(ReportService::class)->dailyCollectionByCashier($from, $to);
        $this->assertEquals(100.0, (float) $cashierRows->sum('total'));

        $dashboard = app(DashboardService::class);
        $dashIncome = collect($dashboard->incomeByModule($from, $to));
        $this->assertEquals(100.0, (float) $dashIncome->firstWhere('module', 'opd')['total']);

        $monthly = collect($dashboard->monthlyIncomeExpense(1))->last();
        $this->assertSame('100.00', $monthly['income']);
        $this->assertSame('10.00', $monthly['expense']);
        $this->assertSame('90.00', $monthly['net']);

        $summary = $dashboard->summary();
        $this->assertSame('100.00', $summary['net_revenue_mtd']);
        $this->assertTrue(Cache::has('dashboard.summary.branch.'.$branchA->id));
        $this->assertFalse(Cache::has('dashboard.summary'));

        $activity = collect($dashboard->recentActivity(10))->pluck('description')->all();
        $this->assertContains('Payment A', $activity);
        $this->assertNotContains('Payment B', $activity);
        $this->assertNotContains('Payment Legacy', $activity);

        $this->assertTrue(Payment::query()->whereKey($paymentA->id)->exists());
        $this->assertFalse(Payment::query()->whereKey($paymentB->id)->exists());
        $this->assertFalse(Payment::query()->whereKey($legacyPayment->id)->exists());

        $this->actingAs($userB, 'staff');
        Cache::flush();
        $reportB = app(ReportService::class)->incomeByModule($from, $to)->firstWhere('module', 'opd');
        $this->assertEquals(200.0, (float) $reportB->total);
        $monthlyB = collect(app(DashboardService::class)->monthlyIncomeExpense(1))->last();
        $this->assertSame('200.00', $monthlyB['income']);
        $this->assertSame('20.00', $monthlyB['expense']);
    }

    private function branches(): array
    {
        return [
            Branch::create(['name' => 'Main', 'code' => 'MAIN', 'is_active' => true]),
            Branch::create(['name' => 'Branch B', 'code' => 'BRB', 'is_active' => true]),
        ];
    }

    private function user(Branch $branch): User
    {
        $user = User::factory()->create();
        $user->branches()->attach($branch->id, ['is_default' => true]);

        return $user;
    }

    private function patient(Branch $branch, string $name): Patient
    {
        return Patient::factory()->create([
            'branch_id' => $branch->id,
            'name' => $name,
            'is_active' => true,
            'is_dead' => false,
        ]);
    }
}

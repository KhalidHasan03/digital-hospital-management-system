<?php

namespace App\Modules\Dashboard\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Dashboard\Services\DashboardService;
use App\Support\BranchContext;
use App\Support\SettingsService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard) {}

    public function __invoke(): View
    {
        $summary = $this->dashboard->summary();
        $incomeByModule = $this->dashboard->incomeByModule();
        $monthly = $this->dashboard->monthlyIncomeExpense(12);
        $recent = $this->dashboard->recentActivity(10);
        $currencySymbol = app(SettingsService::class)->get('currency_symbol', "\u{09F3}", app(BranchContext::class)->id());

        return view('dashboard', compact('summary', 'incomeByModule', 'monthly', 'recent', 'currencySymbol'));
    }
}

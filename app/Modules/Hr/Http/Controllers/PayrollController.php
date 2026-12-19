<?php

namespace App\Modules\Hr\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\Staff;
use App\Modules\Hr\Services\PayrollService;
use App\Support\BranchContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function __construct(private readonly PayrollService $service, private readonly BranchContext $branchContext) {}

    public function index(Request $request): View
    {
        abort_unless($this->branchContext->hasContext() || ! $this->branchContext->hasAnyActiveBranches(), 403);
        $filters = $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = $filters['month'] ?? now()->format('Y-m');
        $staff = $this->staffQuery()->get(['id', 'name', 'employee_no']);
        $payrolls = Payroll::query()->with('staff')->where('month', $month)->orderByDesc('id')->get();

        return view('hr.payroll', compact('month', 'staff', 'payrolls'));
    }

    public function generate(Request $request): RedirectResponse
    {
        $this->ensureBranchContext();
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.staff_id' => ['required', 'integer'],
            'rows.*.basic_salary' => ['required', 'numeric', 'min:0'],
            'rows.*.allowances' => ['nullable', 'numeric', 'min:0'],
            'rows.*.deductions' => ['nullable', 'numeric', 'min:0'],
        ]);
        $rows = collect($data['rows'])->filter(fn ($r) => isset($r['staff_id']))->values();
        $staffIds = $rows->pluck('staff_id')->map(fn ($id) => (int) $id)->all();
        $validCount = $this->staffQuery()->whereIn('id', $staffIds)->count();
        abort_unless($validCount === count(array_unique($staffIds)), 422, 'One or more staff members are invalid for the active branch.');
        $this->service->generate($data['month'], $rows->all());

        return redirect()->route('hr.payroll.index', ['month' => $data['month']])->with('status', 'Payroll generated.');
    }

    public function payslip(Payroll $payroll)
    {
        $this->assertSameBranch($payroll->branch_id);
        $payroll->load('staff');
        $pdf = Pdf::loadView('hr.payslip-pdf', compact('payroll'))->setPaper('a4');

        return $pdf->download('payslip-'.($payroll->staff?->employee_no ?? $payroll->id).'-'.$payroll->month.'.pdf');
    }

    public function markPaid(Payroll $payroll): RedirectResponse
    {
        $this->assertSameBranch($payroll->branch_id);
        $payroll->update(['status' => 'paid', 'paid_at' => now()->toDateString()]);

        return back()->with('status', 'Payroll marked as paid.');
    }

    private function ensureBranchContext(): void
    {
        if (! $this->branchContext->id() && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }
    }

    private function assertSameBranch(mixed $branchId): void
    {
        $active = $this->branchContext->id();
        if ($this->branchContext->hasAnyActiveBranches() && (! $active || $branchId === null || (int) $branchId !== (int) $active)) {
            abort(404);
        }
    }

    private function staffQuery()
    {
        $query = Staff::query()->where('is_active', true);
        $branchId = $this->branchContext->id();
        if ($branchId) {
            $query->where('branch_id', $branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $query->whereRaw('1 = 0');
        }

        return $query->orderBy('name');
    }
}

<?php

namespace App\Modules\Hr\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\Staff;
use App\Modules\Hr\Services\PayrollService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayrollController extends Controller
{
    public function __construct(private readonly PayrollService $service) {}

    public function index(Request $request): View
    {
        $month = $request->input('month', now()->format('Y-m'));
        $staff = Staff::query()->where('is_active', true)->orderBy('name')->get(['id', 'name', 'employee_no']);
        $payrolls = Payroll::query()->with('staff')->where('month', $month)->orderByDesc('id')->get();

        return view('hr.payroll', compact('month', 'staff', 'payrolls'));
    }

    public function generate(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'month' => ['required', 'date_format:Y-m'],
            'rows' => ['required', 'array', 'min:1'],
            'rows.*.staff_id' => ['required', 'exists:staff,id'],
            'rows.*.basic_salary' => ['required', 'numeric', 'min:0'],
            'rows.*.allowances' => ['nullable', 'numeric', 'min:0'],
            'rows.*.deductions' => ['nullable', 'numeric', 'min:0'],
        ]);
        $rows = collect($data['rows'])->filter(fn ($r) => isset($r['staff_id']))->values()->all();
        $this->service->generate($data['month'], $rows);

        return redirect()->route('hr.payroll.index', ['month' => $data['month']])->with('status', 'Payroll generated.');
    }

    public function payslip(Payroll $payroll)
    {
        $payroll->load('staff');
        $pdf = Pdf::loadView('hr.payslip-pdf', compact('payroll'))->setPaper('a4');

        return $pdf->download('payslip-'.($payroll->staff?->employee_no ?? $payroll->id).'-'.$payroll->month.'.pdf');
    }

    public function markPaid(Payroll $payroll): RedirectResponse
    {
        $payroll->update(['status' => 'paid', 'paid_at' => now()->toDateString()]);

        return back()->with('status', 'Payroll marked as paid.');
    }
}

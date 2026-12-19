<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\ExpenseHead;
use App\Modules\Dashboard\Services\DashboardService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function index(Request $request): View
    {
        abort_unless($this->branchContext->hasContext() || ! $this->branchContext->hasAnyActiveBranches(), 403);
        $heads = ExpenseHead::query()->where('is_active', true)->orderBy('name')->get();
        $entries = Expense::query()->with('head')->latest('date')->latest()->paginate(25);

        return view('finance.expense', compact('heads', 'entries'));
    }

    public function store(Request $request): RedirectResponse
    {
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }

        $data = $request->validate([
            'expense_head_id' => ['required', 'exists:expense_heads,id'],
            'name' => ['required', 'string', 'max:150'],
            'invoice_no' => ['nullable', 'string', 'max:100'],
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string'],
            'attachment' => ['nullable', 'file', 'max:5120'],
        ]);
        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('finance/expense', 'public');
        }
        $data['branch_id'] = $branchId;
        $data['created_by'] = $request->user()->id;
        Expense::create($data);
        DashboardService::flush();

        return back()->with('status', 'Expense saved.');
    }

    public function storeHead(Request $request): RedirectResponse
    {
        abort_unless($this->branchContext->hasContext() || ! $this->branchContext->hasAnyActiveBranches(), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string']]);
        ExpenseHead::create($data + ['is_active' => true]);

        return back()->with('status', 'Expense head saved.');
    }
}

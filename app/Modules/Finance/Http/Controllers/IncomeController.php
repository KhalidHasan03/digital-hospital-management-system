<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Income;
use App\Models\IncomeHead;
use App\Modules\Dashboard\Services\DashboardService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncomeController extends Controller
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function index(Request $request): View
    {
        abort_unless($this->branchContext->hasContext() || ! $this->branchContext->hasAnyActiveBranches(), 403);
        $heads = IncomeHead::query()->where('is_active', true)->orderBy('name')->get();
        $entries = Income::query()->with('head')->latest('date')->latest()->paginate(25);

        return view('finance.income', compact('heads', 'entries'));
    }

    public function store(Request $request): RedirectResponse
    {
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }

        $data = $request->validate([
            'income_head_id' => ['required', 'exists:income_heads,id'],
            'name' => ['required', 'string', 'max:150'],
            'invoice_no' => ['nullable', 'string', 'max:100'],
            'date' => ['required', 'date'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'note' => ['nullable', 'string'],
            'attachment' => ['nullable', 'file', 'max:5120'],
        ]);
        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $request->file('attachment')->store('finance/income', 'public');
        }
        $data['branch_id'] = $branchId;
        $data['created_by'] = $request->user()->id;
        Income::create($data);
        DashboardService::flush();

        return back()->with('status', 'Income saved.');
    }

    public function storeHead(Request $request): RedirectResponse
    {
        abort_unless($this->branchContext->hasContext() || ! $this->branchContext->hasAnyActiveBranches(), 403);
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string']]);
        IncomeHead::create($data + ['is_active' => true]);

        return back()->with('status', 'Income head saved.');
    }
}

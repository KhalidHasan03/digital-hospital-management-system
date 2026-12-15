<?php

namespace App\Modules\Finance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Income;
use App\Models\IncomeHead;
use App\Modules\Dashboard\Services\DashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IncomeController extends Controller
{
    public function index(Request $request): View
    {
        $heads = IncomeHead::query()->orderBy('name')->get();
        $entries = Income::query()->with('head')->latest('date')->latest()->paginate(25);

        return view('finance.income', compact('heads', 'entries'));
    }

    public function store(Request $request): RedirectResponse
    {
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
        $data['created_by'] = $request->user()->id;
        Income::create($data);
        DashboardService::flush();

        return back()->with('status', 'Income saved.');
    }

    public function storeHead(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'description' => ['nullable', 'string']]);
        IncomeHead::create($data + ['is_active' => true]);

        return back()->with('status', 'Income head saved.');
    }
}

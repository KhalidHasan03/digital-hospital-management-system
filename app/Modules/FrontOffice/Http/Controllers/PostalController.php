<?php

namespace App\Modules\FrontOffice\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\PostalDispatch;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PostalController extends Controller
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function index(): View
    {
        abort_unless($this->branchContext->hasContext() || ! $this->branchContext->hasAnyActiveBranches(), 403);
        $items = PostalDispatch::query()->latest('date')->latest()->paginate(25);

        return view('front-office.postal', compact('items'));
    }

    public function store(Request $request): RedirectResponse
    {
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }

        $data = $request->validate([
            'reference_no' => ['nullable', 'string', 'max:100'],
            'type' => ['required', 'in:dispatch,receive'],
            'from_title' => ['nullable', 'string', 'max:150'],
            'to_title' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'date' => ['required', 'date'],
            'note' => ['nullable', 'string'],
        ]);
        $data['created_by'] = $request->user()->id;
        $data['branch_id'] = $branchId;
        PostalDispatch::create($data);

        return back()->with('status', 'Postal record saved.');
    }
}

<?php

namespace App\Modules\FrontOffice\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\Visitor;
use App\Modules\FrontOffice\Http\Requests\StoreVisitorRequest;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class VisitorController extends Controller
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function index(): View
    {
        abort_unless($this->branchContext->hasContext() || ! $this->branchContext->hasAnyActiveBranches(), 403);
        $visitors = Visitor::query()->with('patient')->latest('visited_at')->paginate(20);

        return view('front-office.visitors.index', compact('visitors'));
    }

    public function create(): View
    {
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }

        $patientQuery = Patient::query()->where('is_active', true);
        if ($branchId) {
            $patientQuery->accessibleFromBranch($branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $patientQuery->whereRaw('1 = 0');
        }
        $patients = $patientQuery->orderBy('name')->limit(200)->get();

        return view('front-office.visitors.create', compact('patients'));
    }

    public function store(StoreVisitorRequest $request): RedirectResponse
    {
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }

        $data = $request->validated();
        if (! empty($data['patient_id'])) {
            $patient = Patient::query()->findOrFail($data['patient_id']);
            abort_unless($patient->hasBranchAccess($branchId), 422, 'Selected patient is not accessible from the active branch.');
        }

        Visitor::create($data + ['branch_id' => $branchId, 'created_by' => Auth::id()]);

        return redirect()->route('front-office.visitors.index')->with('status', 'Visitor logged.');
    }

    public function markOut(Visitor $visitor): RedirectResponse
    {
        $branchId = $this->branchContext->id();
        if ($this->branchContext->hasAnyActiveBranches() && (! $branchId || $visitor->branch_id === null || (int) $visitor->branch_id !== (int) $branchId)) {
            abort(404);
        }
        $visitor->update(['out_at' => now()]);

        return back()->with('status', 'Visitor marked out.');
    }
}

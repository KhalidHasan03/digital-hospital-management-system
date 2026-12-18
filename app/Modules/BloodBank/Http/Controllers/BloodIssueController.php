<?php

namespace App\Modules\BloodBank\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BloodBag;
use App\Models\BloodGroup;
use App\Models\BloodIssue;
use App\Models\Patient;
use App\Models\Staff;
use App\Modules\BloodBank\Http\Requests\StoreBloodIssueRequest;
use App\Modules\BloodBank\Services\BloodBankService;
use App\Modules\Case\Services\CaseService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BloodIssueController extends Controller
{
    public function __construct(
        private readonly BloodBankService $service,
        private readonly CaseService $cases,
        private readonly BranchContext $branchContext,
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', BloodIssue::class);
        $issues = BloodIssue::query()->with(['patient', 'doctor', 'invoice'])->latest()->paginate(20);
        $stock = BloodGroup::query()->withCount(['bags as available_bags_count' => fn ($q) => $q->where('status', 'available')->whereDate('expiry_date', '>=', now()->toDateString())])->orderBy('name')->get();

        return view('blood-bank.issues-index', compact('issues', 'stock'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', BloodIssue::class);
        $branchId = $this->branchContext->id();
        $patientQuery = Patient::query()->where('is_active', true)->where('is_dead', false);
        if ($branchId) {
            $patientQuery->accessibleFromBranch($branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $patientQuery->whereRaw('1 = 0');
        }
        $patients = $patientQuery->orderBy('name')->limit(200)->get();

        $doctorQuery = Staff::query()->where('is_active', true);
        if ($this->branchContext->hasAnyActiveBranches()) {
            if ($branchId) {
                $doctorQuery->where('branch_id', $branchId);
            } else {
                $doctorQuery->whereRaw('1 = 0');
            }
        }
        $doctors = $doctorQuery->orderBy('name')->get();

        $selectedPatient = $request->integer('patient_id');
        $openCases = $selectedPatient ? $this->cases->openCasesForPatient($selectedPatient) : collect();
        $bagsQuery = BloodBag::query()->with(['bloodGroup', 'component'])
            ->where('status', 'available')
            ->whereDate('expiry_date', '>=', now()->toDateString());
        if ($branchId) {
            $bagsQuery->where('branch_id', $branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $bagsQuery->whereRaw('1 = 0');
        }
        $bags = $bagsQuery->orderBy('blood_group_id')->orderBy('expiry_date')->get();

        return view('blood-bank.issues-create', compact('patients', 'doctors', 'openCases', 'selectedPatient', 'bags'));
    }

    public function store(StoreBloodIssueRequest $request): RedirectResponse
    {
        $this->authorize('create', BloodIssue::class);
        $issue = $this->service->createIssue($request->validated());

        return redirect()->route('blood-bank.issues.show', $issue)->with('status', 'Blood issued.');
    }

    public function show(BloodIssue $issue): View
    {
        $this->authorize('view', $issue);
        $issue->load(['patient', 'doctor', 'caseReference', 'invoice', 'items.bag.bloodGroup', 'items.bag.component']);

        return view('blood-bank.issues-show', compact('issue'));
    }
}

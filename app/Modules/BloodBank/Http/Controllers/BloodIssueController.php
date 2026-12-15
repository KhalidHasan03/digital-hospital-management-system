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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BloodIssueController extends Controller
{
    public function __construct(private readonly BloodBankService $service, private readonly CaseService $cases) {}

    public function index(): View
    {
        $issues = BloodIssue::query()->with(['patient', 'doctor', 'invoice'])->latest()->paginate(20);
        $stock = BloodGroup::query()->withCount(['bags as available_bags_count' => fn ($q) => $q->where('status', 'available')->whereDate('expiry_date', '>=', now()->toDateString())])->orderBy('name')->get();

        return view('blood-bank.issues-index', compact('issues', 'stock'));
    }

    public function create(Request $request): View
    {
        $patients = Patient::query()->where('is_active', true)->where('is_dead', false)->orderBy('name')->limit(200)->get();
        $doctors = Staff::query()->where('is_active', true)->orderBy('name')->get();
        $selectedPatient = $request->integer('patient_id');
        $openCases = $selectedPatient ? $this->cases->openCasesForPatient($selectedPatient) : collect();
        $bags = BloodBag::query()->with(['bloodGroup', 'component'])
            ->where('status', 'available')
            ->whereDate('expiry_date', '>=', now()->toDateString())
            ->orderBy('blood_group_id')->orderBy('expiry_date')->get();

        return view('blood-bank.issues-create', compact('patients', 'doctors', 'openCases', 'selectedPatient', 'bags'));
    }

    public function store(StoreBloodIssueRequest $request): RedirectResponse
    {
        $issue = $this->service->createIssue($request->validated());

        return redirect()->route('blood-bank.issues.show', $issue)->with('status', 'Blood issued.');
    }

    public function show(BloodIssue $issue): View
    {
        $issue->load(['patient', 'doctor', 'caseReference', 'invoice', 'items.bag.bloodGroup', 'items.bag.component']);

        return view('blood-bank.issues-show', compact('issue'));
    }
}

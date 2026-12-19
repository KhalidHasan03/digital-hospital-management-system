<?php

namespace App\Modules\Lab\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\LabBill;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Staff;
use App\Models\TpaOrganization;
use App\Modules\Case\Services\CaseService;
use App\Modules\Lab\Http\Requests\StoreLabBillRequest;
use App\Modules\Lab\Http\Requests\StoreLabResultRequest;
use App\Modules\Lab\Services\LabBillingService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LabBillController extends Controller
{
    public function __construct(
        private readonly LabBillingService $service,
        private readonly CaseService $cases,
        private readonly BranchContext $branchContext,
    ) {}

    public function index(Request $request, string $labType): View
    {
        $this->authorize('viewAny', LabBill::class);
        $q = LabBill::query()->with(['patient', 'doctor', 'invoice'])->where('lab_type', $labType)->latest();
        $search = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? ''));
        if ($search !== '') {
            $q->where(function ($qq) use ($search) {
                $qq->where('bill_no', 'like', "%{$search}%")->orWhereHas('patient', fn ($p) => $p->where('name', 'like', "%{$search}%")->orWhere('patient_no', 'like', "%{$search}%"));
            });
        }
        $bills = $q->paginate(20)->withQueryString();

        return view('lab.bills-index', compact('labType', 'bills', 'search'));
    }

    public function create(Request $request, string $labType): View
    {
        $this->authorize('create', [LabBill::class, $labType]);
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

        $tests = LabTest::query()->where('lab_type', $labType)->where('is_active', true)->orderBy('name')->get();
        $selectedPatient = $request->integer('patient_id');
        $openCases = $selectedPatient ? $this->cases->openCasesForPatient($selectedPatient) : collect();
        $prescriptionQuery = Prescription::query()->where('patient_id', $selectedPatient)->latest();
        if ($branchId) {
            $prescriptionQuery->where('branch_id', $branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $prescriptionQuery->whereRaw('1 = 0');
        }
        $prescriptions = $selectedPatient ? $prescriptionQuery->limit(20)->get() : collect();
        $tpas = TpaOrganization::query()->where('is_active', true)->orderBy('name')->get();

        return view('lab.bills-create', compact('labType', 'patients', 'doctors', 'tests', 'openCases', 'prescriptions', 'selectedPatient', 'tpas'));
    }

    public function store(StoreLabBillRequest $request, string $labType): RedirectResponse
    {
        $this->authorize('create', [LabBill::class, $labType]);
        $bill = $this->service->create($labType, $request->validated());

        return redirect()->route($labType.'.bills.show', $bill)->with('status', 'Bill created.');
    }

    public function show(LabBill $labBill, string $labType): View
    {
        abort_unless($labBill->lab_type === $labType, 404);
        $this->authorize('view', $labBill);
        $labBill->load(['patient', 'doctor', 'caseReference', 'prescription', 'invoice', 'items.results', 'items.test', 'tpaOrganization']);

        return view('lab.bills-show', compact('labType', 'labBill'));
    }

    public function storeResults(StoreLabResultRequest $request, LabBill $labBill, string $labType): RedirectResponse
    {
        abort_unless($labBill->lab_type === $labType, 404);
        $this->authorize('update', $labBill);
        $this->service->saveResults($labBill, $request->validated());

        return redirect()->route($labType.'.bills.show', $labBill)->with('status', 'Results saved.');
    }

    public function reportPdf(LabBill $labBill, string $labType)
    {
        abort_unless($labBill->lab_type === $labType, 404);
        $this->authorize('view', $labBill);

        return $this->service->renderReportPdf($labBill)->download($labBill->bill_no.'-report.pdf');
    }
}

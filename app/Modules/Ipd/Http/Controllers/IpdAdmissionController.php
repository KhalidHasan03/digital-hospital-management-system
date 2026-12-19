<?php

namespace App\Modules\Ipd\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Bed;
use App\Models\IpdAdmission;
use App\Models\Patient;
use App\Models\Staff;
use App\Modules\Case\Services\CaseService;
use App\Modules\Ipd\Http\Requests\DischargeRequest;
use App\Modules\Ipd\Http\Requests\StoreAdmissionRequest;
use App\Modules\Ipd\Http\Requests\TransferBedRequest;
use App\Modules\Ipd\Services\IpdAdmissionService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IpdAdmissionController extends Controller
{
    public function __construct(
        private readonly IpdAdmissionService $service,
        private readonly CaseService $cases,
        private readonly BranchContext $branchContext,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', IpdAdmission::class);

        $q = IpdAdmission::query()->with(['patient', 'doctor', 'currentBedAllotment.bed'])->latest('admission_at');
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:admitted,discharged,cancelled'],
        ]);
        $status = $filters['status'] ?? '';
        $search = trim((string) ($filters['q'] ?? ''));
        if ($status !== '') {
            $q->where('status', $status);
        }
        if ($search !== '') {
            $q->where(function ($qq) use ($search) {
                $qq->where('ipd_no', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('name', 'like', "%{$search}%")->orWhere('patient_no', 'like', "%{$search}%"));
            });
        }
        $admissions = $q->paginate(15)->withQueryString();

        return view('ipd.admissions.index', compact('admissions', 'status', 'search'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', IpdAdmission::class);

        $patients = $this->patientQuery()->orderBy('name')->limit(200)->get();
        $doctors = $this->doctorQuery()->orderBy('name')->get();
        $beds = $this->bedQuery()->with('bedGroup')->where('status', 'available')->orderBy('name')->get();
        $selectedPatient = $request->integer('patient_id');
        $openCases = $selectedPatient ? $this->cases->openCasesForPatient($selectedPatient) : collect();

        return view('ipd.admissions.create', compact('patients', 'doctors', 'beds', 'openCases', 'selectedPatient'));
    }

    public function store(StoreAdmissionRequest $request): RedirectResponse
    {
        $this->authorize('create', IpdAdmission::class);

        $admission = $this->service->admit($request->validated());

        return redirect()->route('ipd.admissions.show', $admission)->with('status', 'Patient admitted.');
    }

    public function show(IpdAdmission $admission): View
    {
        $this->authorize('view', $admission);

        $admission->load(['patient', 'doctor', 'caseReference', 'currentBedAllotment.bed', 'bedAllotments.bed']);
        $beds = $this->bedQuery()->with('bedGroup')->where('status', 'available')->orderBy('name')->get();

        return view('ipd.admissions.show', compact('admission', 'beds'));
    }

    public function transfer(TransferBedRequest $request, IpdAdmission $admission): RedirectResponse
    {
        $this->authorize('update', $admission);

        $this->service->transferBed($admission, (int) $request->integer('bed_id'), $request->date('transfer_at'), $request->string('notes')->toString() ?: null);

        return redirect()->route('ipd.admissions.show', $admission)->with('status', 'Bed transferred.');
    }

    public function discharge(DischargeRequest $request, IpdAdmission $admission): RedirectResponse
    {
        $this->authorize('update', $admission);

        $this->service->discharge($admission, $request->validated());

        return redirect()->route('ipd.admissions.show', $admission)->with('status', 'Patient discharged.');
    }

    private function patientQuery()
    {
        $query = Patient::query()->where('is_active', true)->where('is_dead', false);
        $branchId = $this->branchContext->id();
        if ($branchId) {
            $query->accessibleFromBranch($branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    private function doctorQuery()
    {
        $query = Staff::query()->where('is_doctor', true)->where('is_active', true);
        $branchId = $this->branchContext->id();
        if ($this->branchContext->hasAnyActiveBranches()) {
            if ($branchId) {
                $query->where('branch_id', $branchId);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return $query;
    }

    private function bedQuery()
    {
        $query = Bed::query()->where('is_active', true);
        $branchId = $this->branchContext->id();
        if ($branchId) {
            $query->where('branch_id', $branchId);
        }

        return $query;
    }
}

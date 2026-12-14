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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class IpdAdmissionController extends Controller
{
    public function __construct(
        private readonly IpdAdmissionService $service,
        private readonly CaseService $cases,
    ) {}

    public function index(Request $request): View
    {
        $q = IpdAdmission::query()->with(['patient', 'doctor', 'currentBedAllotment.bed'])->latest('admission_at');
        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }
        if ($search = $request->string('q')->toString()) {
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
        $patients = Patient::query()->where('is_active', true)->where('is_dead', false)->orderBy('name')->limit(200)->get();
        $doctors = Staff::query()->where('is_doctor', true)->where('is_active', true)->orderBy('name')->get();
        $beds = Bed::query()->with('bedGroup')->where('is_active', true)->where('status', 'available')->orderBy('name')->get();
        $selectedPatient = $request->integer('patient_id');
        $openCases = $selectedPatient ? $this->cases->openCasesForPatient($selectedPatient) : collect();

        return view('ipd.admissions.create', compact('patients', 'doctors', 'beds', 'openCases', 'selectedPatient'));
    }

    public function store(StoreAdmissionRequest $request): RedirectResponse
    {
        $admission = $this->service->admit($request->validated());

        return redirect()->route('ipd.admissions.show', $admission)->with('status', 'Patient admitted.');
    }

    public function show(IpdAdmission $admission): View
    {
        $admission->load(['patient', 'doctor', 'caseReference', 'currentBedAllotment.bed', 'bedAllotments.bed']);
        $beds = Bed::query()->with('bedGroup')->where('is_active', true)->where('status', 'available')->orderBy('name')->get();

        return view('ipd.admissions.show', compact('admission', 'beds'));
    }

    public function transfer(TransferBedRequest $request, IpdAdmission $admission): RedirectResponse
    {
        $this->service->transferBed($admission, (int) $request->integer('bed_id'), $request->date('transfer_at'), $request->string('notes')->toString() ?: null);

        return redirect()->route('ipd.admissions.show', $admission)->with('status', 'Bed transferred.');
    }

    public function discharge(DischargeRequest $request, IpdAdmission $admission): RedirectResponse
    {
        $this->service->discharge($admission, $request->validated());

        return redirect()->route('ipd.admissions.show', $admission)->with('status', 'Patient discharged.');
    }
}

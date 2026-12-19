<?php

namespace App\Modules\Opd\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\OpdVisit;
use App\Models\Patient;
use App\Models\Staff;
use App\Modules\Case\Services\CaseService;
use App\Modules\Opd\Http\Requests\StoreOpdCheckupRequest;
use App\Modules\Opd\Http\Requests\StoreOpdVisitRequest;
use App\Modules\Opd\Http\Requests\StorePrescriptionRequest;
use App\Modules\Opd\Services\OpdClinicalService;
use App\Modules\Opd\Services\OpdService;
use App\Support\BranchContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OpdVisitController extends Controller
{
    public function __construct(
        private readonly OpdService $service,
        private readonly CaseService $cases,
        private readonly OpdClinicalService $clinical,
        private readonly BranchContext $branchContext,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', OpdVisit::class);

        $q = OpdVisit::query()->with(['patient', 'doctor', 'appointment', 'caseReference'])->latest('visit_at');
        $search = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? ''));
        if ($search !== '') {
            $q->where(function ($qq) use ($search) {
                $qq->where('opd_no', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('name', 'like', "%{$search}%")->orWhere('patient_no', 'like', "%{$search}%"));
            });
        }
        $visits = $q->paginate(20)->withQueryString();

        return view('opd.index', compact('visits', 'search'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', OpdVisit::class);

        $patients = $this->patientQuery()->orderBy('name')->limit(200)->get();
        $doctors = $this->doctorQuery()->orderBy('name')->get();
        $appointment = null;
        if ($request->integer('appointment_id')) {
            $appointment = Appointment::query()->with(['patient', 'doctor'])->find($request->integer('appointment_id'));
        }
        $openCases = collect();
        $patientId = old('patient_id', $appointment?->patient_id);
        if ($patientId) {
            $openCases = $this->cases->openCasesForPatient((int) $patientId);
        }

        return view('opd.create', compact('patients', 'doctors', 'appointment', 'openCases'));
    }

    public function store(StoreOpdVisitRequest $request): RedirectResponse
    {
        $this->authorize('create', OpdVisit::class);

        $visit = $this->service->create($request->validated());

        return redirect()->route('opd.visits.show', $visit)->with('status', 'OPD visit registered.');
    }

    public function show(OpdVisit $visit): View
    {
        $this->authorize('view', $visit);

        $visit->load(['patient', 'doctor', 'appointment', 'caseReference', 'invoice', 'creator', 'checkups.doctor', 'prescriptions.items', 'prescriptions.doctor']);
        $this->clinical->auditView($visit->patient_id, 'opd_visit');

        return view('opd.show', compact('visit'));
    }

    public function storeCheckup(StoreOpdCheckupRequest $request, OpdVisit $visit): RedirectResponse
    {
        $this->authorize('update', $visit);

        $this->clinical->saveCheckup($visit, $request->validated());

        return redirect()->route('opd.visits.show', $visit)->with('status', 'Checkup saved.');
    }

    public function storePrescription(StorePrescriptionRequest $request, OpdVisit $visit): RedirectResponse
    {
        $this->authorize('update', $visit);

        $this->clinical->savePrescription($visit, $request->validated());

        return redirect()->route('opd.visits.show', $visit)->with('status', 'Prescription saved.');
    }

    public function printPrescription(OpdVisit $visit, int $prescription): View
    {
        $this->authorize('view', $visit);

        $visit->load(['patient', 'doctor', 'caseReference']);
        $prescription = $visit->prescriptions()->with('items', 'doctor')->findOrFail($prescription);
        $this->clinical->auditPrint($visit->patient_id, 'prescription');

        return view('opd.prescription-print', compact('visit', 'prescription'));
    }

    public function prescriptionPdf(OpdVisit $visit, int $prescription)
    {
        $this->authorize('view', $visit);

        $visit->load(['patient', 'doctor', 'caseReference']);
        $prescription = $visit->prescriptions()->with('items', 'doctor')->findOrFail($prescription);
        $this->clinical->auditPrint($visit->patient_id, 'prescription_pdf');
        $pdf = Pdf::loadView('opd.prescription-print', compact('visit', 'prescription'));

        return $pdf->download($prescription->prescription_no.'.pdf');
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
}

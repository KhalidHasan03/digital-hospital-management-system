<?php

namespace App\Modules\Pharmacy\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\PharmacySale;
use App\Models\Prescription;
use App\Models\Staff;
use App\Modules\Case\Services\CaseService;
use App\Modules\Pharmacy\Http\Requests\StorePharmacySaleRequest;
use App\Modules\Pharmacy\Services\PharmacySaleService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PharmacySaleController extends Controller
{
    public function __construct(
        private readonly PharmacySaleService $sales,
        private readonly CaseService $cases,
        private readonly BranchContext $branchContext,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', PharmacySale::class);

        $q = PharmacySale::query()->with(['patient', 'doctor', 'invoice'])->latest();
        $search = trim((string) ($request->validate(['q' => ['nullable', 'string', 'max:100']])['q'] ?? ''));
        if ($search !== '') {
            $q->where(function ($qq) use ($search) {
                $qq->where('sale_no', 'like', "%{$search}%")
                    ->orWhereHas('patient', fn ($p) => $p->where('name', 'like', "%{$search}%")->orWhere('patient_no', 'like', "%{$search}%"));
            });
        }
        $sales = $q->paginate(15)->withQueryString();

        return view('pharmacy.sales.index', compact('sales', 'search'));
    }

    public function create(Request $request): View
    {
        $this->authorize('create', PharmacySale::class);

        $branchId = $this->branchContext->id();
        $patientQuery = Patient::query()->where('is_active', true)->where('is_dead', false);
        if ($branchId) {
            $patientQuery->accessibleFromBranch($branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $patientQuery->whereRaw('1 = 0');
        }
        $patients = $patientQuery->orderBy('name')->limit(200)->get();

        $doctorQuery = Staff::query()->where('is_doctor', true)->where('is_active', true);
        if ($this->branchContext->hasAnyActiveBranches()) {
            if ($branchId) {
                $doctorQuery->where('branch_id', $branchId);
            } else {
                $doctorQuery->whereRaw('1 = 0');
            }
        }
        $doctors = $doctorQuery->orderBy('name')->get();

        $batchQuery = MedicineBatch::query()->with('medicine')
            ->where('is_active', true)
            ->whereHas('medicine', fn ($q) => $q->where('is_active', true));
        if ($branchId) {
            $batchQuery->where('branch_id', $branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $batchQuery->whereRaw('1 = 0');
        }
        $batches = $batchQuery->orderBy('medicine_id')
            ->get()
            ->filter(fn ($b) => bccomp((string) $b->stock_qty, (string) $b->sold_qty, 2) === 1);

        $selectedPatient = $request->integer('patient_id');
        $openCases = $selectedPatient ? $this->cases->openCasesForPatient($selectedPatient) : collect();
        $prescriptionQuery = Prescription::query()->with(['items', 'doctor'])->where('patient_id', $selectedPatient);
        if ($branchId) {
            $prescriptionQuery->where('branch_id', $branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $prescriptionQuery->whereRaw('1 = 0');
        }
        $prescriptions = $selectedPatient
            ? $prescriptionQuery->latest()->limit(20)->get()
            : collect();
        $selectedPrescription = $request->integer('prescription_id');

        return view('pharmacy.sales.create', compact('patients', 'doctors', 'batches', 'openCases', 'selectedPatient', 'prescriptions', 'selectedPrescription'));
    }

    public function store(StorePharmacySaleRequest $request): RedirectResponse
    {
        $this->authorize('create', PharmacySale::class);

        $sale = $this->sales->create($request->validated());

        return redirect()->route('pharmacy.sales.show', $sale)->with('status', 'Pharmacy sale created.');
    }

    public function show(PharmacySale $sale): View
    {
        $this->authorize('view', $sale);

        $sale->load(['patient', 'doctor', 'caseReference', 'prescription', 'invoice', 'items.medicine', 'items.batch', 'returns.items.medicine', 'returns.payment']);

        return view('pharmacy.sales.show', compact('sale'));
    }

    public function prescriptionItems(Prescription $prescription)
    {
        abort_unless(auth()->user()?->can('pharmacy.view'), 403);
        if ($this->branchContext->hasAnyActiveBranches()) {
            $branchId = $this->branchContext->id();
            if (! $branchId || $prescription->branch_id === null || (int) $prescription->branch_id !== (int) $branchId) {
                abort(404);
            }
        }

        $prescription->load('items');

        return response()->json($prescription->items->map(fn ($i) => [
            'medicine_name' => $i->medicine_name,
            'medicine_id' => $i->medicine_id,
            'dose' => $i->dose,
            'frequency' => $i->frequency,
            'duration' => $i->duration,
            'instruction' => $i->instruction,
        ])->values());
    }
}

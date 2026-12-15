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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PharmacySaleController extends Controller
{
    public function __construct(private readonly PharmacySaleService $sales, private readonly CaseService $cases) {}

    public function index(Request $request): View
    {
        $q = PharmacySale::query()->with(['patient', 'doctor', 'invoice'])->latest();
        if ($search = $request->string('q')->toString()) {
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
        $patients = Patient::query()->where('is_active', true)->where('is_dead', false)->orderBy('name')->limit(200)->get();
        $doctors = Staff::query()->where('is_doctor', true)->where('is_active', true)->orderBy('name')->get();
        $batches = MedicineBatch::query()->with('medicine')
            ->where('is_active', true)
            ->whereHas('medicine', fn ($q) => $q->where('is_active', true))
            ->orderBy('medicine_id')
            ->get()
            ->filter(fn ($b) => bccomp((string) $b->stock_qty, (string) $b->sold_qty, 2) === 1);
        $selectedPatient = $request->integer('patient_id');
        $openCases = $selectedPatient ? $this->cases->openCasesForPatient($selectedPatient) : collect();
        $prescriptions = $selectedPatient
            ? Prescription::query()->with(['items', 'doctor'])->where('patient_id', $selectedPatient)->latest()->limit(20)->get()
            : collect();
        $selectedPrescription = $request->integer('prescription_id');

        return view('pharmacy.sales.create', compact('patients', 'doctors', 'batches', 'openCases', 'selectedPatient', 'prescriptions', 'selectedPrescription'));
    }

    public function store(StorePharmacySaleRequest $request): RedirectResponse
    {
        $sale = $this->sales->create($request->validated());

        return redirect()->route('pharmacy.sales.show', $sale)->with('status', 'Pharmacy sale created.');
    }

    public function show(PharmacySale $sale): View
    {
        $sale->load(['patient', 'doctor', 'caseReference', 'prescription', 'invoice', 'items.medicine', 'items.batch', 'returns.items.medicine', 'returns.payment']);

        return view('pharmacy.sales.show', compact('sale'));
    }

    public function prescriptionItems(Prescription $prescription)
    {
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

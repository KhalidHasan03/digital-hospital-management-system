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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LabBillController extends Controller
{
    public function __construct(private readonly LabBillingService $service, private readonly CaseService $cases) {}

    public function index(Request $request, string $labType): View
    {
        $q = LabBill::query()->with(['patient', 'doctor', 'invoice'])->where('lab_type', $labType)->latest();
        if ($search = $request->string('q')->toString()) {
            $q->where(function ($qq) use ($search) {
                $qq->where('bill_no', 'like', "%{$search}%")->orWhereHas('patient', fn ($p) => $p->where('name', 'like', "%{$search}%")->orWhere('patient_no', 'like', "%{$search}%"));
            });
        }
        $bills = $q->paginate(20)->withQueryString();

        return view('lab.bills-index', compact('labType', 'bills', 'search'));
    }

    public function create(Request $request, string $labType): View
    {
        $patients = Patient::query()->where('is_active', true)->where('is_dead', false)->orderBy('name')->limit(200)->get();
        $doctors = Staff::query()->where('is_active', true)->orderBy('name')->get();
        $tests = LabTest::query()->where('lab_type', $labType)->where('is_active', true)->orderBy('name')->get();
        $selectedPatient = $request->integer('patient_id');
        $openCases = $selectedPatient ? $this->cases->openCasesForPatient($selectedPatient) : collect();
        $prescriptions = $selectedPatient ? Prescription::query()->where('patient_id', $selectedPatient)->latest()->limit(20)->get() : collect();
        $tpas = TpaOrganization::query()->where('is_active', true)->orderBy('name')->get();

        return view('lab.bills-create', compact('labType', 'patients', 'doctors', 'tests', 'openCases', 'prescriptions', 'selectedPatient', 'tpas'));
    }

    public function store(StoreLabBillRequest $request, string $labType): RedirectResponse
    {
        $bill = $this->service->create($labType, $request->validated());

        return redirect()->route($labType.'.bills.show', $bill)->with('status', 'Bill created.');
    }

    public function show(string $labType, LabBill $labBill): View
    {
        abort_unless($labBill->lab_type === $labType, 404);
        $labBill->load(['patient', 'doctor', 'caseReference', 'prescription', 'invoice', 'items.results', 'items.test', 'tpaOrganization']);

        return view('lab.bills-show', compact('labType', 'labBill'));
    }

    public function storeResults(StoreLabResultRequest $request, string $labType, LabBill $labBill): RedirectResponse
    {
        abort_unless($labBill->lab_type === $labType, 404);
        $this->service->saveResults($labBill, $request->validated());

        return redirect()->route($labType.'.bills.show', $labBill)->with('status', 'Results saved.');
    }

    public function reportPdf(string $labType, LabBill $labBill)
    {
        abort_unless($labBill->lab_type === $labType, 404);

        return $this->service->renderReportPdf($labBill)->download($labBill->bill_no.'-report.pdf');
    }
}

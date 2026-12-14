<?php

namespace App\Modules\Opd\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\OpdVisit;
use App\Models\Patient;
use App\Models\Staff;
use App\Modules\Opd\Http\Requests\StoreOpdVisitRequest;
use App\Modules\Opd\Services\OpdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OpdVisitController extends Controller
{
    public function __construct(private readonly OpdService $service) {}

    public function index(Request $request): View
    {
        $q = OpdVisit::query()->with(['patient', 'doctor', 'appointment'])->latest('visit_at');
        if ($search = $request->string('q')->toString()) {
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
        $patients = Patient::query()->where('is_active', true)->where('is_dead', false)->orderBy('name')->limit(200)->get();
        $doctors = Staff::query()->where('is_doctor', true)->where('is_active', true)->orderBy('name')->get();
        $appointment = null;
        if ($request->integer('appointment_id')) {
            $appointment = Appointment::with(['patient', 'doctor'])->find($request->integer('appointment_id'));
        }

        return view('opd.create', compact('patients', 'doctors', 'appointment'));
    }

    public function store(StoreOpdVisitRequest $request): RedirectResponse
    {
        $visit = $this->service->create($request->validated());

        return redirect()->route('opd.visits.show', $visit)->with('status', 'OPD visit registered.');
    }

    public function show(OpdVisit $visit): View
    {
        $visit->load(['patient', 'doctor', 'appointment', 'caseReference', 'invoice', 'creator']);

        return view('opd.show', compact('visit'));
    }
}

<?php

namespace App\Modules\Appointment\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Appointment;
use App\Models\Patient;
use App\Models\Staff;
use App\Modules\Appointment\Http\Requests\StoreAppointmentRequest;
use App\Modules\Appointment\Http\Requests\UpdateAppointmentStatusRequest;
use App\Modules\Appointment\Services\AppointmentService;
use App\Modules\Billing\Http\Requests\StorePaymentRequest;
use App\Modules\Billing\Services\PaymentService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function __construct(
        private readonly AppointmentService $service,
        private readonly PaymentService $payments,
        private readonly BranchContext $branchContext,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', Appointment::class);

        $filters = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'doctor_id' => ['nullable', 'integer', 'min:1'],
        ]);
        $q = Appointment::query()->with(['patient', 'doctor', 'invoice'])->latest('appointment_date')->latest();
        if ($date = $filters['date'] ?? null) {
            $q->whereDate('appointment_date', $date);
        }
        if ($doctor = (int) ($filters['doctor_id'] ?? 0)) {
            $q->where('doctor_id', $doctor);
        }
        $appointments = $q->paginate(20)->withQueryString();
        $doctors = $this->doctorQuery()->orderBy('name')->get();
        $patients = $this->patientQuery()->orderBy('name')->limit(200)->get();

        return view('appointments.index', compact('appointments', 'doctors', 'patients', 'date', 'doctor'));
    }

    public function create(): View
    {
        $this->authorize('create', Appointment::class);

        $patients = $this->patientQuery()->orderBy('name')->limit(200)->get();
        $doctors = $this->doctorQuery()->orderBy('name')->get();

        return view('appointments.create', compact('patients', 'doctors'));
    }

    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        $this->authorize('create', Appointment::class);

        $appointment = $this->service->create($request->validated());

        return redirect()->route('appointments.show', $appointment)->with('status', 'Appointment created.');
    }

    public function show(Appointment $appointment): View
    {
        $this->authorize('view', $appointment);

        $appointment->load(['patient', 'doctor', 'schedule.shift', 'caseReference', 'creator', 'invoice.payments']);

        return view('appointments.show', compact('appointment'));
    }

    public function updateStatus(UpdateAppointmentStatusRequest $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('update', $appointment);

        $this->service->updateStatus($appointment, $request->validated()['status']);

        return back()->with('status', 'Appointment status updated.');
    }

    public function storePayment(StorePaymentRequest $request, Appointment $appointment): RedirectResponse
    {
        $this->authorize('update', $appointment);

        if (! $appointment->invoice_id) {
            return back()->withErrors(['payment' => 'No invoice linked to this appointment.']);
        }
        $this->payments->record($appointment->invoice()->firstOrFail(), $request->validated());

        return back()->with('status', 'Payment recorded.');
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
}

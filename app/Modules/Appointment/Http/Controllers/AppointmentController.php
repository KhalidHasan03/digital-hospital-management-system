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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AppointmentController extends Controller
{
    public function __construct(
        private readonly AppointmentService $service,
        private readonly PaymentService $payments,
    ) {}

    public function index(Request $request): View
    {
        $q = Appointment::query()->with(['patient', 'doctor', 'invoice'])->latest('appointment_date')->latest();
        if ($date = $request->string('date')->toString()) {
            $q->whereDate('appointment_date', $date);
        }
        if ($doctor = $request->integer('doctor_id')) {
            $q->where('doctor_id', $doctor);
        }
        $appointments = $q->paginate(20)->withQueryString();
        $doctors = Staff::query()->where('is_doctor', true)->where('is_active', true)->orderBy('name')->get();

        return view('appointments.index', compact('appointments', 'doctors', 'date', 'doctor'));
    }

    public function create(): View
    {
        $patients = Patient::query()->where('is_active', true)->where('is_dead', false)->orderBy('name')->limit(200)->get();
        $doctors = Staff::query()->where('is_doctor', true)->where('is_active', true)->orderBy('name')->get();

        return view('appointments.create', compact('patients', 'doctors'));
    }

    public function store(StoreAppointmentRequest $request): RedirectResponse
    {
        $appointment = $this->service->create($request->validated());

        return redirect()->route('appointments.show', $appointment)->with('status', 'Appointment created.');
    }

    public function show(Appointment $appointment): View
    {
        $appointment->load(['patient', 'doctor', 'schedule.shift', 'caseReference', 'creator', 'invoice.payments']);

        return view('appointments.show', compact('appointment'));
    }

    public function updateStatus(UpdateAppointmentStatusRequest $request, Appointment $appointment): RedirectResponse
    {
        $this->service->updateStatus($appointment, $request->validated()['status']);

        return back()->with('status', 'Appointment status updated.');
    }

    public function storePayment(StorePaymentRequest $request, Appointment $appointment): RedirectResponse
    {
        if (! $appointment->invoice_id) {
            return back()->withErrors(['payment' => 'No invoice linked to this appointment.']);
        }
        $this->payments->record($appointment->invoice()->firstOrFail(), $request->validated());

        return back()->with('status', 'Payment recorded.');
    }
}

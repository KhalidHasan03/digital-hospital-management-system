<?php

namespace App\Modules\Ambulance\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Ambulance;
use App\Models\AmbulanceCall;
use App\Models\Patient;
use App\Modules\Ambulance\Services\AmbulanceService;
use App\Support\BranchContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AmbulanceController extends Controller
{
    public function __construct(
        private readonly AmbulanceService $service,
        private readonly BranchContext $branchContext,
    ) {}

    public function index(): View
    {
        $this->authorize('viewAny', Ambulance::class);
        $ambulances = Ambulance::query()->orderBy('vehicle_number')->get();
        $calls = AmbulanceCall::query()->with(['ambulance', 'patient'])->latest()->paginate(25);

        $branchId = $this->branchContext->id();
        $patientQuery = Patient::query()->where('is_active', true)->where('is_dead', false);
        if ($branchId) {
            $patientQuery->accessibleFromBranch($branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $patientQuery->whereRaw('1 = 0');
        }
        $patients = $patientQuery->orderBy('name')->limit(100)->get(['id', 'name']);

        return view('ambulance.index', compact('ambulances', 'calls', 'patients'));
    }

    public function storeAmbulance(Request $request): RedirectResponse
    {
        $this->authorize('create', Ambulance::class);
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }

        $data = $request->validate([
            'vehicle_number' => ['required', 'string', 'max:50', 'unique:ambulances,vehicle_number'],
            'model' => ['nullable', 'string', 'max:100'],
            'driver_name' => ['nullable', 'string', 'max:150'],
            'driver_contact' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string'],
        ]);
        Ambulance::create($data + ['branch_id' => $branchId, 'status' => 'available', 'is_active' => true]);

        return back()->with('status', 'Ambulance saved.');
    }

    public function storeCall(Request $request): RedirectResponse
    {
        $this->authorize('create', AmbulanceCall::class);
        $data = $request->validate([
            'ambulance_id' => ['required', 'exists:ambulances,id'],
            'patient_id' => ['required', 'exists:patients,id'],
            'contact' => ['nullable', 'string', 'max:50'],
            'pickup_point' => ['nullable', 'string', 'max:255'],
            'destination' => ['nullable', 'string', 'max:255'],
            'call_at' => ['nullable', 'date'],
            'charge' => ['required', 'numeric', 'min:0'],
            'status' => ['nullable', 'string', 'max:30'],
            'note' => ['nullable', 'string'],
        ]);
        $this->service->createCall($data);

        return back()->with('status', 'Ambulance call created.');
    }
}

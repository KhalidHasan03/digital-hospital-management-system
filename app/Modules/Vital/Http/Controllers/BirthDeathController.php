<?php

namespace App\Modules\Vital\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BirthRecord;
use App\Models\DeathRecord;
use App\Models\Patient;
use App\Models\Staff;
use App\Modules\Vital\Services\CertificateService;
use App\Support\BranchContext;
use App\Support\PatientRecordAudit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BirthDeathController extends Controller
{
    public function __construct(
        private readonly CertificateService $service,
        private readonly PatientRecordAudit $audit,
        private readonly BranchContext $branchContext,
    ) {}

    public function index(): View
    {
        abort_unless($this->branchContext->hasContext() || ! $this->branchContext->hasAnyActiveBranches(), 403);

        $births = BirthRecord::query()->with(['mother', 'doctor'])->latest()->paginate(25, ['*'], 'births_page');
        $deaths = DeathRecord::query()->with(['patient', 'doctor'])->latest()->paginate(25, ['*'], 'deaths_page');
        $patientsQuery = $this->patientsQuery();
        $mothers = (clone $patientsQuery)->where('gender', 'female')->orderBy('name')->limit(100)->get(['id', 'name']);
        $patients = (clone $patientsQuery)->orderBy('name')->limit(100)->get(['id', 'name']);
        $doctors = $this->doctorsQuery()->get(['id', 'name']);

        return view('vital.index', compact('births', 'deaths', 'mothers', 'patients', 'doctors'));
    }

    public function storeBirth(Request $request): RedirectResponse
    {
        $this->ensureBranchContext();
        $data = $request->validate([
            'child_name' => ['required', 'string', 'max:150'],
            'gender' => ['nullable', 'string', 'max:20'],
            'birth_at' => ['required', 'date'],
            'place' => ['nullable', 'string', 'max:255'],
            'mother_patient_id' => ['nullable', 'integer'],
            'father_name' => ['nullable', 'string', 'max:150'],
            'doctor_id' => ['nullable', 'integer'],
            'weight_kg' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string'],
        ]);
        $this->service->createBirth($data);

        return back()->with('status', 'Birth record saved.');
    }

    public function storeDeath(Request $request): RedirectResponse
    {
        $this->ensureBranchContext();
        $data = $request->validate([
            'patient_id' => ['required', 'integer'],
            'death_at' => ['required', 'date'],
            'place' => ['nullable', 'string', 'max:255'],
            'cause' => ['nullable', 'string', 'max:255'],
            'doctor_id' => ['nullable', 'integer'],
            'note' => ['nullable', 'string'],
        ]);
        $this->service->createDeath($data);

        return back()->with('status', 'Death record saved; patient is now marked deceased.');
    }

    public function birthCertificate(BirthRecord $birthRecord)
    {
        $this->assertSameBranch($birthRecord->branch_id);
        $birthRecord->load(['mother', 'doctor']);
        if ($birthRecord->mother_patient_id) {
            $this->audit->log($birthRecord->mother_patient_id, 'birth_certificate_viewed', ['certificate_no' => $birthRecord->certificate_no]);
        }

        return Pdf::loadView('vital.birth-certificate-pdf', compact('birthRecord'))->setPaper('a4')->download('birth-'.$birthRecord->certificate_no.'.pdf');
    }

    public function deathCertificate(DeathRecord $deathRecord)
    {
        $this->assertSameBranch($deathRecord->branch_id);
        $deathRecord->load(['patient', 'doctor']);
        $this->audit->log($deathRecord->patient_id, 'death_certificate_viewed', ['certificate_no' => $deathRecord->certificate_no]);

        return Pdf::loadView('vital.death-certificate-pdf', compact('deathRecord'))->setPaper('a4')->download('death-'.$deathRecord->certificate_no.'.pdf');
    }

    private function ensureBranchContext(): void
    {
        if (! $this->branchContext->id() && $this->branchContext->hasAnyActiveBranches()) {
            abort(403);
        }
    }

    private function assertSameBranch(mixed $branchId): void
    {
        $active = $this->branchContext->id();
        if ($this->branchContext->hasAnyActiveBranches() && (! $active || $branchId === null || (int) $branchId !== (int) $active)) {
            abort(404);
        }
    }

    private function patientsQuery()
    {
        $query = Patient::query()->where('is_active', true);
        $branchId = $this->branchContext->id();
        if ($branchId) {
            $query->accessibleFromBranch($branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $query->whereRaw('1 = 0');
        }

        return $query;
    }

    private function doctorsQuery()
    {
        $query = Staff::query()->where('is_active', true);
        $branchId = $this->branchContext->id();
        if ($branchId) {
            $query->where('branch_id', $branchId);
        } elseif ($this->branchContext->hasAnyActiveBranches()) {
            $query->whereRaw('1 = 0');
        }

        return $query->orderBy('name');
    }
}

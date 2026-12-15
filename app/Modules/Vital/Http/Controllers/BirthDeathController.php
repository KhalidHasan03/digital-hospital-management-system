<?php

namespace App\Modules\Vital\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\BirthRecord;
use App\Models\DeathRecord;
use App\Models\Patient;
use App\Models\Staff;
use App\Modules\Vital\Services\CertificateService;
use App\Support\PatientRecordAudit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BirthDeathController extends Controller
{
    public function __construct(private readonly CertificateService $service, private readonly PatientRecordAudit $audit) {}

    public function index(): View
    {
        $births = BirthRecord::query()->with(['mother', 'doctor'])->latest()->paginate(25, ['*'], 'births_page');
        $deaths = DeathRecord::query()->with(['patient', 'doctor'])->latest()->paginate(25, ['*'], 'deaths_page');
        $mothers = Patient::query()->where('gender', 'female')->orderBy('name')->limit(100)->get(['id', 'name']);
        $patients = Patient::query()->orderBy('name')->limit(100)->get(['id', 'name']);
        $doctors = Staff::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']);

        return view('vital.index', compact('births', 'deaths', 'mothers', 'patients', 'doctors'));
    }

    public function storeBirth(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'child_name' => ['required', 'string', 'max:150'],
            'gender' => ['nullable', 'string', 'max:20'],
            'birth_at' => ['required', 'date'],
            'place' => ['nullable', 'string', 'max:255'],
            'mother_patient_id' => ['nullable', 'exists:patients,id'],
            'father_name' => ['nullable', 'string', 'max:150'],
            'doctor_id' => ['nullable', 'exists:staff,id'],
            'weight_kg' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string'],
        ]);
        $this->service->createBirth($data);

        return back()->with('status', 'Birth record saved.');
    }

    public function storeDeath(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'patient_id' => ['required', 'exists:patients,id'],
            'death_at' => ['required', 'date'],
            'place' => ['nullable', 'string', 'max:255'],
            'cause' => ['nullable', 'string', 'max:255'],
            'doctor_id' => ['nullable', 'exists:staff,id'],
            'note' => ['nullable', 'string'],
        ]);
        $this->service->createDeath($data);

        return back()->with('status', 'Death record saved; patient is now marked deceased.');
    }

    public function birthCertificate(BirthRecord $birthRecord)
    {
        $birthRecord->load(['mother', 'doctor']);
        if ($birthRecord->mother_patient_id) {
            $this->audit->log($birthRecord->mother_patient_id, 'birth_certificate_viewed', ['certificate_no' => $birthRecord->certificate_no]);
        }

        return Pdf::loadView('vital.birth-certificate-pdf', compact('birthRecord'))->setPaper('a4')->download('birth-'.$birthRecord->certificate_no.'.pdf');
    }

    public function deathCertificate(DeathRecord $deathRecord)
    {
        $deathRecord->load(['patient', 'doctor']);
        $this->audit->log($deathRecord->patient_id, 'death_certificate_viewed', ['certificate_no' => $deathRecord->certificate_no]);

        return Pdf::loadView('vital.death-certificate-pdf', compact('deathRecord'))->setPaper('a4')->download('death-'.$deathRecord->certificate_no.'.pdf');
    }
}

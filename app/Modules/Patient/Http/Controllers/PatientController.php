<?php

namespace App\Modules\Patient\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\Patient;
use App\Models\TpaOrganization;
use App\Modules\Patient\Http\Requests\StorePatientRequest;
use App\Modules\Patient\Http\Requests\UpdatePatientRequest;
use App\Modules\Patient\Services\PatientService;
use App\Support\PatientRecordAudit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PatientController extends Controller
{
    public function __construct(private readonly PatientService $patients, private readonly PatientRecordAudit $audit) {}

    public function index(Request $request): View
    {
        $q = Patient::query()->with('tpaOrganization')->latest();
        if ($search = $request->string('q')->toString()) {
            $q->where(function ($qq) use ($search) {
                $qq->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('patient_no', 'like', "%{$search}%");
            });
        }
        $patients = $q->paginate(15)->withQueryString();

        return view('patients.index', compact('patients', 'search'));
    }

    public function create(): View
    {
        $tpas = TpaOrganization::query()->where('is_active', true)->orderBy('name')->get();

        return view('patients.create', compact('tpas'));
    }

    public function store(StorePatientRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $allowDuplicate = $request->boolean('allow_duplicate');
        $patient = $this->patients->create($data, $allowDuplicate);

        return redirect()->route('patients.show', $patient)->with('status', 'Patient created.');
    }

    public function show(Patient $patient): View
    {
        $patient->load('tpaOrganization');
        $this->audit->log($patient->id, 'viewed', ['page' => 'profile']);

        return view('patients.show', compact('patient'));
    }

    public function edit(Patient $patient): View
    {
        $tpas = TpaOrganization::query()->where('is_active', true)->orderBy('name')->get();

        return view('patients.edit', compact('patient', 'tpas'));
    }

    public function update(UpdatePatientRequest $request, Patient $patient): RedirectResponse
    {
        $data = $request->validated();
        $allowDuplicate = $request->boolean('allow_duplicate');
        $this->patients->update($patient, $data, $allowDuplicate);

        return redirect()->route('patients.show', $patient)->with('status', 'Patient updated.');
    }

    public function destroy(Patient $patient): RedirectResponse
    {
        $patient->delete();

        return redirect()->route('patients.index')->with('status', 'Patient deleted.');
    }

    public function toggleActive(Patient $patient): RedirectResponse
    {
        $patient->update(['is_active' => ! $patient->is_active]);

        return back()->with('status', 'Patient status updated.');
    }

    public function markDeceased(Patient $patient): RedirectResponse
    {
        $patient->update(['is_dead' => true, 'is_active' => false]);

        return back()->with('status', 'Patient marked as deceased.');
    }

    public function idCard(Patient $patient): View
    {
        $patient->load('tpaOrganization');
        $this->audit->log($patient->id, 'printed', ['page' => 'id_card']);

        return view('patients.id-card', compact('patient'));
    }

    public function downloadIdCard(Patient $patient)
    {
        $patient->load('tpaOrganization');
        $this->audit->log($patient->id, 'downloaded', ['page' => 'id_card']);
        $html = view('patients.id-card', compact('patient'))->render();
        $filename = $patient->patient_no.'-id-card.html';

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate(['file' => ['required', 'file', 'mimes:csv,txt', 'max:2048']]);
        $handle = fopen($request->file('file')->getRealPath(), 'r');
        $header = fgetcsv($handle);
        if (! $header || ! in_array('name', $header, true)) {
            return back()->withErrors(['file' => 'CSV must include a name column.']);
        }
        $count = 0;
        $skipped = 0;
        $errors = [];
        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) !== count($header)) {
                $skipped++;

                continue;
            }
            $data = array_combine($header, $row);
            if (! $data || empty(trim((string) ($data['name'] ?? '')))) {
                $skipped++;

                continue;
            }
            try {
                $this->patients->create([
                    'name' => trim((string) ($data['name'] ?? '')),
                    'guardian_name' => $data['guardian_name'] ?? null,
                    'gender' => $data['gender'] ?? null,
                    'dob' => $data['dob'] ?: null,
                    'phone' => $data['phone'] ?? null,
                    'email' => $data['email'] ?: null,
                    'address' => $data['address'] ?? null,
                    'blood_group' => $data['blood_group'] ?? null,
                ], true);
                $count++;
            } catch (\Throwable $e) {
                $skipped++;
                $errors[] = ($data['name'] ?? 'row').': '.$e->getMessage();
            }
        }
        fclose($handle);
        $message = "Imported {$count} patients, skipped {$skipped}.";
        $redirect = back()->with('status', $message);
        if ($errors) {
            $redirect->with('import_errors', array_slice($errors, 0, 5));
        }

        return $redirect;
    }
}

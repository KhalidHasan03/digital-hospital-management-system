<?php

namespace App\Http\Controllers;

use App\Models\Invoice;
use App\Models\IpdAdmission;
use App\Models\Patient;
use App\Support\BranchContext;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class QuickFindController extends Controller
{
    public function __invoke(Request $request, BranchContext $branchContext): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $term = trim(strip_tags($validated['q'] ?? ''));
        if (mb_strlen($term) < 2) {
            return response()->json(['results' => []]);
        }

        $like = '%'.addcslashes($term, '\\%_').'%';
        $results = [];
        $branchId = $branchContext->id();

        if (Gate::allows('viewAny', Patient::class)) {
            $patients = Patient::query()
                ->select(['id', 'patient_no', 'name', 'phone']);

            if ($branchId) {
                $patients->accessibleFromBranch($branchId);
            } elseif ($branchContext->hasAnyActiveBranches()) {
                $patients->whereRaw('1 = 0');
            }

            $results = array_merge($results, $patients
                ->where(fn ($query) => $query
                    ->where('name', 'like', $like)
                    ->orWhere('patient_no', 'like', $like)
                    ->orWhere('phone', 'like', $like))
                ->orderBy('name')
                ->limit(5)
                ->get()
                ->map(fn (Patient $patient) => [
                    'type' => 'Patient',
                    'label' => $patient->name,
                    'detail' => trim($patient->patient_no.' / '.$patient->phone, ' /'),
                    'url' => route('patients.show', $patient),
                ])
                ->all());
        }

        if (Gate::allows('viewAny', Invoice::class)) {
            $results = array_merge($results, Invoice::query()
                ->select(['id', 'invoice_no', 'patient_id', 'status', 'due_amount'])
                ->with('patient:id,name,patient_no')
                ->where(fn ($query) => $query
                    ->where('invoice_no', 'like', $like)
                    ->orWhereHas('patient', fn ($patient) => $patient
                        ->where('name', 'like', $like)
                        ->orWhere('patient_no', 'like', $like)))
                ->latest('invoice_date')
                ->limit(5)
                ->get()
                ->map(fn (Invoice $invoice) => [
                    'type' => 'Invoice',
                    'label' => $invoice->invoice_no,
                    'detail' => trim(($invoice->patient?->name ?? 'Patient unavailable').' / '.$invoice->status.' / Due '.$invoice->due_amount),
                    'url' => route('billing.invoices.show', $invoice),
                ])
                ->all());
        }

        if (Gate::allows('viewAny', IpdAdmission::class)) {
            $results = array_merge($results, IpdAdmission::query()
                ->select(['id', 'ipd_no', 'patient_id', 'status', 'admission_at'])
                ->with('patient:id,name,patient_no')
                ->where(fn ($query) => $query
                    ->where('ipd_no', 'like', $like)
                    ->orWhereHas('patient', fn ($patient) => $patient
                        ->where('name', 'like', $like)
                        ->orWhere('patient_no', 'like', $like)))
                ->latest('admission_at')
                ->limit(5)
                ->get()
                ->map(fn (IpdAdmission $admission) => [
                    'type' => 'Admission',
                    'label' => $admission->ipd_no,
                    'detail' => trim(($admission->patient?->name ?? 'Patient unavailable').' / '.$admission->status),
                    'url' => route('ipd.admissions.show', $admission),
                ])
                ->all());
        }

        return response()->json(['results' => array_slice($results, 0, 12)]);
    }
}

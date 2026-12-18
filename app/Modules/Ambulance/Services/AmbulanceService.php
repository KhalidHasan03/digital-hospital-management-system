<?php

namespace App\Modules\Ambulance\Services;

use App\Models\Ambulance;
use App\Models\AmbulanceCall;
use App\Models\Patient;
use App\Modules\Billing\Services\InvoiceService;
use App\Modules\Case\Services\CaseService;
use App\Support\BranchContext;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AmbulanceService
{
    public function __construct(
        private readonly InvoiceService $invoiceService,
        private readonly CaseService $caseService,
        private readonly BranchContext $branchContext,
    ) {}

    public function createCall(array $data): AmbulanceCall
    {
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            throw ValidationException::withMessages(['branch' => 'Active branch context is required.']);
        }

        return DB::transaction(function () use ($data, $branchId) {
            $ambulance = Ambulance::query()->withoutBranchScope()->lockForUpdate()->findOrFail($data['ambulance_id']);
            if ($branchId && ($ambulance->branch_id === null || (int) $ambulance->branch_id !== (int) $branchId)) {
                throw ValidationException::withMessages(['ambulance_id' => 'Selected ambulance does not belong to the active branch.']);
            }
            if (! $ambulance->is_active) {
                throw ValidationException::withMessages(['ambulance_id' => 'Selected ambulance is inactive.']);
            }

            $patient = Patient::query()->lockForUpdate()->findOrFail($data['patient_id']);
            if (! $patient->hasBranchAccess($branchId)) {
                throw ValidationException::withMessages(['patient_id' => 'Selected patient is not accessible from the active branch.']);
            }

            $case = $this->caseService->createCase($patient->id, 'ambulance');
            $caseReference = app(SequenceGenerator::class)->next('AMB-');
            $charge = number_format((float) ($data['charge'] ?? 0), 2, '.', '');

            $invoice = $this->invoiceService->create([
                'patient_id' => $patient->id,
                'case_reference_id' => $case->id,
                'visit_type' => 'ambulance',
                'invoice_date' => now()->toDateString(),
                'notes' => 'Ambulance call '.$caseReference.(! empty($data['note']) ? ' - '.$data['note'] : ''),
                'bill_notes' => 'Ambulance call '.$caseReference,
                'items' => [[
                    'item_type' => 'ambulance',
                    'reference_id' => null,
                    'description' => 'Ambulance call '.$caseReference,
                    'quantity' => 1,
                    'unit_price' => $charge,
                ]],
            ]);

            $call = AmbulanceCall::create([
                'branch_id' => $branchId,
                'case_reference' => $caseReference,
                'ambulance_id' => $ambulance->id,
                'patient_id' => $patient->id,
                'patient_name' => $patient->name,
                'contact' => $data['contact'] ?? null,
                'pickup_point' => $data['pickup_point'] ?? null,
                'destination' => $data['destination'] ?? null,
                'call_at' => $data['call_at'] ?? now(),
                'charge' => $charge,
                'status' => $data['status'] ?? 'scheduled',
                'bill_id' => $invoice->bill_id,
                'invoice_id' => $invoice->id,
                'created_by' => Auth::id(),
            ]);

            $ambulance->update(['status' => 'on_call']);

            return $call;
        });
    }
}

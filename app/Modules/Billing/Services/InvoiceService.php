<?php

namespace App\Modules\Billing\Services;

use App\Models\Bill;
use App\Models\CaseReference;
use App\Models\Invoice;
use App\Models\Patient;
use App\Support\BranchContext;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class InvoiceService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly BillCalculator $calculator,
        private readonly BranchContext $branchContext,
    ) {}

    public function create(array $data): Invoice
    {
        $items = $data['items'] ?? [];
        if (empty($items)) {
            throw new InvalidArgumentException('At least one invoice item is required.');
        }

        return DB::transaction(function () use ($data, $items) {
            $branchId = $this->branchContext->id();
            $patient = Patient::query()->findOrFail($data['patient_id']);
            if (! $patient->hasBranchAccess($branchId)) {
                throw ValidationException::withMessages(['patient_id' => 'Selected patient is not accessible from the active branch.']);
            }

            $caseReferenceId = $data['case_reference_id'] ?? null;
            if ($caseReferenceId) {
                $case = CaseReference::query()->findOrFail($caseReferenceId);
                if ((int) $case->patient_id !== (int) $patient->id) {
                    throw ValidationException::withMessages(['case_reference_id' => 'Selected case is invalid for this patient.']);
                }
                if ($branchId && ($case->branch_id === null || (int) $case->branch_id !== (int) $branchId)) {
                    throw ValidationException::withMessages(['case_reference_id' => 'Selected case is invalid for the active branch.']);
                }
            }

            $bill = Bill::create([
                'branch_id' => $branchId,
                'bill_no' => $this->sequences->next('BILL'),
                'patient_id' => $data['patient_id'],
                'case_reference_id' => $caseReferenceId,
                'visit_type' => $data['visit_type'] ?? 'opd',
                'bill_date' => $data['bill_date'] ?? $data['invoice_date'] ?? now()->toDateString(),
                'status' => 'closed',
                'notes' => $data['bill_notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $totals = $this->calculator->calculate(
                $items,
                (string) ($data['discount_percent'] ?? '0'),
                (string) ($data['tax_percent'] ?? '0'),
            );

            $invoice = Invoice::create([
                'branch_id' => $branchId,
                'invoice_no' => $this->sequences->next('INV'),
                'bill_id' => $bill->id,
                'patient_id' => $data['patient_id'],
                'case_reference_id' => $caseReferenceId,
                'invoice_date' => $data['invoice_date'] ?? now()->toDateString(),
                'subtotal' => $totals['subtotal'],
                'discount_percent' => $totals['discount_percent'],
                'discount_amount' => $totals['discount_amount'],
                'tax_percent' => $totals['tax_percent'],
                'tax_amount' => $totals['tax_amount'],
                'gross_amount' => $totals['gross_amount'],
                'net_amount' => $totals['net_amount'],
                'paid_amount' => '0.00',
                'due_amount' => $totals['net_amount'],
                'refund_amount' => '0.00',
                'status' => 'issued',
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($totals['items'] as $item) {
                $invoice->items()->create($item);
            }

            $bill->update(['invoice_id' => $invoice->id]);

            return $invoice->fresh(['items', 'bill', 'patient', 'payments']);
        });
    }
}

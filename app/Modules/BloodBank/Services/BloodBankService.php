<?php

namespace App\Modules\BloodBank\Services;

use App\Models\Bill;
use App\Models\BloodBag;
use App\Models\BloodIssue;
use App\Models\BloodIssueItem;
use App\Models\CaseReference;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\Staff;
use App\Modules\Billing\Services\BillCalculator;
use App\Support\BranchContext;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BloodBankService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly BillCalculator $calculator,
        private readonly BranchContext $branchContext,
    ) {}

    public function createIssue(array $data): BloodIssue
    {
        $items = collect($data['items'] ?? [])->filter(fn ($i) => ! empty($i['blood_bag_id']))->values();
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'At least one blood bag is required.']);
        }
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            throw ValidationException::withMessages(['branch' => 'Active branch context is required.']);
        }

        return DB::transaction(function () use ($data, $items, $branchId) {
            $patient = Patient::query()->lockForUpdate()->findOrFail($data['patient_id']);
            if (! $patient->canReceiveClinicalServices()) {
                throw ValidationException::withMessages(['patient_id' => 'Patient is not eligible for blood issue.']);
            }
            if (! $patient->hasBranchAccess($branchId)) {
                throw ValidationException::withMessages(['patient_id' => 'Selected patient is not accessible from the active branch.']);
            }

            $caseId = $data['case_reference_id'] ?? null;
            if ($caseId) {
                $case = CaseReference::query()->lockForUpdate()->findOrFail($caseId);
                if ((int) $case->patient_id !== (int) $patient->id || $case->closed_at) {
                    throw ValidationException::withMessages(['case_reference_id' => 'Invalid case for patient.']);
                }
                if ($branchId && ($case->branch_id === null || (int) $case->branch_id !== (int) $branchId)) {
                    throw ValidationException::withMessages(['case_reference_id' => 'Selected case does not belong to the active branch.']);
                }
            }

            $doctorId = $data['doctor_id'] ?? null;
            if ($doctorId) {
                $doctor = Staff::query()->findOrFail($doctorId);
                if (! $doctor->is_active || $doctor->trashed()) {
                    throw ValidationException::withMessages(['doctor_id' => 'Selected doctor is inactive.']);
                }
                if ($branchId && ($doctor->branch_id === null || (int) $doctor->branch_id !== (int) $branchId)) {
                    throw ValidationException::withMessages(['doctor_id' => 'Selected doctor does not belong to the active branch.']);
                }
            }

            $calcItems = [];
            $prepared = [];
            foreach ($items as $row) {
                $bag = BloodBag::query()->withoutBranchScope()->with(['bloodGroup', 'component'])->lockForUpdate()->findOrFail($row['blood_bag_id']);
                if ($branchId && ($bag->branch_id === null || (int) $bag->branch_id !== (int) $branchId)) {
                    throw ValidationException::withMessages(['items' => "Bag {$bag->bag_no} does not belong to the active branch."]);
                }
                if ($bag->status !== 'available') {
                    throw ValidationException::withMessages(['items' => "Bag {$bag->bag_no} is not available."]);
                }
                if ($bag->expiry_date && $bag->expiry_date->isPast()) {
                    $bag->update(['status' => 'expired']);
                    throw ValidationException::withMessages(['items' => "Bag {$bag->bag_no} is expired."]);
                }
                $amount = $this->calculator->toMoney((string) ($row['amount'] ?? $data['default_amount'] ?? '0'));
                $desc = 'Blood Bag '.$bag->bag_no.' ('.$bag->bloodGroup?->name.'/'.$bag->component?->name.')';
                $calcItems[] = ['description' => $desc, 'quantity' => '1.00', 'unit_price' => $amount, 'amount' => $amount];
                $prepared[] = ['bag' => $bag, 'amount' => $amount, 'description' => $desc];
            }

            $totals = $this->calculator->calculate($calcItems, (string) ($data['discount_percent'] ?? '0'), '0');

            $issue = BloodIssue::create([
                'branch_id' => $branchId,
                'issue_no' => $this->sequences->next('BLD'),
                'patient_id' => $patient->id,
                'case_reference_id' => $caseId,
                'doctor_id' => $doctorId,
                'issue_date' => $data['issue_date'] ?? now()->toDateString(),
                'subtotal' => $totals['subtotal'],
                'discount_percent' => $totals['discount_percent'],
                'discount_amount' => $totals['discount_amount'],
                'tax_amount' => $totals['tax_amount'],
                'net_amount' => $totals['net_amount'],
                'status' => 'issued',
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($prepared as $row) {
                BloodIssueItem::create([
                    'blood_issue_id' => $issue->id,
                    'blood_bag_id' => $row['bag']->id,
                    'amount' => $row['amount'],
                ]);
                $row['bag']->update(['status' => 'issued']);
            }

            $bill = Bill::create([
                'branch_id' => $branchId,
                'bill_no' => $this->sequences->next('BILL'),
                'patient_id' => $patient->id,
                'case_reference_id' => $caseId,
                'visit_type' => 'blood_bank',
                'bill_date' => $data['issue_date'] ?? now()->toDateString(),
                'status' => 'closed',
                'notes' => 'Blood issue '.$issue->issue_no,
                'created_by' => Auth::id(),
            ]);

            $invoice = Invoice::create([
                'branch_id' => $branchId,
                'invoice_no' => $this->sequences->next('INV'),
                'bill_id' => $bill->id,
                'patient_id' => $patient->id,
                'case_reference_id' => $caseId,
                'invoice_date' => $data['issue_date'] ?? now()->toDateString(),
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
                'notes' => 'Blood issue '.$issue->issue_no,
                'created_by' => Auth::id(),
            ]);
            foreach ($totals['items'] as $item) {
                $invoice->items()->create($item);
            }
            $bill->update(['invoice_id' => $invoice->id]);
            $issue->update(['invoice_id' => $invoice->id]);

            return $issue->fresh(['items.bag.bloodGroup', 'items.bag.component', 'patient', 'invoice']);
        });
    }
}

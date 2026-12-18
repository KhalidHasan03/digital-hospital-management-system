<?php

namespace App\Modules\Lab\Services;

use App\Models\Bill;
use App\Models\CaseReference;
use App\Models\Invoice;
use App\Models\LabBill;
use App\Models\LabTest;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Staff;
use App\Modules\Billing\Services\BillCalculator;
use App\Support\BranchContext;
use App\Support\PatientRecordAudit;
use App\Support\SequenceGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class LabBillingService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly BillCalculator $calculator,
        private readonly PatientRecordAudit $audit,
        private readonly BranchContext $branchContext,
    ) {}

    public function create(string $labType, array $data): LabBill
    {
        $items = collect($data['items'] ?? [])->filter(fn ($i) => ! empty($i['lab_test_id']))->values();
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'At least one test is required.']);
        }
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            throw ValidationException::withMessages(['branch' => 'Active branch context is required.']);
        }

        return DB::transaction(function () use ($labType, $data, $items, $branchId) {
            $patient = Patient::query()->lockForUpdate()->findOrFail($data['patient_id']);
            if (! $patient->canReceiveClinicalServices()) {
                throw ValidationException::withMessages(['patient_id' => 'Patient is not eligible for lab billing.']);
            }
            if (! $patient->hasBranchAccess($branchId)) {
                throw ValidationException::withMessages(['patient_id' => 'Selected patient is not accessible from the active branch.']);
            }

            $caseId = $data['case_reference_id'] ?? null;
            if ($caseId) {
                $case = CaseReference::query()->lockForUpdate()->findOrFail($caseId);
                if ((int) $case->patient_id !== (int) $patient->id) {
                    throw ValidationException::withMessages(['case_reference_id' => 'Selected case does not belong to this patient.']);
                }
                if ($case->closed_at) {
                    throw ValidationException::withMessages(['case_reference_id' => 'Selected case is closed.']);
                }
                if ($branchId && ($case->branch_id === null || (int) $case->branch_id !== (int) $branchId)) {
                    throw ValidationException::withMessages(['case_reference_id' => 'Selected case does not belong to the active branch.']);
                }
            }

            $prescriptionId = $data['prescription_id'] ?? null;
            if ($prescriptionId) {
                $prescription = Prescription::query()->withoutBranchScope()->findOrFail($prescriptionId);
                if ((int) $prescription->patient_id !== (int) $patient->id) {
                    throw ValidationException::withMessages(['prescription_id' => 'Selected prescription does not belong to this patient.']);
                }
                if ($branchId && ($prescription->branch_id === null || (int) $prescription->branch_id !== (int) $branchId)) {
                    throw ValidationException::withMessages(['prescription_id' => 'Selected prescription does not belong to the active branch.']);
                }
                if (! $caseId && $prescription->case_reference_id) {
                    $caseId = $prescription->case_reference_id;
                    $case = CaseReference::query()->lockForUpdate()->find($caseId);
                    if (! $case) {
                        throw ValidationException::withMessages(['case_reference_id' => 'Selected case is invalid.']);
                    }
                    if ((int) $case->patient_id !== (int) $patient->id) {
                        throw ValidationException::withMessages(['case_reference_id' => 'Selected case does not belong to this patient.']);
                    }
                    if ($case->closed_at) {
                        throw ValidationException::withMessages(['case_reference_id' => 'Selected case is closed.']);
                    }
                    if ($branchId && ($case->branch_id === null || (int) $case->branch_id !== (int) $branchId)) {
                        throw ValidationException::withMessages(['case_reference_id' => 'Selected case does not belong to the active branch.']);
                    }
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
            $testRows = [];
            foreach ($items as $row) {
                $test = LabTest::query()->with('parameters')->findOrFail($row['lab_test_id']);
                if ($test->lab_type !== $labType || ! $test->is_active) {
                    throw ValidationException::withMessages(['items' => 'Selected test is invalid for this lab type.']);
                }
                $price = $this->calculator->toMoney((string) ($row['price'] ?? $test->standard_charge));
                $calcItems[] = ['description' => $test->name, 'quantity' => '1.00', 'unit_price' => $price, 'amount' => $price];
                $testRows[] = ['test' => $test, 'price' => $price];
            }

            $totals = $this->calculator->calculate($calcItems, (string) ($data['discount_percent'] ?? '0'), '0');

            $prefix = $labType === 'radiology' ? 'RAD' : 'PATH';
            $labBill = LabBill::create([
                'branch_id' => $branchId,
                'bill_no' => $this->sequences->next($prefix),
                'lab_type' => $labType,
                'patient_id' => $patient->id,
                'case_reference_id' => $caseId,
                'prescription_id' => $prescriptionId,
                'doctor_id' => $doctorId,
                'tpa_enabled' => (bool) ($data['tpa_enabled'] ?? false),
                'tpa_organization_id' => ! empty($data['tpa_enabled']) ? ($data['tpa_organization_id'] ?? null) : null,
                'bill_date' => $data['bill_date'] ?? now()->toDateString(),
                'subtotal' => $totals['subtotal'],
                'discount_percent' => $totals['discount_percent'],
                'discount_amount' => $totals['discount_amount'],
                'tax_amount' => $totals['tax_amount'],
                'net_amount' => $totals['net_amount'],
                'status' => 'pending',
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            foreach ($testRows as $row) {
                $item = $labBill->items()->create([
                    'lab_test_id' => $row['test']->id,
                    'test_name' => $row['test']->name,
                    'price' => $row['price'],
                    'report_status' => 'pending',
                ]);

                foreach ($row['test']->parameters as $param) {
                    $item->results()->create([
                        'lab_test_parameter_id' => $param->id,
                        'parameter_name' => $param->name,
                        'reference_range' => $param->reference_range,
                        'unit' => $param->unit,
                    ]);
                }
            }

            $bill = Bill::create([
                'branch_id' => $branchId,
                'bill_no' => $this->sequences->next('BILL'),
                'patient_id' => $patient->id,
                'case_reference_id' => $caseId,
                'visit_type' => $labType,
                'bill_date' => $data['bill_date'] ?? now()->toDateString(),
                'status' => 'closed',
                'notes' => strtoupper($labType).' bill '.$labBill->bill_no,
                'created_by' => Auth::id(),
            ]);

            $invoice = Invoice::create([
                'branch_id' => $branchId,
                'invoice_no' => $this->sequences->next('INV'),
                'bill_id' => $bill->id,
                'patient_id' => $patient->id,
                'case_reference_id' => $caseId,
                'invoice_date' => $data['bill_date'] ?? now()->toDateString(),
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
                'notes' => strtoupper($labType).' bill '.$labBill->bill_no,
                'created_by' => Auth::id(),
            ]);

            foreach ($totals['items'] as $item) {
                $invoice->items()->create($item);
            }
            $bill->update(['invoice_id' => $invoice->id]);
            $labBill->update(['invoice_id' => $invoice->id]);

            return $labBill->fresh(['items.results', 'patient', 'invoice']);
        });
    }

    public function saveResults(LabBill $labBill, array $data): LabBill
    {
        return DB::transaction(function () use ($labBill, $data) {
            $labBill = LabBill::query()->with('items.results')->lockForUpdate()->findOrFail($labBill->id);
            foreach (($data['items'] ?? []) as $itemId => $payload) {
                $item = $labBill->items->firstWhere('id', (int) $itemId);
                if (! $item) {
                    continue;
                }
                $status = $payload['report_status'] ?? $item->report_status;
                if (! in_array($status, ['pending', 'collected', 'reported'], true)) {
                    throw ValidationException::withMessages(['status' => 'Invalid report status.']);
                }
                $item->update([
                    'report_status' => $status,
                    'result_notes' => $payload['result_notes'] ?? $item->result_notes,
                    'collected_at' => $status === 'collected' && ! $item->collected_at ? now() : $item->collected_at,
                    'reported_at' => $status === 'reported' ? now() : ($status !== 'reported' ? null : $item->reported_at),
                    'reported_by' => $status === 'reported' ? Auth::id() : $item->reported_by,
                ]);

                foreach (($payload['results'] ?? []) as $resultId => $r) {
                    $result = $item->results->firstWhere('id', (int) $resultId);
                    if ($result) {
                        $result->update(['result_value' => $r['result_value'] ?? null, 'remark' => $r['remark'] ?? null]);
                    }
                }
            }

            $labBill->refresh()->load('items');
            $statuses = $labBill->items->pluck('report_status');
            $billStatus = 'pending';
            if ($statuses->count() > 0 && $statuses->every(fn ($s) => $s === 'reported')) {
                $billStatus = 'reported';
            } elseif ($statuses->contains('collected') || $statuses->contains('reported')) {
                $billStatus = 'collected';
            }
            $labBill->update(['status' => $billStatus]);

            return $labBill->fresh(['items.results', 'patient', 'doctor', 'invoice', 'caseReference', 'prescription']);
        });
    }

    public function renderReportPdf(LabBill $labBill)
    {
        $labBill->load(['items.results', 'items.test', 'patient', 'doctor', 'caseReference', 'prescription']);
        $this->audit->log($labBill->patient_id, $labBill->lab_type.'_report_printed', ['lab_bill_id' => $labBill->id, 'bill_no' => $labBill->bill_no]);

        return Pdf::loadView('lab.report-pdf', compact('labBill'));
    }
}

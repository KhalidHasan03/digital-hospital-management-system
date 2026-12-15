<?php

namespace App\Modules\Pharmacy\Services;

use App\Models\Bill;
use App\Models\CaseReference;
use App\Models\Invoice;
use App\Models\MedicineBatch;
use App\Models\Patient;
use App\Models\PharmacySale;
use App\Models\PharmacySaleItem;
use App\Models\Prescription;
use App\Models\Staff;
use App\Modules\Billing\Services\BillCalculator;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PharmacySaleService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly BillCalculator $calculator,
    ) {}

    public function create(array $data): PharmacySale
    {
        $items = collect($data['items'] ?? [])->filter(fn ($i) => ! empty($i['medicine_batch_id']) && (float) ($i['quantity'] ?? 0) > 0)->values();
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'At least one medicine item is required.']);
        }

        return DB::transaction(function () use ($data, $items) {
            $patient = Patient::query()->lockForUpdate()->findOrFail($data['patient_id']);
            if (! $patient->canReceiveClinicalServices()) {
                throw ValidationException::withMessages(['patient_id' => 'Patient is not eligible for pharmacy sale.']);
            }

            $doctorId = $data['doctor_id'] ?? null;
            if ($doctorId) {
                $doctor = Staff::query()->findOrFail($doctorId);
                if (! $doctor->is_active || $doctor->trashed()) {
                    throw ValidationException::withMessages(['doctor_id' => 'Selected doctor is inactive.']);
                }
                if (! $doctor->is_doctor) {
                    throw ValidationException::withMessages(['doctor_id' => 'Selected staff is not a doctor.']);
                }
            }

            $caseId = $data['case_reference_id'] ?? null;
            if ($caseId) {
                $case = CaseReference::query()->lockForUpdate()->findOrFail($caseId);
                if ($case->patient_id !== $patient->id) {
                    throw ValidationException::withMessages(['case_reference_id' => 'Selected case does not belong to this patient.']);
                }
                if ($case->closed_at) {
                    throw ValidationException::withMessages(['case_reference_id' => 'Selected case is closed.']);
                }
            }

            $prescriptionId = $data['prescription_id'] ?? null;
            if ($prescriptionId) {
                $prescription = Prescription::query()->findOrFail($prescriptionId);
                if ($prescription->patient_id !== $patient->id) {
                    throw ValidationException::withMessages(['prescription_id' => 'Selected prescription does not belong to this patient.']);
                }
                if (! $caseId && $prescription->case_reference_id) {
                    $caseId = $prescription->case_reference_id;
                }
                if (! $doctorId && $prescription->doctor_id) {
                    $doctorId = $prescription->doctor_id;
                }
            }

            $subtotal = '0.00';
            $taxAmount = '0.00';
            $prepared = [];

            foreach ($items as $row) {
                $batch = MedicineBatch::query()->with('medicine')->lockForUpdate()->findOrFail($row['medicine_batch_id']);
                if (! $batch->is_active || ! $batch->medicine?->is_active) {
                    throw ValidationException::withMessages(['items' => 'Selected medicine/batch is inactive.']);
                }
                if ($batch->expiry_date && $batch->expiry_date->isPast()) {
                    throw ValidationException::withMessages(['items' => "Batch {$batch->batch_no} is expired."]);
                }
                $qty = $this->calculator->toMoney((string) $row['quantity']);
                if (bccomp($qty, '0.00', 2) <= 0) {
                    throw ValidationException::withMessages(['items' => 'Quantity must be greater than zero.']);
                }
                $available = $this->calculator->sub((string) $batch->stock_qty, (string) $batch->sold_qty);
                if (bccomp($qty, $available, 2) === 1) {
                    throw ValidationException::withMessages(['items' => "Insufficient stock for {$batch->medicine->name} ({$batch->batch_no}). Available: {$available}"]);
                }

                $unit = $this->calculator->toMoney((string) ($row['unit_price'] ?? $batch->sale_price ?? $batch->medicine->selling_price ?? '0'));
                $taxPct = $this->calculator->toMoney((string) ($row['tax_percent'] ?? $batch->tax_percent ?? $batch->medicine->tax_percent ?? '0'));
                $line = $this->calculator->mul($qty, $unit);
                $lineTax = $this->calculator->mul($line, bcdiv($taxPct, '100', 6));
                $subtotal = $this->calculator->add($subtotal, $line);
                $taxAmount = $this->calculator->add($taxAmount, $lineTax);

                $prepared[] = [
                    'batch' => $batch,
                    'medicine_id' => $batch->medicine_id,
                    'medicine_batch_id' => $batch->id,
                    'quantity' => $qty,
                    'unit_price' => $unit,
                    'tax_percent' => $taxPct,
                    'amount' => $line,
                    'description' => $batch->medicine->name.' ('.$batch->batch_no.')',
                ];
            }

            $discountPercent = $this->calculator->toMoney((string) ($data['discount_percent'] ?? '0'));
            if (bccomp($discountPercent, '0.00', 2) === -1) {
                $discountPercent = '0.00';
            }
            if (bccomp($discountPercent, '100.00', 2) === 1) {
                $discountPercent = '100.00';
            }
            $discountAmount = $this->calculator->mul($subtotal, bcdiv($discountPercent, '100', 6));
            $gross = $this->calculator->sub($subtotal, $discountAmount);
            if (bccomp($gross, '0.00', 2) === -1) {
                $gross = '0.00';
                $discountAmount = $subtotal;
            }
            $net = $this->calculator->add($gross, $taxAmount);

            $sale = PharmacySale::create([
                'branch_id' => $data['branch_id'] ?? null,
                'sale_no' => $this->sequences->next('PHB'),
                'patient_id' => $patient->id,
                'case_reference_id' => $caseId,
                'prescription_id' => $prescriptionId,
                'doctor_id' => $doctorId,
                'sale_date' => $data['sale_date'] ?? now()->toDateString(),
                'subtotal' => $subtotal,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'net_amount' => $net,
                'status' => 'completed',
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
            ]);

            $invoiceItems = [];
            foreach ($prepared as $row) {
                PharmacySaleItem::create([
                    'pharmacy_sale_id' => $sale->id,
                    'medicine_id' => $row['medicine_id'],
                    'medicine_batch_id' => $row['medicine_batch_id'],
                    'quantity' => $row['quantity'],
                    'unit_price' => $row['unit_price'],
                    'tax_percent' => $row['tax_percent'],
                    'amount' => $row['amount'],
                ]);

                $batch = $row['batch'];
                $batch->update(['sold_qty' => $this->calculator->add((string) $batch->sold_qty, $row['quantity'])]);

                $invoiceItems[] = [
                    'description' => $row['description'],
                    'quantity' => $row['quantity'],
                    'unit_price' => $row['unit_price'],
                    'amount' => $row['amount'],
                ];
            }

            $bill = Bill::create([
                'branch_id' => $data['branch_id'] ?? null,
                'bill_no' => $this->sequences->next('BILL'),
                'patient_id' => $patient->id,
                'case_reference_id' => $caseId,
                'visit_type' => 'pharmacy',
                'bill_date' => $data['sale_date'] ?? now()->toDateString(),
                'status' => 'closed',
                'notes' => 'Pharmacy sale '.$sale->sale_no,
                'created_by' => Auth::id(),
            ]);

            $invoice = Invoice::create([
                'branch_id' => $data['branch_id'] ?? null,
                'invoice_no' => $this->sequences->next('INV'),
                'bill_id' => $bill->id,
                'patient_id' => $patient->id,
                'case_reference_id' => $caseId,
                'invoice_date' => $data['sale_date'] ?? now()->toDateString(),
                'subtotal' => $subtotal,
                'discount_percent' => $discountPercent,
                'discount_amount' => $discountAmount,
                'tax_percent' => '0.00',
                'tax_amount' => $taxAmount,
                'gross_amount' => $gross,
                'net_amount' => $net,
                'paid_amount' => '0.00',
                'due_amount' => $net,
                'refund_amount' => '0.00',
                'status' => 'issued',
                'notes' => 'Pharmacy sale '.$sale->sale_no,
                'created_by' => Auth::id(),
            ]);

            foreach ($invoiceItems as $item) {
                $invoice->items()->create($item);
            }
            $bill->update(['invoice_id' => $invoice->id]);
            $sale->update(['invoice_id' => $invoice->id]);

            return $sale->fresh(['items.medicine', 'items.batch', 'patient', 'doctor', 'invoice', 'caseReference', 'prescription']);
        });
    }
}

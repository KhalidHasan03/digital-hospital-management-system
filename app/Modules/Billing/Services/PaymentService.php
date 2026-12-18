<?php

namespace App\Modules\Billing\Services;

use App\Models\Invoice;
use App\Models\Payment;
use App\Modules\Dashboard\Services\DashboardService;
use App\Support\BranchContext;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PaymentService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly BillCalculator $calculator,
        private readonly BranchContext $branchContext,
    ) {}

    public function record(Invoice $invoice, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $data) {
            $branchId = $this->branchContext->id();
            if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
                throw ValidationException::withMessages(['branch' => 'Active branch context is required.']);
            }
            $invoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            if ($branchId && ($invoice->branch_id === null || (int) $invoice->branch_id !== (int) $branchId)) {
                throw ValidationException::withMessages(['invoice' => 'Selected invoice does not belong to the active branch.']);
            }
            $type = $data['type'] ?? 'payment';
            $amount = $this->calculator->toMoney((string) $data['amount']);

            if (bccomp($amount, '0.00', 2) <= 0) {
                throw ValidationException::withMessages(['amount' => 'Amount must be greater than zero.']);
            }

            if ($invoice->status === 'void') {
                throw ValidationException::withMessages(['invoice' => 'Cannot record payment for a void invoice.']);
            }

            $paid = $this->calculator->toMoney((string) $invoice->paid_amount);
            $refunded = $this->calculator->toMoney((string) $invoice->refund_amount);
            $net = $this->calculator->toMoney((string) $invoice->net_amount);
            $due = $this->calculator->sub($net, $this->calculator->sub($paid, $refunded));
            if (bccomp($due, '0.00', 2) === -1) {
                $due = '0.00';
            }

            if ($type === 'refund') {
                $maxRefund = $this->calculator->sub($paid, $refunded);
                if (bccomp($amount, $maxRefund, 2) === 1) {
                    throw ValidationException::withMessages(['amount' => 'Refund cannot exceed net collected amount ('.$maxRefund.').']);
                }
            } else {
                if (bccomp($amount, $due, 2) === 1) {
                    throw ValidationException::withMessages(['amount' => 'Payment cannot exceed due amount ('.$due.').']);
                }
            }

            $payment = Payment::create([
                'branch_id' => $invoice->branch_id ?? $branchId,
                'payment_no' => $this->sequences->next($type === 'refund' ? 'REF' : 'PAY'),
                'invoice_id' => $invoice->id,
                'patient_id' => $invoice->patient_id,
                'type' => $type,
                'amount' => $amount,
                'method' => $data['method'] ?? 'cash',
                'paid_at' => $data['paid_at'] ?? now(),
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'received_by' => Auth::id(),
                'refunded_payment_id' => $data['refunded_payment_id'] ?? null,
            ]);

            $this->refreshInvoiceTotals($invoice);

            DashboardService::flush();

            return $payment->fresh(['invoice']);
        });
    }

    public function refreshInvoiceTotals(Invoice $invoice): Invoice
    {
        $invoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
        $payments = Payment::query()->where('invoice_id', $invoice->id)->get();
        $paid = '0.00';
        $refunded = '0.00';
        foreach ($payments as $p) {
            if ($p->type === 'refund') {
                $refunded = $this->calculator->add($refunded, (string) $p->amount);
            } else {
                $paid = $this->calculator->add($paid, (string) $p->amount);
            }
        }

        $net = $this->calculator->toMoney((string) $invoice->net_amount);
        $netCollected = $this->calculator->sub($paid, $refunded);
        if (bccomp($netCollected, '0.00', 2) === -1) {
            $netCollected = '0.00';
        }
        $due = $this->calculator->sub($net, $netCollected);
        if (bccomp($due, '0.00', 2) === -1) {
            $due = '0.00';
        }

        $status = $invoice->status;
        if ($status !== 'void') {
            if (bccomp($due, '0.00', 2) === 0 && bccomp($net, '0.00', 2) >= 0) {
                $status = 'paid';
            } elseif (bccomp($netCollected, '0.00', 2) === 1) {
                $status = 'partially_paid';
            } else {
                $status = 'issued';
            }
        }

        $invoice->update([
            'paid_amount' => $paid,
            'refund_amount' => $refunded,
            'due_amount' => $due,
            'status' => $status,
        ]);

        DashboardService::flush();

        return $invoice->fresh();
    }
}

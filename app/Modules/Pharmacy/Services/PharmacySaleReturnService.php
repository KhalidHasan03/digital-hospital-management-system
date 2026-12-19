<?php

namespace App\Modules\Pharmacy\Services;

use App\Models\Invoice;
use App\Models\MedicineBatch;
use App\Models\PharmacySale;
use App\Models\PharmacySaleReturn;
use App\Models\PharmacySaleReturnItem;
use App\Modules\Billing\Services\BillCalculator;
use App\Modules\Billing\Services\PaymentService;
use App\Support\BranchContext;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PharmacySaleReturnService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly BillCalculator $calculator,
        private readonly PaymentService $payments,
        private readonly BranchContext $branchContext,
    ) {}

    public function create(PharmacySale $sale, array $data): PharmacySaleReturn
    {
        $items = collect($data['items'] ?? [])->filter(fn ($i) => ! empty($i['pharmacy_sale_item_id']) && (float) ($i['quantity'] ?? 0) > 0)->values();
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'At least one return item is required.']);
        }
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            throw ValidationException::withMessages(['branch' => 'Active branch context is required.']);
        }

        return DB::transaction(function () use ($sale, $items, $data, $branchId) {
            $sale = PharmacySale::query()->withoutBranchScope()->with(['items'])->lockForUpdate()->findOrFail($sale->id);
            if ($branchId && ($sale->branch_id === null || (int) $sale->branch_id !== (int) $branchId)) {
                throw ValidationException::withMessages(['sale' => 'Selected sale does not belong to the active branch.']);
            }

            $invoice = null;
            if ($sale->invoice_id) {
                $invoice = Invoice::query()->withoutBranchScope()->lockForUpdate()->find($sale->invoice_id);
            }
            if (! $invoice) {
                throw ValidationException::withMessages(['sale' => 'Sale has no invoice to refund.']);
            }
            if ($branchId && ($invoice->branch_id === null || (int) $invoice->branch_id !== (int) $branchId)) {
                throw ValidationException::withMessages(['sale' => 'Sale invoice does not belong to the active branch.']);
            }
            if ($sale->branch_id !== null && $invoice->branch_id !== null && (int) $invoice->branch_id !== (int) $sale->branch_id) {
                throw ValidationException::withMessages(['sale' => 'Sale invoice does not match the sale branch.']);
            }

            $return = PharmacySaleReturn::create([
                'branch_id' => $branchId ?? $sale->branch_id,
                'return_no' => $this->sequences->next('PHR'),
                'pharmacy_sale_id' => $sale->id,
                'patient_id' => $sale->patient_id,
                'invoice_id' => $sale->invoice_id,
                'return_date' => $data['return_date'] ?? now()->toDateString(),
                'reason' => $data['reason'] ?? null,
                'created_by' => Auth::id(),
                'subtotal' => '0.00',
                'tax_amount' => '0.00',
                'net_amount' => '0.00',
            ]);

            $subtotal = '0.00';
            $discountAmount = '0.00';
            $taxAmount = '0.00';
            $net = '0.00';
            $saleDiscountPercent = $this->calculator->toMoney((string) ($sale->discount_percent ?? '0'));
            $expectedBranchId = $branchId ?? ($sale->branch_id !== null ? (int) $sale->branch_id : null);

            foreach ($items as $row) {
                $saleItem = $sale->items->firstWhere('id', (int) $row['pharmacy_sale_item_id']);
                if (! $saleItem) {
                    throw ValidationException::withMessages(['items' => 'Invalid sale item selected.']);
                }

                $alreadyReturned = PharmacySaleReturnItem::query()
                    ->where('pharmacy_sale_item_id', $saleItem->id)
                    ->lockForUpdate()
                    ->sum('quantity');
                $remaining = bcsub((string) $saleItem->quantity, (string) $alreadyReturned, 2);
                $qty = $this->calculator->toMoney((string) $row['quantity']);
                if (bccomp($qty, '0.00', 2) <= 0) {
                    throw ValidationException::withMessages(['items' => 'Return quantity must be greater than zero.']);
                }
                if (bccomp($qty, $remaining, 2) === 1) {
                    throw ValidationException::withMessages(['items' => 'Cannot return more than sold quantity for an item.']);
                }

                $batch = MedicineBatch::query()->withoutBranchScope()->lockForUpdate()->findOrFail($saleItem->medicine_batch_id);
                if ($expectedBranchId !== null && ($batch->branch_id === null || (int) $batch->branch_id !== $expectedBranchId)) {
                    throw ValidationException::withMessages(['items' => 'Sale item batch does not belong to the active branch.']);
                }

                $unit = $this->calculator->toMoney((string) $saleItem->unit_price);
                $taxPct = $this->calculator->toMoney((string) $saleItem->tax_percent);
                $line = $this->calculator->mul($qty, $unit);
                $lineDiscount = $this->calculator->mul($line, bcdiv($saleDiscountPercent, '100', 6));
                $lineTaxable = $this->calculator->sub($line, $lineDiscount);
                if (bccomp($lineTaxable, '0.00', 2) === -1) {
                    $lineTaxable = '0.00';
                }
                $lineTax = $this->calculator->mul($line, bcdiv($taxPct, '100', 6)); // tax was computed on line subtotal
                $lineNet = $this->calculator->add($lineTaxable, $lineTax);

                $subtotal = $this->calculator->add($subtotal, $line);
                $discountAmount = $this->calculator->add($discountAmount, $lineDiscount);
                $taxAmount = $this->calculator->add($taxAmount, $lineTax);
                $net = $this->calculator->add($net, $lineNet);

                PharmacySaleReturnItem::create([
                    'pharmacy_sale_return_id' => $return->id,
                    'pharmacy_sale_item_id' => $saleItem->id,
                    'medicine_id' => $saleItem->medicine_id,
                    'medicine_batch_id' => $saleItem->medicine_batch_id,
                    'quantity' => $qty,
                    'unit_price' => $unit,
                    'tax_percent' => $taxPct,
                    'amount' => $lineNet,
                ]);

                $newSold = bcsub((string) $batch->sold_qty, $qty, 2);
                if (bccomp($newSold, '0.00', 2) === -1) {
                    $newSold = '0.00';
                }
                $batch->update(['sold_qty' => $newSold]);
            }

            $return->update(['subtotal' => $subtotal, 'tax_amount' => $taxAmount, 'net_amount' => $net]);

            $newSubtotal = $this->calculator->sub((string) $invoice->subtotal, $subtotal);
            $newDiscount = $this->calculator->sub((string) $invoice->discount_amount, $discountAmount);
            $newGross = $this->calculator->sub((string) $invoice->gross_amount, $this->calculator->sub($subtotal, $discountAmount));
            $newTax = $this->calculator->sub((string) $invoice->tax_amount, $taxAmount);
            $newNet = $this->calculator->sub((string) $invoice->net_amount, $net);
            foreach (['newSubtotal' => &$newSubtotal, 'newDiscount' => &$newDiscount, 'newGross' => &$newGross, 'newTax' => &$newTax, 'newNet' => &$newNet] as &$value) {
                if (bccomp($value, '0.00', 2) === -1) {
                    $value = '0.00';
                }
            }
            unset($value);
            $invoice->update([
                'subtotal' => $newSubtotal,
                'discount_amount' => $newDiscount,
                'gross_amount' => $newGross,
                'tax_amount' => $newTax,
                'net_amount' => $newNet,
            ]);

            $payment = null;
            $paid = $this->calculator->toMoney((string) $invoice->paid_amount);
            $refunded = $this->calculator->toMoney((string) $invoice->refund_amount);
            $refundable = $this->calculator->sub($paid, $refunded);
            $refundAmount = bccomp($net, $refundable, 2) === 1 ? $refundable : $net;
            if (bccomp($refundAmount, '0.00', 2) === 1) {
                $payment = $this->payments->record($invoice, [
                    'type' => 'refund',
                    'amount' => $refundAmount,
                    'method' => $data['refund_method'] ?? 'cash',
                    'paid_at' => now(),
                    'notes' => 'Pharmacy return '.$return->return_no,
                ]);
                $return->update(['payment_id' => $payment->id]);
            } else {
                $this->payments->refreshInvoiceTotals($invoice);
            }

            return $return->fresh(['items.medicine', 'items.batch', 'sale', 'invoice', 'payment']);
        });
    }
}

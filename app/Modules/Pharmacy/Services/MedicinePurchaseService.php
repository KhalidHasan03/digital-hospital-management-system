<?php

namespace App\Modules\Pharmacy\Services;

use App\Models\Medicine;
use App\Models\MedicineBatch;
use App\Models\MedicinePurchase;
use App\Models\MedicinePurchaseItem;
use App\Models\Supplier;
use App\Support\BranchContext;
use App\Support\SequenceGenerator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicinePurchaseService
{
    public function __construct(
        private readonly SequenceGenerator $sequences,
        private readonly BranchContext $branchContext,
    ) {}

    public function create(array $data): MedicinePurchase
    {
        $items = collect($data['items'] ?? [])->filter(fn ($i) => ! empty($i['medicine_id']) && (float) ($i['quantity'] ?? 0) > 0)->values();
        if ($items->isEmpty()) {
            throw ValidationException::withMessages(['items' => 'At least one purchase item is required.']);
        }
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            throw ValidationException::withMessages(['branch' => 'Active branch context is required.']);
        }

        return DB::transaction(function () use ($data, $items, $branchId) {
            $supplier = Supplier::query()->findOrFail($data['supplier_id']);
            if (! $supplier->is_active) {
                throw ValidationException::withMessages(['supplier_id' => 'Supplier is inactive.']);
            }

            $purchase = MedicinePurchase::create([
                'branch_id' => $branchId,
                'purchase_no' => $this->sequences->next('PUR'),
                'supplier_id' => $supplier->id,
                'purchase_date' => $data['purchase_date'],
                'reference_no' => $data['reference_no'] ?? null,
                'notes' => $data['notes'] ?? null,
                'created_by' => Auth::id(),
                'total_amount' => 0,
            ]);

            $total = '0.00';
            foreach ($items as $row) {
                $medicine = Medicine::query()->lockForUpdate()->findOrFail($row['medicine_id']);
                if (! $medicine->is_active) {
                    throw ValidationException::withMessages(['items' => 'Selected medicine is inactive.']);
                }
                $qty = number_format((float) $row['quantity'], 2, '.', '');
                if (bccomp($qty, '0.00', 2) <= 0) {
                    throw ValidationException::withMessages(['items' => 'Quantity must be greater than zero.']);
                }
                $purchasePrice = number_format((float) ($row['purchase_price'] ?? 0), 2, '.', '');
                $salePrice = number_format((float) ($row['sale_price'] ?? $medicine->selling_price), 2, '.', '');
                $tax = number_format((float) ($row['tax_percent'] ?? $medicine->tax_percent), 2, '.', '');
                $batchNo = trim((string) $row['batch_no']);
                $expiry = $row['expiry_date'] ?? null;

                $batchQuery = MedicineBatch::query()
                    ->where('medicine_id', $medicine->id)
                    ->where('batch_no', $batchNo);
                if ($branchId) {
                    $batchQuery->where('branch_id', $branchId);
                }
                $batch = $batchQuery->lockForUpdate()->first();

                if ($batch) {
                    $batch->update([
                        'expiry_date' => $expiry ?: $batch->expiry_date,
                        'purchase_price' => $purchasePrice,
                        'sale_price' => $salePrice,
                        'tax_percent' => $tax,
                        'stock_qty' => bcadd((string) $batch->stock_qty, $qty, 2),
                        'is_active' => true,
                    ]);
                } else {
                    $batch = MedicineBatch::create([
                        'branch_id' => $branchId,
                        'medicine_id' => $medicine->id,
                        'batch_no' => $batchNo,
                        'expiry_date' => $expiry ?: null,
                        'purchase_price' => $purchasePrice,
                        'sale_price' => $salePrice,
                        'tax_percent' => $tax,
                        'stock_qty' => $qty,
                        'sold_qty' => '0.00',
                        'is_active' => true,
                    ]);
                }

                $amount = bcmul($qty, $purchasePrice, 2);
                $total = bcadd($total, $amount, 2);

                MedicinePurchaseItem::create([
                    'medicine_purchase_id' => $purchase->id,
                    'medicine_id' => $medicine->id,
                    'medicine_batch_id' => $batch->id,
                    'batch_no' => $batchNo,
                    'expiry_date' => $expiry ?: null,
                    'quantity' => $qty,
                    'purchase_price' => $purchasePrice,
                    'sale_price' => $salePrice,
                    'tax_percent' => $tax,
                    'amount' => $amount,
                ]);
            }

            $purchase->update(['total_amount' => $total]);

            return $purchase->fresh(['supplier', 'items.medicine', 'items.batch']);
        });
    }
}

<?php

namespace App\Modules\Referral\Services;

use App\Models\Invoice;
use App\Models\ReferralPerson;
use App\Models\ReferralRecord;
use App\Support\BranchContext;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReferralService
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function createPerson(array $data): ReferralPerson
    {
        return ReferralPerson::create($data + ['is_active' => true]);
    }

    public function generateForInvoice(Invoice $invoice, ReferralPerson $person): ReferralRecord
    {
        return DB::transaction(function () use ($invoice, $person) {
            $branchId = $this->requireBranchContext();
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($branchId && ((int) $invoice->branch_id !== (int) $branchId)) {
                throw ValidationException::withMessages(['invoice_id' => 'Invoice is not available in the active branch.']);
            }
            if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
                throw ValidationException::withMessages(['invoice_id' => 'Active branch context is required.']);
            }
            if ($invoice->paid_amount <= 0 || (float) $invoice->net_amount <= 0) {
                throw ValidationException::withMessages(['invoice_id' => 'Commission requires a paid invoice.']);
            }
            $exists = ReferralRecord::query()->where('invoice_id', $invoice->id)->lockForUpdate()->exists();
            if ($exists) {
                throw ValidationException::withMessages(['invoice_id' => 'Commission already exists for this invoice.']);
            }
            $percent = (float) $person->commission_percent;
            $amount = bcmul((string) $invoice->net_amount, (string) ($percent / 100), 2);

            return ReferralRecord::create([
                'referral_person_id' => $person->id,
                'patient_id' => $invoice->patient_id,
                'invoice_id' => $invoice->id,
                'invoice_amount' => $invoice->net_amount,
                'commission_percent' => number_format($percent, 2, '.', ''),
                'commission_amount' => $amount,
                'status' => 'unpaid',
                'created_by' => Auth::id(),
            ]);
        });
    }

    public function markPaid(ReferralRecord $record): ReferralRecord
    {
        $branchId = $this->requireBranchContext();
        $record = ReferralRecord::query()->with('invoice')->findOrFail($record->id);
        if ($branchId && ((int) ($record->invoice?->branch_id) !== (int) $branchId)) {
            throw ValidationException::withMessages(['referral' => 'Commission is not available in the active branch.']);
        }
        $record->update(['status' => 'paid', 'paid_at' => now()->toDateString()]);

        return $record->fresh();
    }

    private function requireBranchContext(): ?int
    {
        $branchId = $this->branchContext->id();
        if (! $branchId && $this->branchContext->hasAnyActiveBranches()) {
            throw ValidationException::withMessages(['branch_id' => 'Active branch context is required.']);
        }

        return $branchId;
    }
}

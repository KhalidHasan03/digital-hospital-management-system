<?php

namespace App\Policies;

use App\Models\Invoice;
use App\Models\User;
use App\Support\BranchContext;

class InvoicePolicy
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function viewAny(User $user): bool
    {
        return $user->can('billing.view');
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->can('billing.view') && $this->inBranch($invoice);
    }

    public function create(User $user): bool
    {
        return $user->can('billing.add');
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->can('billing.add') && $this->inBranch($invoice);
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->can('billing.delete') && $this->inBranch($invoice);
    }

    private function inBranch(Invoice $invoice): bool
    {
        $branchId = $this->branchContext->id();

        return ! $branchId || ! $invoice->branch_id || (int) $invoice->branch_id === (int) $branchId;
    }
}

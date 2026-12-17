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
        return $user->can('billing.view') && $this->hasBranchAccess();
    }

    public function view(User $user, Invoice $invoice): bool
    {
        return $user->can('billing.view') && $this->sameBranch($invoice);
    }

    public function create(User $user): bool
    {
        return $user->can('billing.add') && $this->hasBranchAccess();
    }

    public function update(User $user, Invoice $invoice): bool
    {
        return $user->can('billing.add') && $this->sameBranch($invoice);
    }

    public function delete(User $user, Invoice $invoice): bool
    {
        return $user->can('billing.delete') && $this->sameBranch($invoice);
    }

    private function hasBranchAccess(): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        return $this->branchContext->hasContext();
    }

    private function sameBranch(Invoice $invoice): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        $branchId = $this->branchContext->id();
        if (! $branchId) {
            return false;
        }

        return (int) $invoice->branch_id === (int) $branchId;
    }
}

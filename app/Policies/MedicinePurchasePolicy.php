<?php

namespace App\Policies;

use App\Models\MedicinePurchase;
use App\Models\User;
use App\Support\BranchContext;

class MedicinePurchasePolicy
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function viewAny(User $user): bool
    {
        return $user->can('pharmacy.view') && $this->hasBranchAccess();
    }

    public function view(User $user, MedicinePurchase $purchase): bool
    {
        return $user->can('pharmacy.view') && $this->sameBranch($purchase);
    }

    public function create(User $user): bool
    {
        return $user->can('pharmacy.add') && $this->hasBranchAccess();
    }

    public function update(User $user, MedicinePurchase $purchase): bool
    {
        return $user->can('pharmacy.edit') && $this->sameBranch($purchase);
    }

    private function hasBranchAccess(): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        return $this->branchContext->hasContext();
    }

    private function sameBranch(MedicinePurchase $purchase): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        $branchId = $this->branchContext->id();
        if (! $branchId) {
            return false;
        }

        return $purchase->branch_id !== null && (int) $purchase->branch_id === (int) $branchId;
    }
}

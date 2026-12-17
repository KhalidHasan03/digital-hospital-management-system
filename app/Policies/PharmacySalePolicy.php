<?php

namespace App\Policies;

use App\Models\PharmacySale;
use App\Models\User;
use App\Support\BranchContext;

class PharmacySalePolicy
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function viewAny(User $user): bool
    {
        return $user->can('pharmacy.view') && $this->hasBranchAccess();
    }

    public function view(User $user, PharmacySale $sale): bool
    {
        return $user->can('pharmacy.view') && $this->sameBranch($sale);
    }

    public function create(User $user): bool
    {
        return $user->can('pharmacy.add') && $this->hasBranchAccess();
    }

    public function update(User $user, PharmacySale $sale): bool
    {
        return $user->can('pharmacy.edit') && $this->sameBranch($sale);
    }

    public function delete(User $user, PharmacySale $sale): bool
    {
        return $user->can('pharmacy.delete') && $this->sameBranch($sale);
    }

    private function hasBranchAccess(): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        return $this->branchContext->hasContext();
    }

    private function sameBranch(PharmacySale $sale): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        $branchId = $this->branchContext->id();
        if (! $branchId) {
            return false;
        }

        return $sale->branch_id !== null && (int) $sale->branch_id === (int) $branchId;
    }
}

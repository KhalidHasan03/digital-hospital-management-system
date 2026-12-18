<?php

namespace App\Policies;

use App\Models\Ambulance;
use App\Models\User;
use App\Support\BranchContext;

class AmbulancePolicy
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function viewAny(User $user): bool
    {
        return $user->can('ambulance.view') && $this->hasBranchAccess();
    }

    public function view(User $user, Ambulance $ambulance): bool
    {
        return $user->can('ambulance.view') && $this->sameBranch($ambulance);
    }

    public function create(User $user): bool
    {
        return $user->can('ambulance.add') && $this->hasBranchAccess();
    }

    public function update(User $user, Ambulance $ambulance): bool
    {
        return $user->can('ambulance.edit') && $this->sameBranch($ambulance);
    }

    private function hasBranchAccess(): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        return $this->branchContext->hasContext();
    }

    private function sameBranch(Ambulance $ambulance): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        $branchId = $this->branchContext->id();
        if (! $branchId) {
            return false;
        }

        return $ambulance->branch_id !== null && (int) $ambulance->branch_id === (int) $branchId;
    }
}

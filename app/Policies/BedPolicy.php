<?php

namespace App\Policies;

use App\Models\Bed;
use App\Models\User;
use App\Support\BranchContext;

class BedPolicy
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function viewAny(User $user): bool
    {
        return $user->can('beds.view') && $this->hasBranchAccess();
    }

    public function view(User $user, Bed $bed): bool
    {
        return $user->can('beds.view') && $this->sameBranch($bed);
    }

    public function create(User $user): bool
    {
        return $user->can('beds.edit') && $this->hasBranchAccess();
    }

    public function update(User $user, Bed $bed): bool
    {
        return $user->can('beds.edit') && $this->sameBranch($bed);
    }

    public function delete(User $user, Bed $bed): bool
    {
        return $user->can('beds.edit') && $this->sameBranch($bed);
    }

    private function hasBranchAccess(): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        return $this->branchContext->hasContext();
    }

    private function sameBranch(Bed $bed): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        $branchId = $this->branchContext->id();
        if (! $branchId) {
            return false;
        }

        return (int) $bed->branch_id === (int) $branchId;
    }
}

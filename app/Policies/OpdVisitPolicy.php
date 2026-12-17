<?php

namespace App\Policies;

use App\Models\OpdVisit;
use App\Models\User;
use App\Support\BranchContext;

class OpdVisitPolicy
{
    public function __construct(private BranchContext $branchContext) {}

    public function viewAny(User $user): bool
    {
        return $user->can('opd.view') && $this->hasBranchAccess($user);
    }

    public function view(User $user, OpdVisit $visit): bool
    {
        return $user->can('opd.view') && $this->sameBranch($visit);
    }

    public function create(User $user): bool
    {
        return $user->can('opd.add') && $this->hasBranchAccess($user);
    }

    public function update(User $user, OpdVisit $visit): bool
    {
        return ($user->can('opd.edit') || $user->can('opd.add')) && $this->sameBranch($visit);
    }

    private function hasBranchAccess(User $user): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        return $this->branchContext->hasContext();
    }

    private function sameBranch(OpdVisit $visit): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        $branchId = $this->branchContext->id();
        if (! $branchId) {
            return false;
        }

        return (int) $visit->branch_id === (int) $branchId;
    }
}

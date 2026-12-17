<?php

namespace App\Policies;

use App\Models\IpdAdmission;
use App\Models\User;
use App\Support\BranchContext;

class IpdAdmissionPolicy
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function viewAny(User $user): bool
    {
        return $user->can('ipd.view') && $this->hasBranchAccess();
    }

    public function view(User $user, IpdAdmission $admission): bool
    {
        return $user->can('ipd.view') && $this->sameBranch($admission);
    }

    public function create(User $user): bool
    {
        return $user->can('ipd.add') && $this->hasBranchAccess();
    }

    public function update(User $user, IpdAdmission $admission): bool
    {
        return $user->can('ipd.edit') && $this->sameBranch($admission);
    }

    public function delete(User $user, IpdAdmission $admission): bool
    {
        return $user->can('ipd.delete') && $this->sameBranch($admission);
    }

    private function hasBranchAccess(): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        return $this->branchContext->hasContext();
    }

    private function sameBranch(IpdAdmission $admission): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        $branchId = $this->branchContext->id();
        if (! $branchId) {
            return false;
        }

        return (int) $admission->branch_id === (int) $branchId;
    }
}

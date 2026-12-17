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
        return $user->can('ipd.view');
    }

    public function view(User $user, IpdAdmission $admission): bool
    {
        return $user->can('ipd.view') && $this->inBranch($admission);
    }

    public function create(User $user): bool
    {
        return $user->can('ipd.add');
    }

    public function update(User $user, IpdAdmission $admission): bool
    {
        return $user->can('ipd.edit') && $this->inBranch($admission);
    }

    public function delete(User $user, IpdAdmission $admission): bool
    {
        return $user->can('ipd.delete') && $this->inBranch($admission);
    }

    private function inBranch(IpdAdmission $admission): bool
    {
        $branchId = $this->branchContext->id();

        return ! $branchId || ! $admission->branch_id || (int) $admission->branch_id === (int) $branchId;
    }
}

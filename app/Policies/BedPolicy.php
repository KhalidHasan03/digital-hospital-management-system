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
        return $user->can('beds.view');
    }

    public function view(User $user, Bed $bed): bool
    {
        return $user->can('beds.view') && $this->inBranch($bed);
    }

    public function create(User $user): bool
    {
        return $user->can('beds.edit');
    }

    public function update(User $user, Bed $bed): bool
    {
        return $user->can('beds.edit') && $this->inBranch($bed);
    }

    public function delete(User $user, Bed $bed): bool
    {
        return $user->can('beds.edit') && $this->inBranch($bed);
    }

    private function inBranch(Bed $bed): bool
    {
        $branchId = $this->branchContext->id();

        return ! $branchId || ! $bed->branch_id || (int) $bed->branch_id === (int) $branchId;
    }
}

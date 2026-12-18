<?php

namespace App\Policies;

use App\Models\AmbulanceCall;
use App\Models\User;
use App\Support\BranchContext;

class AmbulanceCallPolicy
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function viewAny(User $user): bool
    {
        return $user->can('ambulance.view') && $this->hasBranchAccess();
    }

    public function view(User $user, AmbulanceCall $call): bool
    {
        return $user->can('ambulance.view') && $this->sameBranch($call);
    }

    public function create(User $user): bool
    {
        return $user->can('ambulance.add') && $this->hasBranchAccess();
    }

    public function update(User $user, AmbulanceCall $call): bool
    {
        return $user->can('ambulance.edit') && $this->sameBranch($call);
    }

    private function hasBranchAccess(): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        return $this->branchContext->hasContext();
    }

    private function sameBranch(AmbulanceCall $call): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        $branchId = $this->branchContext->id();
        if (! $branchId) {
            return false;
        }

        return $call->branch_id !== null && (int) $call->branch_id === (int) $branchId;
    }
}

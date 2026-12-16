<?php

namespace App\Policies;

use App\Models\Patient;
use App\Models\User;
use App\Support\BranchContext;

class PatientPolicy
{
    public function __construct(private BranchContext $branchContext) {}

    public function viewAny(User $user): bool
    {
        return $user->can('patients.view') && $this->hasBranchAccess($user);
    }

    public function view(User $user, Patient $patient): bool
    {
        return $user->can('patients.view') && $this->sameBranch($user, $patient);
    }

    public function create(User $user): bool
    {
        return $user->can('patients.add') && $this->hasBranchAccess($user);
    }

    public function update(User $user, Patient $patient): bool
    {
        return $user->can('patients.edit') && $this->sameBranch($user, $patient);
    }

    public function delete(User $user, Patient $patient): bool
    {
        return $user->can('patients.delete') && $this->sameBranch($user, $patient);
    }

    public function grantBranchAccess(User $user, Patient $patient): bool
    {
        return $user->can('patients.edit') && $this->sameBranch($user, $patient);
    }

    private function hasBranchAccess(User $user): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        return $this->branchContext->hasContext();
    }

    private function sameBranch(User $user, Patient $patient): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        $branchId = $this->branchContext->id();
        if (! $branchId) {
            return false;
        }

        return $patient->hasBranchAccess($branchId);
    }
}

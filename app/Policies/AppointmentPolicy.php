<?php

namespace App\Policies;

use App\Models\Appointment;
use App\Models\User;
use App\Support\BranchContext;

class AppointmentPolicy
{
    public function __construct(private BranchContext $branchContext) {}

    public function viewAny(User $user): bool
    {
        return $user->can('appointments.view') && $this->hasBranchAccess($user);
    }

    public function view(User $user, Appointment $appointment): bool
    {
        return $user->can('appointments.view') && $this->sameBranch($user, $appointment);
    }

    public function create(User $user): bool
    {
        return $user->can('appointments.add') && $this->hasBranchAccess($user);
    }

    public function update(User $user, Appointment $appointment): bool
    {
        return $user->can('appointments.edit') && $this->sameBranch($user, $appointment);
    }

    private function hasBranchAccess(User $user): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        return $this->branchContext->hasContext();
    }

    private function sameBranch(User $user, Appointment $appointment): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        $branchId = $this->branchContext->id();
        if (! $branchId) {
            return false;
        }

        return (int) $appointment->branch_id === (int) $branchId;
    }
}

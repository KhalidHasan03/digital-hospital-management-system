<?php

namespace App\Policies;

use App\Models\DoctorSchedule;
use App\Models\User;
use App\Support\BranchContext;

class DoctorSchedulePolicy
{
    public function __construct(private BranchContext $branchContext) {}

    public function viewAny(User $user): bool
    {
        return $user->can('settings.view') && $this->hasBranchAccess($user);
    }

    public function create(User $user): bool
    {
        return $user->can('settings.edit') && $this->hasBranchAccess($user);
    }

    public function delete(User $user, DoctorSchedule $schedule): bool
    {
        return $user->can('settings.edit') && $this->sameBranch($schedule);
    }

    private function hasBranchAccess(User $user): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        return $this->branchContext->hasContext();
    }

    private function sameBranch(DoctorSchedule $schedule): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        $branchId = $this->branchContext->id();
        if (! $branchId) {
            return false;
        }

        return (int) $schedule->branch_id === (int) $branchId;
    }
}

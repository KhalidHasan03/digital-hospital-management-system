<?php

namespace App\Policies;

use App\Models\BloodIssue;
use App\Models\User;
use App\Support\BranchContext;

class BloodIssuePolicy
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function viewAny(User $user): bool
    {
        return $user->can('blood-bank.view') && $this->hasBranchAccess();
    }

    public function view(User $user, BloodIssue $issue): bool
    {
        return $user->can('blood-bank.view') && $this->sameBranch($issue);
    }

    public function create(User $user): bool
    {
        return $user->can('blood-bank.add') && $this->hasBranchAccess();
    }

    public function update(User $user, BloodIssue $issue): bool
    {
        return $user->can('blood-bank.edit') && $this->sameBranch($issue);
    }

    private function hasBranchAccess(): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        return $this->branchContext->hasContext();
    }

    private function sameBranch(BloodIssue $issue): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        $branchId = $this->branchContext->id();
        if (! $branchId) {
            return false;
        }

        return $issue->branch_id !== null && (int) $issue->branch_id === (int) $branchId;
    }
}

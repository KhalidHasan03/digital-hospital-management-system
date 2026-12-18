<?php

namespace App\Policies;

use App\Models\LabBill;
use App\Models\User;
use App\Support\BranchContext;

class LabBillPolicy
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function viewAny(User $user): bool
    {
        return ($user->can('pathology.view') || $user->can('radiology.view')) && $this->hasBranchAccess();
    }

    public function view(User $user, LabBill $labBill): bool
    {
        $perm = $labBill->lab_type === 'radiology' ? 'radiology.view' : 'pathology.view';

        return $user->can($perm) && $this->sameBranch($labBill);
    }

    public function create(User $user, string $labType = 'pathology'): bool
    {
        $perm = $labType === 'radiology' ? 'radiology.add' : 'pathology.add';

        return $user->can($perm) && $this->hasBranchAccess();
    }

    public function update(User $user, LabBill $labBill): bool
    {
        $perm = $labBill->lab_type === 'radiology' ? 'radiology.edit' : 'pathology.edit';

        return $user->can($perm) && $this->sameBranch($labBill);
    }

    public function delete(User $user, LabBill $labBill): bool
    {
        $perm = $labBill->lab_type === 'radiology' ? 'radiology.delete' : 'pathology.delete';

        return $user->can($perm) && $this->sameBranch($labBill);
    }

    private function hasBranchAccess(): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        return $this->branchContext->hasContext();
    }

    private function sameBranch(LabBill $labBill): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        $branchId = $this->branchContext->id();
        if (! $branchId) {
            return false;
        }

        return $labBill->branch_id !== null && (int) $labBill->branch_id === (int) $branchId;
    }
}

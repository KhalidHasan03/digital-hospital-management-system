<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;
use App\Support\BranchContext;

class PaymentPolicy
{
    public function __construct(private readonly BranchContext $branchContext) {}

    public function viewAny(User $user): bool
    {
        return $user->can('billing.view') && $this->hasBranchAccess();
    }

    public function view(User $user, Payment $payment): bool
    {
        return $user->can('billing.view') && $this->sameBranch($payment);
    }

    public function create(User $user): bool
    {
        return $user->can('billing.add') && $this->hasBranchAccess();
    }

    public function update(User $user, Payment $payment): bool
    {
        return $user->can('billing.add') && $this->sameBranch($payment);
    }

    private function hasBranchAccess(): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        return $this->branchContext->hasContext();
    }

    private function sameBranch(Payment $payment): bool
    {
        if (! $this->branchContext->hasAnyActiveBranches()) {
            return true;
        }

        $branchId = $this->branchContext->id();
        if (! $branchId) {
            return false;
        }

        return (int) $payment->branch_id === (int) $branchId;
    }
}

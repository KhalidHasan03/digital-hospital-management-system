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
        return $user->can('billing.view');
    }

    public function view(User $user, Payment $payment): bool
    {
        return $user->can('billing.view') && $this->inBranch($payment);
    }

    public function create(User $user): bool
    {
        return $user->can('billing.add');
    }

    public function update(User $user, Payment $payment): bool
    {
        return $user->can('billing.add') && $this->inBranch($payment);
    }

    private function inBranch(Payment $payment): bool
    {
        $branchId = $this->branchContext->id();

        return ! $branchId || ! $payment->branch_id || (int) $payment->branch_id === (int) $branchId;
    }
}

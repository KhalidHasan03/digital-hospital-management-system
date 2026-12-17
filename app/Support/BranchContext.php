<?php

namespace App\Support;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Support\Collection;

class BranchContext
{
    public const SESSION_KEY = 'active_branch_id';

    private ?int $activeBranchId = null;

    private ?Branch $activeBranch = null;

    private bool $resolved = false;

    private ?int $resolvedForUserId = null;

    public function resolveForUser(?User $user): void
    {
        $this->resolved = true;
        $this->resolvedForUserId = $user?->id;
        $this->activeBranch = null;
        $this->activeBranchId = null;

        if (! $user) {
            return;
        }

        $sessionId = session()->get(self::SESSION_KEY);
        if ($sessionId && $this->canAccess($user, (int) $sessionId)) {
            $this->setActiveBranchId((int) $sessionId);

            return;
        }

        session()->forget(self::SESSION_KEY);

        $default = $this->defaultBranchFor($user);
        if ($default) {
            $this->setActiveBranch($default);
            session()->put(self::SESSION_KEY, $default->id);
        }
    }

    public function setActiveBranchId(?int $branchId): void
    {
        $this->activeBranchId = $branchId;
        $this->activeBranch = null;
    }

    public function setActiveBranch(?Branch $branch): void
    {
        $this->activeBranch = $branch;
        $this->activeBranchId = $branch?->id;
    }

    public function clear(): void
    {
        $this->activeBranchId = null;
        $this->activeBranch = null;
        $this->resolved = false;
        $this->resolvedForUserId = null;
        session()->forget(self::SESSION_KEY);
    }

    public function id(): ?int
    {
        $this->ensureResolved();

        return $this->activeBranchId;
    }

    public function current(): ?Branch
    {
        $this->ensureResolved();

        if (! $this->activeBranchId) {
            return null;
        }

        if ($this->activeBranch && $this->activeBranch->id === $this->activeBranchId) {
            return $this->activeBranch;
        }

        $this->activeBranch = Branch::query()->whereKey($this->activeBranchId)->first();

        return $this->activeBranch;
    }

    public function isResolved(): bool
    {
        return $this->resolved;
    }

    public function hasContext(): bool
    {
        $this->ensureResolved();

        return $this->activeBranchId !== null && $this->current() !== null;
    }

    public function isSuperAdmin(?User $user): bool
    {
        return (bool) $user?->hasRole('Super Admin');
    }

    public function canAccess(?User $user, int $branchId): bool
    {
        if (! $user) {
            return false;
        }

        $branch = Branch::query()->whereKey($branchId)->where('is_active', true)->first();
        if (! $branch) {
            return false;
        }

        if ($this->isSuperAdmin($user)) {
            return true;
        }

        return $user->activeBranchMemberships()
            ->where('branches.id', $branchId)
            ->exists();
    }

    public function allowedBranches(?User $user): Collection
    {
        if (! $user) {
            return collect();
        }

        if ($this->isSuperAdmin($user)) {
            return Branch::query()->where('is_active', true)->orderBy('name')->get();
        }

        return $user->activeBranchMemberships()->orderBy('name')->get();
    }

    public function defaultBranchFor(?User $user): ?Branch
    {
        if (! $user || $this->isSuperAdmin($user)) {
            return null;
        }

        $memberships = $user->activeBranchMemberships()
            ->orderByDesc('branch_user.is_default')
            ->orderBy('branches.name')
            ->get();

        if ($memberships->isEmpty()) {
            return null;
        }

        $explicitDefault = $memberships->first(fn ($branch) => (bool) $branch->pivot?->is_default);
        if ($explicitDefault) {
            return $explicitDefault;
        }

        return $memberships->count() === 1 ? $memberships->first() : null;
    }

    public function requiresSelection(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        if ($this->hasContext()) {
            return false;
        }

        if (! $this->hasAnyActiveBranches()) {
            return false;
        }

        if ($this->isSuperAdmin($user)) {
            return true;
        }

        return $this->allowedBranches($user)->isNotEmpty();
    }

    public function hasAnyActiveBranches(): bool
    {
        return Branch::query()->where('is_active', true)->exists();
    }

    private function ensureResolved(): void
    {
        $user = auth('staff')->user();
        $userId = $user?->id;

        if ($this->resolved && $this->resolvedForUserId === $userId) {
            return;
        }

        if ($user instanceof User) {
            $this->resolveForUser($user);

            return;
        }

        $this->clear();
    }
}

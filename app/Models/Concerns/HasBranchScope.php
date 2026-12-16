<?php

namespace App\Models\Concerns;

use App\Scopes\BranchScope;
use Illuminate\Database\Eloquent\Builder;

trait HasBranchScope
{
    public static function bootHasBranchScope(): void
    {
        static::addGlobalScope(new BranchScope);
    }

    public function getBranchColumn(): string
    {
        return defined(static::class.'::BRANCH_COLUMN') ? constant(static::class.'::BRANCH_COLUMN') : 'branch_id';
    }

    public function scopeForBranch(Builder $query, ?int $branchId): Builder
    {
        return $query->withoutGlobalScope(BranchScope::class)
            ->when($branchId !== null, fn (Builder $q) => $q->where($this->qualifyColumn($this->getBranchColumn()), $branchId));
    }

    public function scopeWithoutBranchScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope(BranchScope::class);
    }
}

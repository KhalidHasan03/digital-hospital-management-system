<?php

namespace App\Scopes;

use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class BranchScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $context = app(BranchContext::class);
        $branchId = $context->id();

        if (! $branchId) {
            return;
        }

        if (! $context->hasAnyActiveBranches()) {
            return;
        }

        $builder->where($model->qualifyColumn($model->getBranchColumn()), $branchId);
    }
}

<?php

namespace App\Support\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class BranchScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $branchId = app()->bound('current_branch_id') ? app('current_branch_id') : null;

        if ($branchId) {
            $builder->where($model->getTable().'.branch_id', $branchId);
        }
    }
}

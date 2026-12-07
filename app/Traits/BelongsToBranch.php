<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

trait BelongsToBranch
{
    protected static function bootBelongsToBranch(): void
    {
        static::addGlobalScope('branch', function (Builder $builder) {
            if (!Auth::check()) {
                return;
            }

            $user = Auth::user();
            $table = $builder->getModel()->getTable();

            if ($user->hasRole('superadmin')) {
                $activeBranchId = session('active_branch_id');
                if ($activeBranchId) {
                    $builder->where("{$table}.branch_id", $activeBranchId);
                }
                return;
            }

            // Kepala Cabang & Akuntan terkunci pada cabang masing-masing
            if ($user->branch_id) {
                $builder->where("{$table}.branch_id", $user->branch_id);
            }
        });

        static::creating(function ($model) {
            if (Auth::check() && empty($model->branch_id)) {
                $user = Auth::user();
                $model->branch_id = $user->hasRole('superadmin')
                    ? (session('active_branch_id') ?? $user->branch_id)
                    : $user->branch_id;
            }
        });
    }
}

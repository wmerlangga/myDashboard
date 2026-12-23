<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

trait BelongsToSupplier
{
    protected static function bootBelongsToSupplier()
    {
        // Supplier accounts only see their own rows, even when a query forgets to filter.
        static::addGlobalScope('supplier', function (Builder $builder) {
            $user = auth()->user();

            if ($user && $user->isSupplier()) {
                $builder->where($builder->getModel()->getTable().'.supplier_id', $user->supplier_id);
            }
        });

        // ...and rows they create always belong to their own supplier.
        static::creating(function ($model) {
            $user = auth()->user();

            if ($user && $user->isSupplier()) {
                $model->supplier_id = $user->supplier_id;
            }
        });
    }
}
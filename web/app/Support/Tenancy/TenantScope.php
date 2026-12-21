<?php

namespace App\Support\Tenancy;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Global scope applied by BelongsToTenant. Noop when the context has
 * no tenant (platform admin queries, seeders before a tenant is set,
 * background jobs that explicitly declare their scope).
 */
final class TenantScope implements Scope
{
    /**
     * @param  Builder<covariant Model>  $builder
     */
    public function apply(Builder $builder, Model $model): void
    {
        $ctx = app(TenantContext::class);
        $id = $ctx->id();

        if ($id === null) {
            return;
        }

        $builder->where($model->getTable().'.tenant_id', $id);
    }
}

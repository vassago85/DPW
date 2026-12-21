<?php

namespace App\Support\Tenancy;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Add to every model that has a tenant_id column.
 *
 * On create: fills tenant_id from TenantContext if the caller did not
 * set it. On query: applies a global scope that filters to the current
 * tenant, unless the context has none (platform admin or system job).
 *
 * The scope can be stripped on a single query with
 * `->withoutGlobalScope(App\Support\Tenancy\TenantScope::class)`
 * for cross-tenant admin lists (W10).
 */
trait BelongsToTenant
{
    public static function bootBelongsToTenant(): void
    {
        static::addGlobalScope(new TenantScope);

        static::creating(function (Model $model) {
            if ($model->getAttribute('tenant_id') !== null) {
                return;
            }

            $ctx = app(TenantContext::class);
            $id = $ctx->id();

            if ($id !== null) {
                $model->setAttribute('tenant_id', $id);
            }
        });
    }

    public function tenant(): BelongsTo
    {
        /** @var class-string<Model> $tenantClass */
        $tenantClass = Tenant::class;

        return $this->belongsTo($tenantClass);
    }

    /**
     * Narrow a query to one tenant, bypassing whatever the global
     * scope would do. Used by the sync API when the device identifies
     * its own tenant and by the DemoSeeder.
     *
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopeForTenant(Builder $query, string $tenantId): Builder
    {
        return $query->withoutGlobalScope(TenantScope::class)
            ->where($this->getTable().'.tenant_id', $tenantId);
    }
}

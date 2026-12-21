<?php

namespace App\Support\Tenancy;

use App\Models\Tenant;

/**
 * Who is this request for?
 *
 * Bound as a singleton in AppServiceProvider. The web stack resolves
 * the current tenant from the authenticated staff user (W3). The sync
 * API resolves it from the device → user chain (W6). Platform admins
 * (users where tenant_id is null and is_platform_admin is true) see
 * every tenant and run with no scope.
 *
 * A seeder may call set() directly; tests may wrap work in
 * TenantContext::runAs($tenant, fn () => ...).
 */
final class TenantContext
{
    private ?Tenant $tenant = null;

    public function set(?Tenant $tenant): void
    {
        $this->tenant = $tenant;
    }

    public function current(): ?Tenant
    {
        return $this->tenant;
    }

    public function id(): ?string
    {
        return $this->tenant?->getKey();
    }

    public function requireId(): string
    {
        $id = $this->id();
        if ($id === null) {
            throw new \RuntimeException('TenantContext has no current tenant set; code reached a tenant-scoped model outside a tenant request.');
        }

        return $id;
    }

    /**
     * Run a callback with a temporary tenant, restoring the previous
     * one when the callback finishes (even on exception). Useful for
     * seeders, Horizon jobs and tests.
     *
     * @template T
     *
     * @param  \Closure(): T  $callback
     * @return T
     */
    public function runAs(?Tenant $tenant, \Closure $callback): mixed
    {
        $previous = $this->tenant;
        $this->tenant = $tenant;

        try {
            return $callback();
        } finally {
            $this->tenant = $previous;
        }
    }
}

<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\Tenancy\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Bind the request's tenant from the authenticated staff user so every
 * tenant-scoped query inside the panel is automatically filtered.
 *
 * Platform admins run with no tenant set — they see every tenant. Any
 * user whose `canAccessPanel()` already returned true but has a
 * tenant_id is scoped to that one tenant.
 *
 * The sync API has its own middleware that sets the context from the
 * device → user chain (W6); this one only runs on the staff panel.
 */
final class SetTenantContextFromUser
{
    public function __construct(private TenantContext $context) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        // Platform admins see the whole platform; leave the scope wide open.
        if ($user->is_platform_admin && $user->tenant_id === null) {
            $this->context->set(null);

            return $next($request);
        }

        if ($user->tenant_id !== null) {
            /** @var Tenant|null $tenant */
            $tenant = Tenant::query()->find($user->tenant_id);
            $this->context->set($tenant);
        }

        return $next($request);
    }
}

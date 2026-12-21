<?php

namespace App\Policies;

use App\Enums\Audit\AuditMemberRole;
use App\Models\Audit;
use App\Models\User;

/**
 * Who can touch an audit.
 *
 * - Platform admins: everything.
 * - Tenant admins: everything inside their own tenant.
 * - Lead auditors: create and update their own audits (but not delete).
 * - Other staff: view only if they're on the audit_members list.
 *
 * Deletion is deliberately restricted. Published report versions never
 * change (DOMAIN section 3.5). Deleting the parent audit would orphan
 * them, so only tenant admins can delete an audit that has not been
 * published yet.
 */
class AuditPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Audit $audit): bool
    {
        if ($user->is_platform_admin) {
            return true;
        }

        if ($user->tenant_id !== $audit->tenant_id) {
            return false;
        }

        if ($user->isTenantAdmin()) {
            return true;
        }

        return $audit->members()
            ->where('user_id', $user->id)
            ->exists();
    }

    public function create(User $user): bool
    {
        return $user->is_platform_admin || $user->isTenantAdmin();
    }

    public function update(User $user, Audit $audit): bool
    {
        if ($user->is_platform_admin) {
            return true;
        }

        if ($user->tenant_id !== $audit->tenant_id) {
            return false;
        }

        if ($user->isTenantAdmin()) {
            return true;
        }

        return $audit->members()
            ->where('user_id', $user->id)
            ->where('role', AuditMemberRole::LeadAuditor->value)
            ->exists();
    }

    public function delete(User $user, Audit $audit): bool
    {
        if ($user->is_platform_admin) {
            return true;
        }

        return $user->tenant_id === $audit->tenant_id
            && $user->isTenantAdmin()
            && $audit->billing_first_published_at === null;
    }
}

<?php

namespace App\Enums\People;

/**
 * Global tenant-level role on the users table (DOMAIN 3.4 and 4).
 * Combines with is_platform_admin flag; per-audit role lives on
 * audit_members and is handled by AuditMemberRole.
 */
enum TenantRole: string
{
    case TenantAdmin = 'tenant_admin';
    case Staff = 'staff';
}

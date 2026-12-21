<?php

namespace App\Enums\Audit;

/**
 * Per-audit role on an audit_members row (DOMAIN 3.2 and 4).
 *
 * Note: 'inspector' is per-audit for close-out (DOMAIN 3.6) and is
 * stored on this same table; tenant_admin and platform_admin are global
 * flags on the user, not rows here. 'viewer' is a separate guard.
 */
enum AuditMemberRole: string
{
    case LeadAuditor = 'lead_auditor';
    case Auditor = 'auditor';
    case Reviewer = 'reviewer';
    case Approver = 'approver';
    case Inspector = 'inspector';
}

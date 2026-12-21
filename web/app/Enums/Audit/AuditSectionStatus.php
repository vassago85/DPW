<?php

namespace App\Enums\Audit;

/**
 * Audit-section status (DOMAIN 3.2). Published means a report version exists
 * and is the current one (revisions supersede, see ReportVersionStatus).
 */
enum AuditSectionStatus: string
{
    case Draft = 'draft';
    case InReview = 'in_review';
    case Approved = 'approved';
    case Published = 'published';
}

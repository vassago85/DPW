<?php

namespace App\Enums\Audit;

/**
 * Audit lifecycle status (DOMAIN 3.2).
 */
enum AuditStatus: string
{
    case Planning = 'planning';
    case OnSite = 'on_site';
    case InReview = 'in_review';
    case Published = 'published';
    case Closed = 'closed';
}

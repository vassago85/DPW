<?php

namespace App\Enums\Access;

/**
 * Scope of a viewer_grant row (DOMAIN 3.4).
 *
 * section: grant is pinned to one audit_section (audit_section_id set).
 * published_only: grant covers every published section of a site_id, no
 *   drafts, no history, no comments (DOMAIN section 4 viewer rules).
 */
enum ViewerGrantScope: string
{
    case Section = 'section';
    case PublishedOnly = 'published_only';
}

<?php

namespace App\Enums\Usage;

/**
 * Billable or near-billable events (DOMAIN 3.7). Prices never live in
 * DPW; these events feed the usage view and any billing system outside.
 *
 * audit_section_published is the trigger for "this audit is billable",
 * per the default in README; change by editing the open decisions.
 */
enum UsageEventKind: string
{
    case AuditCreated = 'audit_created';
    case AuditSectionPublished = 'audit_section_published';
    case AuditClosed = 'audit_closed';
    case RevisionPublished = 'revision_published';
}

<?php

namespace App\Enums\Publishing;

/**
 * State of a report_versions row (DOMAIN 3.5). Once published, the
 * bytes never change; a correction opens a new revision and the old
 * row flips to 'superseded'.
 */
enum ReportVersionStatus: string
{
    case DraftBuild = 'draft_build';
    case Published = 'published';
    case Superseded = 'superseded';
}

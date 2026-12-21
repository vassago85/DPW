<?php

namespace App\Enums\Publishing;

/**
 * Horizon-tracked lifecycle for a report build (DOMAIN 3.5).
 */
enum ReportBuildStatus: string
{
    case Queued = 'queued';
    case Running = 'running';
    case Done = 'done';
    case Failed = 'failed';
}

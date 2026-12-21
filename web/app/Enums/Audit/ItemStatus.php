<?php

namespace App\Enums\Audit;

/**
 * Per-item review status inside a draft audit section (DOMAIN 3.2).
 */
enum ItemStatus: string
{
    case Draft = 'draft';
    case ReadyForReview = 'ready_for_review';
    case Reviewed = 'reviewed';
    case ChangesRequested = 'changes_requested';
}

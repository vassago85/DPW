<?php

namespace App\Enums\Audit;

/**
 * Where a photo sits in its lifecycle. unassigned = quick-capture
 * photo not yet linked to an item or area. assigned = linked (exactly
 * one of item_id or area_id is filled, enforced by
 * photos_exactly_one_owner_ck). discarded = the review-reject state
 * (X3): the row stays with its original owner so the audit trail
 * and provenance survive, but the image is hidden from report output.
 */
enum PhotoAssignment: string
{
    case Unassigned = 'unassigned';
    case Assigned = 'assigned';
    case Discarded = 'discarded';
}

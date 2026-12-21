<?php

namespace App\Enums\Audit;

/**
 * How an item relates to last year's audit (DOMAIN 3.2).
 *
 * carried_unchecked: pulled from last year, nobody has looked at it yet.
 * closed_fixed: the previous finding was signed off during close-out.
 */
enum ItemCarryStatus: string
{
    case New = 'new';
    case CarriedUnchecked = 'carried_unchecked';
    case Kept = 'kept';
    case Updated = 'updated';
    case ClosedFixed = 'closed_fixed';
}

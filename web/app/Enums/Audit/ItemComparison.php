<?php

namespace App\Enums\Audit;

/**
 * Year-on-year comparison, computed on read from the rating severity of
 * this item vs its source_item_id (DOMAIN 3.3). Not stored as a column.
 */
enum ItemComparison: string
{
    case Unchanged = 'unchanged';
    case Worse = 'worse';
    case Improved = 'improved';
    case Resolved = 'resolved';
    case New = 'new';
}

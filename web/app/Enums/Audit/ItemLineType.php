<?php

namespace App\Enums\Audit;

/**
 * Type of one line on an item (DOMAIN 3.2). Reference is "Refer to photo n"
 * cross-references in the printed report.
 */
enum ItemLineType: string
{
    case Defect = 'defect';
    case Risk = 'risk';
    case Action = 'action';
    case Recommendation = 'recommendation';
    case Reference = 'reference';
}

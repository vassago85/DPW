<?php

namespace App\Enums\Library;

/**
 * Phrase library category (DOMAIN 3.3). Shown as filter chips on the
 * phone and web picker.
 */
enum PhraseCategory: string
{
    case Defect = 'defect';
    case Action = 'action';
    case Recommendation = 'recommendation';
    case Standard = 'standard';
    case Risk = 'risk';
}

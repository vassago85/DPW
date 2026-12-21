<?php

namespace App\Enums\Audit;

/**
 * Reviewer suggestion on a draft item (DOMAIN 3.2).
 */
enum SuggestionStatus: string
{
    case Open = 'open';
    case Used = 'used';
    case Ignored = 'ignored';
}

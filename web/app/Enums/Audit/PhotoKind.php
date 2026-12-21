<?php

namespace App\Enums\Audit;

/**
 * A photo is either attached to one item (a finding photo) or to an area
 * as a GA shot (DOMAIN 3.2 and 6).
 */
enum PhotoKind: string
{
    case Finding = 'finding';
    case GeneralArrangement = 'general_arrangement';
}

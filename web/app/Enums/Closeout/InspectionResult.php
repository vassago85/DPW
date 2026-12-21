<?php

namespace App\Enums\Closeout;

/**
 * Outcome of one inspection round (DOMAIN 3.6).
 */
enum InspectionResult: string
{
    case Accepted = 'accepted';
    case NotAccepted = 'not_accepted';
}

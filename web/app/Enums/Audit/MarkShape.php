<?php

namespace App\Enums\Audit;

/**
 * Photo markup shape (DOMAIN 3.2 and 5.5).
 */
enum MarkShape: string
{
    case Arrow = 'arrow';
    case Pin = 'pin';
    case Point = 'point';
    case Line = 'line';
    case Circle = 'circle';
}

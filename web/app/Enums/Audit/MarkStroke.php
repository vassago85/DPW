<?php

namespace App\Enums\Audit;

/**
 * Mark stroke width (DOMAIN 3.2).
 */
enum MarkStroke: string
{
    case Thin = 'thin';
    case Normal = 'normal';
    case Thick = 'thick';
}

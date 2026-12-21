<?php

namespace App\Enums\Closeout;

/**
 * Type of rectification work for a published finding (DOMAIN 3.6).
 * Monitor = "no physical fix, keep an eye on it".
 */
enum RemediationFixType: string
{
    case Repair = 'repair';
    case Replace = 'replace';
    case Paint = 'paint';
    case Monitor = 'monitor';
    case Other = 'other';
}

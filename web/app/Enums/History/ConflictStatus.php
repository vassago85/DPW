<?php

namespace App\Enums\History;

/**
 * State of a merge conflict (DOMAIN 3.5).
 */
enum ConflictStatus: string
{
    case Open = 'open';
    case Resolved = 'resolved';
}

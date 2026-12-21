<?php

namespace App\Enums\Audit;

/**
 * Secondary outline for a mark (DOMAIN 3.2). A yellow arrow on a bright
 * photo gets a 'black' outline so it stays visible.
 */
enum MarkOutline: string
{
    case White = 'white';
    case Black = 'black';
    case None = 'none';
}

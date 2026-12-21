<?php

namespace App\Enums\Audit;

/**
 * Where an area record came from (DOMAIN 3.2).
 */
enum AreaOrigin: string
{
    case Carried = 'carried';
    case AddedWeb = 'added_web';
    case AddedSite = 'added_site';
}

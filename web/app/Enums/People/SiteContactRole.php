<?php

namespace App\Enums\People;

/**
 * Contact role per site (DOMAIN 3.6). Site engineers get close-out
 * notifications; other contacts are informational unless notify is set.
 */
enum SiteContactRole: string
{
    case SiteEngineer = 'site_engineer';
    case Other = 'other';
}

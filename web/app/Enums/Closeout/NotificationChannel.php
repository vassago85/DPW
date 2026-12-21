<?php

namespace App\Enums\Closeout;

/**
 * Channel the close-out notification went over (DOMAIN 3.6). Only email
 * in the first release; SMS is deliberately out of scope until Blue
 * Consult asks for it (record a decision here before adding).
 */
enum NotificationChannel: string
{
    case Email = 'email';
}

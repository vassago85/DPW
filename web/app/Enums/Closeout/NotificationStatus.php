<?php

namespace App\Enums\Closeout;

/**
 * Lifecycle for one notification_logs row (DOMAIN 3.6). Mailgun
 * webhooks (W9) advance 'sent' to 'delivered', 'failed' or 'bounced'.
 */
enum NotificationStatus: string
{
    case Queued = 'queued';
    case Sent = 'sent';
    case Delivered = 'delivered';
    case Failed = 'failed';
    case Bounced = 'bounced';
}

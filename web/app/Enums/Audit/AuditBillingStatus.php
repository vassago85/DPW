<?php

namespace App\Enums\Audit;

/**
 * Per-audit billing flag (DOMAIN 3.7). Prices never live in DPW.
 */
enum AuditBillingStatus: string
{
    case NotBillable = 'not_billable';
    case Billable = 'billable';
}

<?php

namespace App\Enums\Closeout;

/**
 * Close-out cycle status (DOMAIN 3.6).
 *
 * open: finding has not been assigned yet.
 * assigned: subcontractor has been given the work.
 * work_done: subcontractor marked the job complete (opens inspection).
 * not_accepted: inspector sent it back; loops to assigned.
 * accepted: inspector is happy, ready for sign-off.
 * signed_off: closed; next audit will show this finding as resolved.
 * cancelled: finding was withdrawn (rare, logged in change_events).
 */
enum RemediationStatus: string
{
    case Open = 'open';
    case Assigned = 'assigned';
    case WorkDone = 'work_done';
    case NotAccepted = 'not_accepted';
    case Accepted = 'accepted';
    case SignedOff = 'signed_off';
    case Cancelled = 'cancelled';
}

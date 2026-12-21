<?php

namespace App\Listeners\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Login;

/**
 * Clear the lockout counter when a user signs in successfully.
 *
 * Pairs with HandleFailedLogin: five wrong passwords → 15-minute lock,
 * one right password → counters reset so the next genuine typo starts
 * fresh.
 */
final class HandleSuccessfulLogin
{
    public function handle(Login $event): void
    {
        $user = $event->user;

        if (! $user instanceof User) {
            return;
        }

        if ($user->failed_logins === 0 && $user->locked_until === null) {
            return;
        }

        $user->failed_logins = 0;
        $user->locked_until = null;
        $user->save();
    }
}

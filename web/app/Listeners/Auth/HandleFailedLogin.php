<?php

namespace App\Listeners\Auth;

use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Count failed sign-in attempts per user and lock the account after
 * {@see self::MAX_ATTEMPTS} consecutive failures for
 * {@see self::LOCKOUT_MINUTES} minutes.
 *
 * Counter and lock live on the users table (failed_logins, locked_until)
 * — see the create_tenants_and_users migration. The Filament login page
 * checks locked_until before password comparison and refuses the sign-in
 * attempt with a clear message; this listener only maintains the counters.
 *
 * Why listen rather than wrap the Filament page: the same user can be
 * attacked through the sync API or any future guard. Hanging the counter
 * off Laravel's auth event keeps the policy in one place.
 */
final class HandleFailedLogin
{
    public const MAX_ATTEMPTS = 5;

    public const LOCKOUT_MINUTES = 15;

    public function handle(Failed $event): void
    {
        $email = $event->credentials['email'] ?? null;

        if (! is_string($email) || $email === '') {
            return;
        }

        // Keep the update and the compare in one atomic statement so two
        // parallel failed attempts cannot both see failed_logins = 4 and
        // skip the lock.
        DB::transaction(function () use ($email): void {
            /** @var User|null $user */
            $user = User::query()->where('email', $email)->lockForUpdate()->first();

            if ($user === null) {
                return;
            }

            $user->failed_logins = ($user->failed_logins ?? 0) + 1;

            if ($user->failed_logins >= self::MAX_ATTEMPTS) {
                $user->locked_until = Carbon::now()->addMinutes(self::LOCKOUT_MINUTES);
                $user->failed_logins = 0;
            }

            $user->save();
        });
    }
}

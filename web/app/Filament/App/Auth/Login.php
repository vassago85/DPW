<?php

namespace App\Filament\App\Auth;

use App\Listeners\Auth\HandleFailedLogin;
use App\Models\User;
use Filament\Auth\Http\Responses\Contracts\LoginResponse;
use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * DPW staff login.
 *
 * Extends the stock Filament login page with a preflight check: if the
 * email belongs to a user whose `locked_until` is in the future, refuse
 * the attempt with a plain, timed message before the password is even
 * compared. That keeps the brute-force window closed even if the attacker
 * knows the right password — five wrong attempts cost a 15-minute wait.
 *
 * Counter upkeep (increment on Failed, reset on Login) is handled by the
 * App\Listeners\Auth\* listeners so the API guard and any future auth
 * surface share the same policy.
 */
final class Login extends BaseLogin
{
    public function authenticate(): ?LoginResponse
    {
        $email = $this->data['email'] ?? null;

        if (is_string($email) && $email !== '') {
            /** @var User|null $user */
            $user = User::query()->where('email', $email)->first();

            if ($user !== null && $user->locked_until !== null) {
                $until = Carbon::parse($user->locked_until);

                if ($until->isFuture()) {
                    $minutes = max(1, (int) ceil($until->diffInSeconds(Carbon::now(), true) / 60));

                    throw ValidationException::withMessages([
                        'data.email' => __(
                            'Account locked after too many sign-in attempts. Try again in :minutes minute(s).',
                            ['minutes' => $minutes],
                        ),
                    ]);
                }
            }
        }

        return parent::authenticate();
    }

    public static function getLockoutPolicy(): array
    {
        return [
            'max_attempts' => HandleFailedLogin::MAX_ATTEMPTS,
            'minutes' => HandleFailedLogin::LOCKOUT_MINUTES,
        ];
    }
}

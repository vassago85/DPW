<?php

use App\Listeners\Auth\HandleFailedLogin;
use App\Listeners\Auth\HandleSuccessfulLogin;
use App\Models\User;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Carbon;
use Tests\Concerns\RefreshDpwDatabase;

uses(RefreshDpwDatabase::class)->group('auth');

test('five wrong passwords lock the account for fifteen minutes', function () {
    $user = User::factory()->create([
        'email' => 'auditor@example.test',
    ]);

    $listener = new HandleFailedLogin;

    for ($i = 1; $i <= 4; $i++) {
        $listener->handle(new Failed('web', $user, ['email' => $user->email, 'password' => 'wrong']));
    }

    $user->refresh();
    expect($user->failed_logins)->toBe(4)
        ->and($user->locked_until)->toBeNull();

    // Fifth strike.
    $listener->handle(new Failed('web', $user, ['email' => $user->email, 'password' => 'wrong']));

    $user->refresh();
    expect($user->failed_logins)->toBe(0)
        ->and($user->locked_until)->not->toBeNull()
        ->and($user->locked_until->greaterThan(Carbon::now()->addMinutes(13)))->toBeTrue()
        ->and($user->locked_until->lessThanOrEqualTo(Carbon::now()->addMinutes(16)))->toBeTrue();
});

test('unknown emails do not create or touch any user row', function () {
    $before = User::query()->count();

    $listener = new HandleFailedLogin;
    $listener->handle(new Failed('web', null, ['email' => 'ghost@example.test', 'password' => 'wrong']));

    expect(User::query()->count())->toBe($before);
});

test('a successful login resets failed_logins and clears the lock', function () {
    $user = User::factory()->create([
        'failed_logins' => 3,
        'locked_until' => Carbon::now()->subMinute(), // expired lock
    ]);

    $listener = new HandleSuccessfulLogin;
    $listener->handle(new Login('web', $user, false));

    $user->refresh();
    expect($user->failed_logins)->toBe(0)
        ->and($user->locked_until)->toBeNull();
});

test('a locked user cannot sign in even with the right password', function () {
    $user = User::factory()->create([
        'email' => 'locked@example.test',
        'password' => bcrypt('correct-horse-battery-staple'),
        'locked_until' => Carbon::now()->addMinutes(10),
    ]);

    $response = $this->post('/app/login', [
        'email' => $user->email,
        'password' => 'correct-horse-battery-staple',
    ]);

    // Filament renders the page back with the validation error; what we
    // care about is that no session is established.
    expect(auth()->check())->toBeFalse();
});

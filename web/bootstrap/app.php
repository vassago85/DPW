<?php

use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetTenantContextFromUser;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Nginx Proxy Manager terminates TLS and forwards to the app
        // container as plain HTTP. Honour X-Forwarded-* so url() and
        // asset() emit https URLs, Livewire's /livewire-<hash>/update
        // endpoint matches the browser's scheme, and session cookies
        // are issued with the Secure flag.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_FOR |
            Request::HEADER_X_FORWARDED_HOST |
            Request::HEADER_X_FORWARDED_PORT |
            Request::HEADER_X_FORWARDED_PROTO |
            Request::HEADER_X_FORWARDED_AWS_ELB
        );

        // Defence-in-depth headers on every HTTP response. Nginx also
        // sets a subset at the container edge; keeping them here means
        // the browser gets them regardless of how the response is routed
        // (including through NPM, which can rewrite edge headers).
        $middleware->append(SecurityHeaders::class);

        // Livewire updates post to /livewire-<hash>/update, which is not a
        // Filament panel route. Bind the tenant from the signed-in user on
        // every web request so setup actions can write change events.
        $middleware->web(append: [
            SetTenantContextFromUser::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        // Re-hash every change_events chain each night at 02:15 SAST.
        // Failures are logged at CRITICAL by the command and sent to
        // Horizon's failure channel.
        $schedule->command('dpw:verify-chains')
            ->dailyAt('02:15')
            ->timezone('Africa/Johannesburg')
            ->withoutOverlapping(30)
            ->runInBackground();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

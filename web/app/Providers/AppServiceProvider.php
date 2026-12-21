<?php

namespace App\Providers;

use App\Listeners\Auth\HandleFailedLogin;
use App\Listeners\Auth\HandleSuccessfulLogin;
use App\Support\Tenancy\TenantContext;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Per-request tenant context, set by the auth middleware for the
        // staff panel (W3), by the sync API middleware (W6), and left
        // null for platform-admin pages and system jobs.
        $this->app->singleton(TenantContext::class, fn () => new TenantContext);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // W3a lockout: five wrong passwords lock the account for 15 min.
        // Listeners keep the policy in one place so the sync API guard
        // and any future auth surface inherit it for free.
        Event::listen(Failed::class, HandleFailedLogin::class);
        Event::listen(Login::class, HandleSuccessfulLogin::class);
    }
}

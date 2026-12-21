<?php

namespace App\Providers\Filament;

use App\Filament\App\Auth\Login;
use App\Filament\App\Avatar\InitialsAvatarProvider;
use App\Filament\App\Pages\Dashboard;
use App\Http\Middleware\SetTenantContextFromUser;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * The DPW staff panel at /app.
 *
 * Navigation and branding follow:
 *   docs/CURSOR_PROMPT_WEB.md B8 (staff web screens)
 *   README.md (brand: navy #0B2545, amber #F2A900)
 *   assets/brand/ (DPW_logo.svg, DPW_icon.svg; copied into public/img/brand/)
 *
 * Phase W1 wires only the shell: colours, logo, favicon and the eight
 * navigation groups as placeholders. Resources and pages are added in
 * later phases (W3 library, W4 audit setup, W5 reports, W7 review, ...).
 */
class AppPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('app')
            ->path('app')
            ->login(Login::class)
            ->profile(isSimple: false)
            ->passwordReset()
            ->defaultAvatarProvider(InitialsAvatarProvider::class)
            ->colors([
                // Navy #0B2545 — DPW primary. Filament expects an array of
                // shades (50–950); the colour builder in Filament 5 derives
                // them from a single hex via Color::hex().
                'primary' => Color::hex('#0B2545'),
                'accent' => Color::hex('#F2A900'),
            ])
            ->brandName('DPW')
            ->brandLogo(asset('img/brand/DPW_logo.svg'))
            ->brandLogoHeight('2rem')
            ->darkModeBrandLogo(asset('img/brand/DPW_logo_white.svg'))
            ->favicon(asset('img/brand/DPW_icon.svg'))
            // The eight top-level entries are, in order (sentence case, per
            // B8): Dashboard, Audit setup, Review queue, Publish, Report
            // preview, Close-out, Library, Users and devices. Platform
            // admins also see Tenants and Usage (added in phase W10).
            //
            // W1 ships these as top-level links to PlaceholderPage subclasses
            // in app/Filament/App/Pages/. Each phase replaces its placeholder
            // with real resources and pages.
            ->discoverResources(in: app_path('Filament/App/Resources'), for: 'App\\Filament\\App\\Resources')
            ->discoverPages(in: app_path('Filament/App/Pages'), for: 'App\\Filament\\App\\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigationGroups([
                // Filament forbids a group icon when its items already
                // carry icons; the per-resource icons are kept because
                // they help staff scan the list.
                NavigationGroup::make('Users and devices')->collapsible(),
                NavigationGroup::make('Library')->collapsible(),
            ])
            ->discoverWidgets(in: app_path('Filament/App/Widgets'), for: 'App\\Filament\\App\\Widgets')
            ->widgets([])
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
                SetTenantContextFromUser::class,
            ], isPersistent: true);
    }
}

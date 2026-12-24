<?php

namespace App\Providers\Filament;

use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\AppointmentStatusOverviewWidget;
use App\Filament\Widgets\ClinicStatsWidget;
use App\Filament\Widgets\PawCareWelcomeWidget;
use App\Filament\Widgets\UpcomingAppointmentsWidget;
use Filament\Auth\Pages\Login;
use Filament\FontProviders\LocalFontProvider;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->brandName('PawCare')
            ->brandLogo(fn () => view('filament.brand-logo'))
            ->brandLogoHeight('2.25rem')
            ->favicon(asset('images/pawcare/favicon.svg'))
            ->login()
            ->font(
                'Nunito',
                url: asset('fonts/pawcare/index.css'),
                provider: LocalFontProvider::class,
                preload: [
                    asset('fonts/pawcare/nunito-latin-wght-normal.woff2'),
                    asset('fonts/pawcare/quicksand-latin-wght-normal.woff2'),
                ],
            )
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->colors([
                'primary' => Color::hex('#53684B'),
                'gray' => Color::Stone,
                'success' => Color::hex('#5D7B57'),
                'warning' => Color::hex('#B88E49'),
                'danger' => Color::hex('#B86D61'),
                'info' => Color::hex('#5E7B8C'),
            ])
            ->navigationGroups([
                'Overview',
                'Clinic Management',
                'Administration',
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->widgets([
                PawCareWelcomeWidget::class,
                ClinicStatsWidget::class,
                UpcomingAppointmentsWidget::class,
                AppointmentStatusOverviewWidget::class,
            ])
            ->renderHook(
                PanelsRenderHook::AUTH_LOGIN_FORM_BEFORE,
                fn () => view('filament.login-banner'),
                scopes: Login::class,
            )
            ->renderHook(
                PanelsRenderHook::SIDEBAR_FOOTER,
                fn () => view('filament.sidebar-doodle'),
            )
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
            ], isPersistent: true);
    }
}

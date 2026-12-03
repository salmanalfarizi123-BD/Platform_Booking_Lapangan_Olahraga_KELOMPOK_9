<?php

namespace App\Providers\Filament;

use App\Filament\Admin\Widgets\PlatformOverview;
use App\Filament\Pages\Dashboard;
use App\Filament\Widgets\CourtRevenueChart;
use App\Filament\Widgets\ReportStats;
use App\Filament\Widgets\RevenueChart;
use App\Filament\Widgets\TransactionsTable;
use Filament\Actions\Action;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\AuthenticateSession;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Filament\Enums\ThemeMode;
use Filament\View\PanelsRenderHook;
use Illuminate\Support\Facades\Blade;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->login()
            ->brandName('PlayField Admin')
            ->favicon(asset('favicon.svg'))
            ->brandLogo(fn () => view('components.brand-logo'))
            ->brandLogoHeight('1.75rem')
            ->colors(['primary' => Color::Emerald])
            ->defaultThemeMode(ThemeMode::Dark)
            ->maxContentWidth('full')
            ->renderHook(
                PanelsRenderHook::USER_MENU_BEFORE,
                fn () => Blade::render('<x-filament-panels::theme-switcher />')
            )
            ->userMenuItems([
                Action::make('site')->label('Situs PlayField')->icon('heroicon-o-home')->url('/'),
            ])
            ->discoverResources(in: app_path('Filament/Admin/Resources'), for: 'App\\Filament\\Admin\\Resources')
            ->pages([Dashboard::class])
            ->widgets([
                PlatformOverview::class,
                ReportStats::class,
                RevenueChart::class,
                CourtRevenueChart::class,
                TransactionsTable::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([Authenticate::class]);
    }
}

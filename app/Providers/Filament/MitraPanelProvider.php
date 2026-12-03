<?php

namespace App\Providers\Filament;

use App\Filament\Mitra\Pages\CheckIn;
use App\Filament\Mitra\Widgets\OwnerOverview;
use App\Filament\Mitra\Widgets\UpcomingBookings;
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

class MitraPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('mitra')
            ->path('mitra')
            ->login()
            ->brandName('PlayField Mitra')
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
            ->discoverResources(in: app_path('Filament/Mitra/Resources'), for: 'App\\Filament\\Mitra\\Resources')
            ->pages([Dashboard::class, CheckIn::class])
            ->widgets([
                OwnerOverview::class,
                ReportStats::class,
                RevenueChart::class,
                CourtRevenueChart::class,
                UpcomingBookings::class,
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

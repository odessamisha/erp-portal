<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use BezhanSalleh\FilamentShield\FilamentShieldPlugin;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Widgets\AccountWidget;
use Filament\Widgets\FilamentInfoWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;
use Filament\Navigation\NavigationGroup;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Filament\Navigation\NavigationItem;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login()
            //->registration()
            ->globalSearch(false) // <--- Полностью убирает строку глобального поиска
            ->profile()
            ->sidebarCollapsibleOnDesktop()
            ->colors([
                'primary' => Color::Emerald,
            ])
            ->brandName('Учетная система')
            ->brandLogo(asset('img/logo_bg.png'))
            ->brandLogoHeight('50px')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
                FilamentInfoWidget::class,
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
            ->plugins([
                FilamentShieldPlugin::make()
                    ->navigationGroup('Settings')
                    ->navigationSort(1),
            ])
            ->authMiddleware([
                Authenticate::class,
            ])

            ->navigationGroups([
            'Основные Операции',
            'Directory' => NavigationGroup::make('Справочники')
                ->collapsible(false),
            'Settings' => NavigationGroup::make('Настройки'),
            ])

            ->databaseNotifications() 
            ->databaseNotificationsPollingInterval('30s')
            
            ->navigationItems([
                NavigationItem::make('Начисления')
                ->url('/admin/operations?tab=payroll', shouldOpenInNewTab: false)
                ->icon('heroicon-m-circle-stack')
                ->group('Основные Операции')
                ->sort(1),

                NavigationItem::make('Поступления')
                ->url('/admin/operations?tab=incoming_bank', shouldOpenInNewTab: false)
                ->icon('heroicon-m-banknotes')
                ->group('Основные Операции')
                ->sort(2),
            ])
            ;
    }
}

<?php

namespace App\Providers\Filament;

use App\Filament\Tienda\Pages\ManageShopSession;
use App\Filament\Tienda\Pages\SelectActiveShop;
use App\Http\Middleware\EnsureShopSessionOpen;
use App\Http\Middleware\EnsureTiendaActiveShop;
use App\Http\Middleware\SetFilamentLocale;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Pages;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Filament\Widgets;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class TiendaPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('tienda')
            ->path('tienda')
            ->login()
            ->brandName('Reparto Amarillo - Tienda')
            ->favicon(asset('favicon.svg'))
            ->colors([
                'primary' => Color::Yellow,
            ])
            ->discoverResources(in: app_path('Filament/Tienda/Resources'), for: 'App\\Filament\\Tienda\\Resources')
            ->pages([
                Pages\Dashboard::class,
                SelectActiveShop::class,
                ManageShopSession::class,
            ])
            ->widgets([
                Widgets\AccountWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                SetFilamentLocale::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                VerifyCsrfToken::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                EnsureTiendaActiveShop::class,
                EnsureShopSessionOpen::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->bootUsing(function (): void {
                FilamentView::registerRenderHook(
                    PanelsRenderHook::GLOBAL_SEARCH_AFTER,
                    fn (): \Illuminate\Contracts\View\View => view('filament.tienda.hooks.topbar-after-search'),
                );

                FilamentView::registerRenderHook(
                    PanelsRenderHook::SIDEBAR_FOOTER,
                    fn (): \Illuminate\Contracts\View\View => view('filament.tienda.hooks.sidebar-shop-session'),
                );
            });
    }
}

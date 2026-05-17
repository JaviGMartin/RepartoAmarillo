<?php

namespace App\Providers\Filament;

use App\Filament\Repartidor\Pages\Dashboard;
use App\Filament\Repartidor\Pages\ManageDriverSession;
use App\Filament\Repartidor\Resources\OrderResource;
use App\Http\Middleware\EnsureDriverSessionOpen;
use App\Http\Middleware\SetFilamentLocale;
use App\Models\DriverSession;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\Support\Enums\MaxWidth;
use Filament\Support\Facades\FilamentView;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class RepartidorPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('repartidor')
            ->path('repartidor')
            ->login()
            ->databaseNotifications(condition: true, isLazy: true)
            ->databaseNotificationsPolling('90s')
            ->brandName('Reparto Amarillo - Repartidor')
            ->favicon(asset('favicon.svg'))
            ->colors([
                'primary' => Color::Green,
            ])
            ->topNavigation()
            ->maxContentWidth(MaxWidth::Full)
            ->homeUrl(function (): string {
                if (auth()->check()
                    && DriverSession::activeForUserId((int) auth()->id()) !== null) {
                    return OrderResource::getUrl(panel: 'repartidor');
                }

                return ManageDriverSession::getUrl(panel: 'repartidor');
            })
            ->discoverResources(in: app_path('Filament/Repartidor/Resources'), for: 'App\\Filament\\Repartidor\\Resources')
            ->pages([
                ManageDriverSession::class,
                Dashboard::class,
            ])
            ->widgets([])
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
                EnsureDriverSessionOpen::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->bootUsing(function (): void {
                FilamentView::registerRenderHook(
                    PanelsRenderHook::TOPBAR_END,
                    fn (): \Illuminate\Contracts\View\View => view('filament.repartidor.hooks.topbar-toolbar'),
                );
            });
    }
}

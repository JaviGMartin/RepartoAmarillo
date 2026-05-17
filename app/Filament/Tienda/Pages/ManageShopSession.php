<?php

namespace App\Filament\Tienda\Pages;

use App\Models\ShopSession;
use App\Support\TiendaActiveShop;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;

class ManageShopSession extends Page
{
    /**
     * @internal Debe coincidir con memo.name en las peticiones POST a livewire/update.
     */
    public const LIVEWIRE_MEMO_NAME = 'app.filament.tienda.pages.manage-shop-session';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $slug = 'sesion-caja';

    protected static string $view = 'filament.tienda.pages.manage-shop-session';

    public function getHeading(): string | Htmlable
    {
        return 'Sesión';
    }

    public function getOpenSession(): ?ShopSession
    {
        $shop = TiendaActiveShop::activeShop(auth()->user());
        if ($shop === null) {
            return null;
        }

        return ShopSession::query()
            ->openForShop((int) $shop->id)
            ->with('openedBy')
            ->first();
    }
}

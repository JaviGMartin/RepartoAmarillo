<?php

namespace App\Livewire\Tienda;

use App\Models\ShopSession;
use App\Support\TiendaActiveShop;
use App\Support\TiendaShopSessionService;
use Livewire\Component;

class ShopSessionSidebarPanel extends Component
{
    public const LIVEWIRE_MEMO_NAME = 'tienda.shop-session-sidebar-panel';

    public function openSession(): void
    {
        if (TiendaShopSessionService::openSession(auth()->user())) {
            $this->redirect(route('filament.tienda.pages.dashboard'));
        }
    }

    public function closeSession(): void
    {
        if (TiendaShopSessionService::closeSession(auth()->user())) {
            $this->redirect(route('filament.tienda.pages.sesion-caja'));
        }
    }

    public function render()
    {
        $shop = TiendaActiveShop::activeShop(auth()->user());

        $session = null;
        $isStale = false;
        $salesTotal = '0.00';

        if ($shop !== null) {
            $session = ShopSession::query()
                ->openForShop((int) $shop->id)
                ->withSum('deliveredOrders', 'product_price')
                ->first();

            if ($session !== null) {
                $isStale = $session->opened_at->lte(now()->subHours(TiendaShopSessionService::STALE_AFTER_HOURS));
                $salesTotal = number_format((float) ($session->delivered_orders_sum_product_price ?? 0), 2, '.', '');
            }
        }

        return view('livewire.tienda.shop-session-sidebar-panel', [
            'shop' => $shop,
            'session' => $session,
            'isStale' => $isStale,
            'salesTotal' => $salesTotal,
        ]);
    }
}

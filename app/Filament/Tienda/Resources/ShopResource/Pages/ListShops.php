<?php

namespace App\Filament\Tienda\Resources\ShopResource\Pages;

use App\Filament\Tienda\Resources\ShopResource;
use App\Support\TiendaActiveShop;
use Filament\Resources\Pages\ListRecords;

class ListShops extends ListRecords
{
    protected static string $resource = ShopResource::class;

    public function mount(): void
    {
        $shopId = TiendaActiveShop::resolveActiveShopId();
        if ($shopId !== null) {
            $this->redirect(ShopResource::getUrl('view', ['record' => $shopId]));
        }

        parent::mount();
    }

    protected function getHeaderActions(): array
    {
        return [];
    }
}

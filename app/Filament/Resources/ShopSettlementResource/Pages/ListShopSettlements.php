<?php

namespace App\Filament\Resources\ShopSettlementResource\Pages;

use App\Filament\Resources\ShopSettlementResource;
use Filament\Resources\Pages\ListRecords;

class ListShopSettlements extends ListRecords
{
    protected static string $resource = ShopSettlementResource::class;

    protected static ?string $title = 'Saldos con tiendas';
}

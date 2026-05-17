<?php

namespace App\Filament\Tienda\Resources\ShopSessionHistoryResource\Pages;

use App\Filament\Tienda\Resources\ShopSessionHistoryResource;
use Filament\Resources\Pages\ListRecords;

class ListShopSessionHistories extends ListRecords
{
    protected static string $resource = ShopSessionHistoryResource::class;

    protected static ?string $title = 'Historial de sesiones';
}

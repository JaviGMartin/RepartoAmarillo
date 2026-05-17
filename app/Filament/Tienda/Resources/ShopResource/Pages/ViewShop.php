<?php

namespace App\Filament\Tienda\Resources\ShopResource\Pages;

use App\Filament\Tienda\Resources\ShopResource;
use Filament\Resources\Pages\ViewRecord;

class ViewShop extends ViewRecord
{
    protected static string $resource = ShopResource::class;

    protected static ?string $title = 'Mi tienda';

    protected static ?string $breadcrumb = 'Mi tienda';

    protected function getHeaderActions(): array
    {
        return [];
    }
}

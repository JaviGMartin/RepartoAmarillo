<?php

namespace App\Filament\Resources\ShopSettlementResource\Pages;

use App\Filament\Resources\ShopSettlementResource;
use App\Models\Shop;
use Filament\Resources\Pages\ViewRecord;

class ViewShopSettlement extends ViewRecord
{
    protected static string $resource = ShopSettlementResource::class;

    public function getTitle(): string
    {
        /** @var Shop $record */
        $record = $this->getRecord();

        return 'Liquidación: '.$record->name;
    }
}

<?php

namespace App\Filament\Resources\SettlementResource\Pages;

use App\Filament\Resources\SettlementResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListSettlementHistory extends ListRecords
{
    protected static string $resource = SettlementResource::class;

    protected static ?string $title = 'Historial de liquidaciones';

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('periodo')
                ->label('Liquidar por repartidor')
                ->icon('heroicon-o-calculator')
                ->url(SettlementResource::getUrl('periodo')),
        ];
    }
}

<?php

namespace App\Filament\Widgets;

use App\Services\SettlementTreasuryService;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class ShopPendingBalanceWidget extends BaseWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $total = app(SettlementTreasuryService::class)->totalPendingShopProductDebt();
        $display = number_format($total, 2, ',', '.').' €';

        return [
            Stat::make('Saldo pendiente con tiendas', $display)
                ->description('Importe de producto cobrado en calle y aún no liquidado con los comercios')
                ->color('warning')
                ->icon('heroicon-o-building-storefront'),
        ];
    }
}

<?php

namespace App\Services;

use App\Models\Order;
use Carbon\CarbonInterface;

/**
 * Tesorería de calle en un periodo (entregas cobradas en efectivo/datáfono).
 */
final class SettlementTreasuryService
{
    /**
     * Recaudación bruta = ∑ cobrado; fondo comercios = ∑ producto; base reparto = bruta − fondo (≈ envío).
     *
     * @return array{gross_display: string, shop_fund_display: string, base_display: string}
     */
    public function summaryForDeliveryWindow(CarbonInterface $start, CarbonInterface $end): array
    {
        $q = Order::query()->deliveredCashOrCardInDeliveryWindow($start, $end);

        $gross = (float) (clone $q)->sum('collected_amount');
        $shopFund = (float) (clone $q)->sum('product_price');

        $grossS = number_format($gross, 2, '.', '');
        $shopS = number_format($shopFund, 2, '.', '');
        $baseS = bcsub($grossS, $shopS, 2);

        return [
            'gross_display' => number_format((float) $grossS, 2, ',', '.').' €',
            'shop_fund_display' => number_format((float) $shopS, 2, ',', '.').' €',
            'base_display' => number_format((float) $baseS, 2, ',', '.').' €',
        ];
    }

    /** Suma global de product_price pendiente de devolver a tiendas. */
    public function totalPendingShopProductDebt(): float
    {
        return (float) Order::query()->pendingShopSettlement()->sum('product_price');
    }
}

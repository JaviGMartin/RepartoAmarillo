<?php

namespace App\Support;

use App\Enums\FeeType;
use App\Models\Shop;

/**
 * Fachada sobre {@see DeliveryPricing} (lectura en BD con contexto de tienda).
 */
final class FeeMargins
{
    public static function expectedDeliveryTotal(FeeType $feeType, Shop $shop): string
    {
        return DeliveryPricing::deliveryTotal($feeType, $shop);
    }

    /**
     * @return array{0: string, 1: string} [repartidor, empresa]
     */
    public static function split(FeeType $feeType, Shop $shop): array
    {
        return DeliveryPricing::split($feeType, $shop);
    }

    public static function assertSharesMatchDeliveryFee(string $deliveryFee, string $repartidor, string $empresa): void
    {
        DeliveryPricing::assertSharesMatchDeliveryFee($deliveryFee, $repartidor, $empresa);
    }

    public static function assertDeliveryFeeMatchesTariff(FeeType $feeType, string $deliveryFee, Shop $shop): void
    {
        DeliveryPricing::assertDeliveryFeeMatchesTariff($feeType, $deliveryFee, $shop);
    }
}

<?php

namespace App\Support;

use App\Enums\DeliveryBatchingMode;
use App\Enums\FeeType;
use App\Models\Fee;
use App\Models\Order;
use App\Models\PriceGroup;
use App\Models\Shop;
use Carbon\CarbonInterface;
use InvalidArgumentException;

/**
 * Resuelve tarifas ({@see Fee}) según el grupo de precios de la tienda / hub o el grupo por defecto.
 */
final class DeliveryPricing
{
    /**
     * Prioridad: tienda → hub → grupo por defecto ({@see PriceGroup::defaultGroup()}).
     */
    public static function resolvePriceGroupId(Shop $shop): int
    {
        $shop->loadMissing('hub');

        if ($shop->price_group_id !== null) {
            return (int) $shop->price_group_id;
        }

        if ($shop->hub !== null && $shop->hub->price_group_id !== null) {
            return (int) $shop->hub->price_group_id;
        }

        return (int) PriceGroup::defaultGroup()->id;
    }

    public static function resolveFeeTypeForShop(Shop $shop, bool $isVip, ?CarbonInterface $at = null): FeeType
    {
        if ($isVip && $shop->delivery_batching_mode !== DeliveryBatchingMode::ScheduledSlot) {
            return FeeType::Vip;
        }

        $atResolved = $at === null ? now() : $at;

        $slot = DeliveryScheduleResolver::activeSlotForShop($shop, $atResolved);

        if ($slot === null && $shop->delivery_batching_mode === DeliveryBatchingMode::ScheduledSlot) {
            $anchor = DeliveryScheduleResolver::nextAccumulationAnchor($shop, $atResolved);
            if ($anchor !== null) {
                $slot = $anchor['slot'];
            }
        }

        return DeliveryScheduleResolver::feeTypeFromSlot($slot);
    }

    public static function feeForType(FeeType $feeType, Shop $shop): Fee
    {
        $groupId = self::resolvePriceGroupId($shop);
        $fee = Fee::query()
            ->where('price_group_id', $groupId)
            ->where('key', $feeType->value)
            ->first();
        if ($fee === null) {
            throw new InvalidArgumentException(
                'No hay tarifa configurada para el tipo «'.$feeType->value.'» en el grupo de precios aplicable.'
            );
        }

        return $fee;
    }

    public static function feeForOrder(FeeType $feeType, Order $order): Fee
    {
        $order->loadMissing('shop.hub');
        $shop = $order->shop;
        if ($shop === null) {
            throw new InvalidArgumentException('El pedido no tiene tienda asociada; no se puede resolver la tarifa.');
        }

        return self::feeForType($feeType, $shop);
    }

    public static function feeExists(FeeType $feeType, Shop $shop): bool
    {
        $groupId = self::resolvePriceGroupId($shop);

        return Fee::query()
            ->where('price_group_id', $groupId)
            ->where('key', $feeType->value)
            ->exists();
    }

    public static function deliveryTotal(FeeType $feeType, Shop $shop): string
    {
        return self::moneyString(self::feeForType($feeType, $shop)->total_amount);
    }

    /**
     * @return array{0: string, 1: string} [repartidor, empresa]
     */
    public static function split(FeeType $feeType, Shop $shop): array
    {
        $fee = self::feeForType($feeType, $shop);

        return [
            self::moneyString($fee->driver_base_share),
            self::moneyString($fee->company_base_share),
        ];
    }

    public static function assertDeliveryFeeMatchesTariff(FeeType $feeType, string $deliveryFee, Shop $shop): void
    {
        $expected = self::deliveryTotal($feeType, $shop);
        if (bccomp($deliveryFee, $expected, 2) !== 0) {
            throw new InvalidArgumentException(
                'La tarifa de entrega no coincide con la tarifa vigente del tipo de envío seleccionado.'
            );
        }
    }

    public static function assertSharesMatchDeliveryFee(string $deliveryFee, string $repartidor, string $empresa): void
    {
        if (bccomp(bcadd($repartidor, $empresa, 2), $deliveryFee, 2) !== 0) {
            throw new InvalidArgumentException(
                'La suma de repartidor y empresa debe ser exactamente la tarifa de entrega cobrada.'
            );
        }
    }

    private static function moneyString(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}

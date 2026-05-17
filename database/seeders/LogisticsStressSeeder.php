<?php

namespace Database\Seeders;

use App\Enums\BatchStatus;
use App\Enums\FeeType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ShopSessionStatus;
use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\DeliverySchedule;
use App\Models\DeliveryScheduleSlot;
use App\Models\Hub;
use App\Models\Order;
use App\Models\Shop;
use App\Models\ShopSession;
use App\Models\User;
use App\Services\OrderBatchingService;
use App\Services\SettlementTreasuryService;
use App\Support\DeliveryPricing;
use App\Support\FeeMargins;
use App\Support\OrderPublicLabelCode;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Seeder de estrés para OrderBatchingService, tarifas y tesorería (saldo pendiente con tiendas).
 *
 * Ejecutar: php artisan db:seed --class=LogisticsStressSeeder
 *
 * Al final queda la sesión del Caso 4 abierta (lote pending caducado) para:
 * php artisan batches:check-timeout
 *
 * El Caso 5 usa una sesión cerrada para no violar la regla de una sola sesión abierta por tienda.
 */
class LogisticsStressSeeder extends Seeder
{
    private const STRESS_SHOP_SLUG = 'logistica-stress';

    public function run(): void
    {
        $actor = $this->resolveActorUserId();
        $shop = $this->prepareStressShop();
        $this->wipeShopLogisticsData($shop->id);

        $driver = User::query()
            ->where('role', UserRole::Driver)
            ->whereHas('hubs', fn ($q) => $q->where('hubs.id', $shop->hub_id))
            ->first();

        if ($driver === null) {
            $this->command->warn('No hay repartidor en el hub de la tienda stress; el Caso 5 se omitirá.');
        }

        $this->command->info('—— Caso 1: 5 pedidos ordinarios (tope 4 + cola 1) ——');
        $s1 = $this->openShopSession($shop, $actor);
        for ($i = 1; $i <= 5; $i++) {
            $this->createPendingOrderThroughPipeline($shop, $s1, false, $i, "C1-{$i}");
        }
        $this->assertCase1($shop);
        $this->wipeShopLogisticsData($shop->id);

        $this->command->info('—— Caso 2: 2 ordinarios + VIP → un solo lote ready con 3 pedidos ——');
        $s2 = $this->openShopSession($shop, $actor);
        $this->createPendingOrderThroughPipeline($shop, $s2, false, 1, 'C2-1');
        $this->createPendingOrderThroughPipeline($shop, $s2, false, 2, 'C2-2');
        $this->createPendingOrderThroughPipeline($shop, $s2, true, 3, 'C2-VIP');
        $this->assertCase2($shop);
        $this->wipeShopLogisticsData($shop->id);

        $this->command->info('—— Caso 3: VIP solitario ——');
        $s3 = $this->openShopSession($shop, $actor);
        $this->createPendingOrderThroughPipeline($shop, $s3, true, 1, 'C3-VIP');
        $this->assertCase3($shop);
        $this->wipeShopLogisticsData($shop->id);

        $this->command->info('—— Caso 5: tesorería (cash + card en calle; paid excluido del saldo pendiente) ——');
        $s5 = $this->createClosedShopSession($shop, $actor);
        if ($driver !== null) {
            $debtBefore = app(SettlementTreasuryService::class)->totalPendingShopProductDebt();
            $this->seedTreasuryDeliveredOrder($shop, $s5, $driver, PaymentMethod::Cash, '50.00', 'C5-CASH');
            $this->seedTreasuryDeliveredOrder($shop, $s5, $driver, PaymentMethod::Card, '50.00', 'C5-CARD');
            $this->seedTreasuryDeliveredOrder($shop, $s5, $driver, PaymentMethod::Paid, '50.00', 'C5-PAID');
            $this->assertCase5($shop, $debtBefore);
        }

        $this->command->info('—— Caso 4: lote pending con expires_at vencido (probar batches:check-timeout) ——');
        $s4 = $this->openShopSession($shop, $actor);
        $this->createPendingOrderThroughPipeline($shop, $s4, false, 1, 'C4-1');
        $this->createPendingOrderThroughPipeline($shop, $s4, false, 2, 'C4-2');
        $batch = Batch::query()
            ->where('shop_id', $shop->id)
            ->where('hub_id', $shop->hub_id)
            ->where('status', BatchStatus::Pending)
            ->orderByDesc('id')
            ->first();
        if ($batch === null) {
            throw new \RuntimeException('Caso 4: no se encontró lote pending.');
        }
        DB::table('batches')->where('id', $batch->id)->update([
            'expires_at' => now()->subMinutes(40),
            'updated_at' => now(),
        ]);
        $this->command->info('Sesión abierta ID '.$s4->id.'. Lote pending ID '.$batch->id.' con caducidad hace ~40 min.');
        $this->command->info('Ejecute: php artisan batches:check-timeout');

        ShopSession::forgetActiveSessionCacheForShop((int) $shop->id);
    }

    private function resolveActorUserId(): int
    {
        $u = User::query()
            ->whereIn('role', [UserRole::Admin, UserRole::ShopStaff])
            ->orderBy('id')
            ->first();

        return (int) ($u?->id ?? User::query()->value('id') ?? throw new \RuntimeException('No hay usuarios en BD.'));
    }

    private function prepareStressShop(): Shop
    {
        $hub = Hub::query()->orderBy('id')->firstOrFail();

        $shop = Shop::query()->firstOrCreate(
            ['slug' => self::STRESS_SHOP_SLUG],
            [
                'hub_id' => $hub->id,
                'name' => 'Tienda stress logística',
                'phone' => '900000000',
                'address' => 'Almacén de pruebas batching',
            ]
        );

        if ((int) $shop->hub_id !== (int) $hub->id) {
            $shop->forceFill(['hub_id' => $hub->id])->save();
        }

        $schedule = DeliverySchedule::query()->firstOrCreate(
            ['name' => 'Horario stress logística'],
            ['description' => 'Franjas 0–6 con corte 23:59 para testing']
        );

        for ($d = 0; $d <= 6; $d++) {
            DeliveryScheduleSlot::query()->firstOrCreate(
                [
                    'delivery_schedule_id' => $schedule->id,
                    'day_of_week' => $d,
                    'starts_at' => '00:00:00',
                    'ends_at' => '23:59:00',
                ],
                [
                    'max_window_minutes' => 30,
                    'fee_key' => 'estandar',
                ]
            );
        }

        $shop->forceFill(['delivery_schedule_id' => $schedule->id])->save();
        $shop->load(['hub', 'deliverySchedule.slots']);

        foreach (['economico', 'estandar', 'vip'] as $key) {
            $type = FeeType::from($key);
            if (! DeliveryPricing::feeExists($type, $shop)) {
                throw new \RuntimeException(
                    "Falta tarifa «{$key}» en el grupo de precios de la tienda stress. Ejecute FeeSeeder."
                );
            }
        }

        return $shop->fresh(['hub', 'deliverySchedule']);
    }

    private function wipeShopLogisticsData(int $shopId): void
    {
        Order::query()->where('shop_id', $shopId)->delete();
        Batch::query()->where('shop_id', $shopId)->delete();
        ShopSession::query()->where('shop_id', $shopId)->delete();
        ShopSession::forgetActiveSessionCacheForShop($shopId);
    }

    private function openShopSession(Shop $shop, int $openedById): ShopSession
    {
        return ShopSession::query()->create([
            'shop_id' => $shop->id,
            'opened_by_id' => $openedById,
            'opened_at' => now(),
            'status' => ShopSessionStatus::Open,
        ]);
    }

    private function createClosedShopSession(Shop $shop, int $actorId): ShopSession
    {
        $t = now();

        return ShopSession::query()->create([
            'shop_id' => $shop->id,
            'opened_by_id' => $actorId,
            'closed_by_id' => $actorId,
            'opened_at' => $t->copy()->subHour(),
            'closed_at' => $t->copy()->subMinutes(45),
            'status' => ShopSessionStatus::Closed,
        ]);
    }

    /**
     * Dispara OrderObserver::created → OrderBatchingService (como creación desde el panel tienda).
     */
    private function createPendingOrderThroughPipeline(Shop $shop, ShopSession $session, bool $isVip, int $seq, string $label): Order
    {
        $shop->loadMissing('hub', 'deliverySchedule.slots');
        $feeType = DeliveryPricing::resolveFeeTypeForShop($shop, $isVip);
        $deliveryFee = FeeMargins::expectedDeliveryTotal($feeType, $shop);

        return Order::query()->create([
            'shop_id' => $shop->id,
            'shop_session_id' => $session->id,
            'hub_id' => $shop->hub_id,
            'is_vip' => $isVip,
            'fee_type' => $feeType->value,
            'product_price' => '10.00',
            'delivery_fee' => $deliveryFee,
            'customer_name' => "Stress {$label}",
            'customer_address' => 'Calle Seeder 1',
            'customer_phone' => '600000001',
            'payment_method' => PaymentMethod::Cash->value,
            'status' => OrderStatus::Pending->value,
            'driver_id' => null,
            'driver_session_id' => null,
        ]);
    }

    private function seedTreasuryDeliveredOrder(Shop $shop, ShopSession $session, User $driver, PaymentMethod $method, string $productPrice, string $label): void
    {
        $shop->loadMissing('hub', 'deliverySchedule.slots');
        $feeType = DeliveryPricing::resolveFeeTypeForShop($shop, false);
        $deliveryFee = FeeMargins::expectedDeliveryTotal($feeType, $shop);
        [$rep, $emp] = FeeMargins::split($feeType, $shop);

        $gross = bcadd($productPrice, $deliveryFee, 2);
        $collected = match ($method) {
            PaymentMethod::Paid => '0.00',
            default => $gross,
        };

        Order::withoutEvents(function () use ($shop, $session, $driver, $method, $productPrice, $deliveryFee, $rep, $emp, $collected, $feeType, $label): void {
            $order = new Order([
                'shop_id' => $shop->id,
                'shop_session_id' => $session->id,
                'hub_id' => $shop->hub_id,
                'is_vip' => false,
                'batch_id' => null,
                'driver_id' => $driver->id,
                'fee_type' => $feeType->value,
                'product_price' => $productPrice,
                'delivery_fee' => $deliveryFee,
                'customer_name' => "Tesorería {$label}",
                'customer_address' => 'Calle Tesorería',
                'customer_phone' => '600000002',
                'payment_method' => $method->value,
                'collected_amount' => $collected,
                'repartidor_share' => $rep,
                'empresa_share' => $emp,
                'status' => OrderStatus::Delivered->value,
                'delivered_at' => now(),
            ]);
            $order->public_label_code = OrderPublicLabelCode::assign($order);
            $order->save();
        });
    }

    private function assertCase1(Shop $shop): void
    {
        $ready = Batch::query()
            ->where('shop_id', $shop->id)
            ->where('hub_id', $shop->hub_id)
            ->where('status', BatchStatus::Ready)
            ->orderBy('id')
            ->get();
        $pending = Batch::query()
            ->where('shop_id', $shop->id)
            ->where('hub_id', $shop->hub_id)
            ->where('status', BatchStatus::Pending)
            ->orderByDesc('id')
            ->get();

        if ($ready->count() !== 1) {
            throw new \RuntimeException('Caso 1: se esperaba 1 lote ready, hay '.$ready->count().'.');
        }
        if ($pending->count() !== 1) {
            throw new \RuntimeException('Caso 1: se esperaba 1 lote pending, hay '.$pending->count().'.');
        }
        $nReady = Order::query()->where('batch_id', $ready->first()->id)->count();
        $nPending = Order::query()->where('batch_id', $pending->first()->id)->count();
        if ($nReady !== OrderBatchingService::CAPACITY_ORDERS) {
            throw new \RuntimeException('Caso 1: lote ready debe tener '.OrderBatchingService::CAPACITY_ORDERS.' pedidos, tiene '.$nReady.'.');
        }
        if ($nPending !== 1) {
            throw new \RuntimeException('Caso 1: lote pending debe tener 1 pedido, tiene '.$nPending.'.');
        }

        $this->command->info('Caso 1 OK: lote ready #'.$ready->first()->id.' ('.$nReady.' p.) · pending #'.$pending->first()->id.' ('.$nPending.' p.).');
    }

    private function assertCase2(Shop $shop): void
    {
        $batches = Batch::query()
            ->where('shop_id', $shop->id)
            ->where('hub_id', $shop->hub_id)
            ->get();

        $ready = $batches->where('status', BatchStatus::Ready);
        if ($ready->count() !== 1) {
            throw new \RuntimeException('Caso 2: se esperaba exactamente 1 lote ready, hay '.$ready->count().'.');
        }
        $pending = $batches->where('status', BatchStatus::Pending);
        if ($pending->isNotEmpty()) {
            throw new \RuntimeException('Caso 2: no debía quedar lote pending, hay '.$pending->count().'.');
        }

        $batch = $ready->first();
        $n = Order::query()->where('batch_id', $batch->id)->count();
        if ($n !== 3) {
            throw new \RuntimeException('Caso 2: el lote debe tener 3 pedidos (2 ord + VIP), tiene '.$n.'.');
        }

        $this->command->info('Caso 2 OK: único lote ready #'.$batch->id.' con '.$n.' pedidos.');
    }

    private function assertCase3(Shop $shop): void
    {
        $ready = Batch::query()
            ->where('shop_id', $shop->id)
            ->where('hub_id', $shop->hub_id)
            ->where('status', BatchStatus::Ready)
            ->get();

        if ($ready->count() !== 1) {
            throw new \RuntimeException('Caso 3: se esperaba 1 lote ready, hay '.$ready->count().'.');
        }

        $n = Order::query()->where('batch_id', $ready->first()->id)->count();
        if ($n !== 1) {
            throw new \RuntimeException('Caso 3: el lote debe tener solo el VIP, tiene '.$n.' pedidos.');
        }

        $this->command->info('Caso 3 OK: lote ready #'.$ready->first()->id.' con 1 pedido VIP.');
    }

    private function assertCase5(Shop $shop, float $debtBefore): void
    {
        $after = app(SettlementTreasuryService::class)->totalPendingShopProductDebt();
        $delta = round($after - $debtBefore, 2);
        $stressOnly = (float) Order::query()
            ->where('shop_id', $shop->id)
            ->pendingShopSettlement()
            ->sum('product_price');

        if (abs($delta - 100.0) > 0.02) {
            throw new \RuntimeException(
                'Caso 5: el incremento del saldo pendiente (producto) debía ser +100 € (cash+card; sin paid); antes '
                .$debtBefore.', después '.$after.' (Δ '.$delta.').'
            );
        }

        if (abs($stressOnly - 100.0) > 0.02) {
            throw new \RuntimeException(
                'Caso 5: en la tienda stress el saldo pendiente producto debía ser 100 € (2 pedidos en calle); actual '
                .$stressOnly.'.'
            );
        }

        $this->command->info(
            'Caso 5 OK: Δ saldo global +'.number_format($delta, 2, ',', '.').' € · tienda stress '
            .number_format($stressOnly, 2, ',', '.').' €.'
        );
    }
}

<?php

namespace App\Services;

use App\Enums\BatchStatus;
use App\Enums\DeliveryBatchingMode;
use App\Models\Batch;
use App\Models\Order;
use App\Observers\OrderObserver;
use App\Support\DeliveryScheduleResolver;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class OrderBatchingService
{
    public const CAPACITY_ORDERS = 4;

    public function processNewOrder(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $lockedOrder = Order::query()->whereKey($order->getKey())->lockForUpdate()->first();
            if ($lockedOrder === null) {
                return;
            }

            $lockedOrder->load(['shop.deliverySchedule.slots']);

            if ($lockedOrder->shop_id === null || $lockedOrder->hub_id === null || $lockedOrder->shop === null) {
                return;
            }

            $mode = $lockedOrder->shop->delivery_batching_mode;

            if ((bool) $lockedOrder->is_vip && $mode !== DeliveryBatchingMode::ScheduledSlot) {
                $this->processVipOrder($lockedOrder);

                return;
            }

            $pending = Batch::query()
                ->where('shop_id', $lockedOrder->shop_id)
                ->where('hub_id', $lockedOrder->hub_id)
                ->where('status', BatchStatus::Pending)
                ->lockForUpdate()
                ->first();

            $inSlot = DeliveryScheduleResolver::activeSlotForShop($lockedOrder->shop, now()) !== null;

            if ($pending === null) {
                if ($mode === DeliveryBatchingMode::ScheduledSlot && ! $inSlot) {
                    $anchor = DeliveryScheduleResolver::nextAccumulationAnchor($lockedOrder->shop, now());
                    $expiresAt = $anchor !== null
                        ? $anchor['releaseAt']
                        : DeliveryScheduleResolver::computeBatchExpiresAt($lockedOrder->shop, now());
                } else {
                    $expiresAt = DeliveryScheduleResolver::computeBatchExpiresAt($lockedOrder->shop, now());
                }

                $pending = Batch::query()->create([
                    'shop_id' => $lockedOrder->shop_id,
                    'hub_id' => $lockedOrder->hub_id,
                    'status' => BatchStatus::Pending,
                    'expires_at' => $expiresAt,
                ]);
            }

            $lockedOrder->forceFill(['batch_id' => $pending->id])->save();

            $count = Order::query()->where('batch_id', $pending->id)->count();

            $allowCloseOnCapacity = $mode !== DeliveryBatchingMode::ScheduledSlot || $inSlot;

            if ($allowCloseOnCapacity && $count >= self::CAPACITY_ORDERS) {
                $pending->forceFill(['status' => BatchStatus::Ready])->save();
                $this->notifyOrdersReady(
                    Order::query()->where('batch_id', $pending->id)->get()
                );
            }
        });
    }

    /**
     * VIP: se une al lote pending de la misma tienda/hub si cabe (≤4 pedidos) y ese lote pasa a ready al instante.
     * Si no cabe, el lote lleno pasa a ready y el VIP abre un lote nuevo (solo VIP) también ready.
     */
    private function processVipOrder(Order $lockedOrder): void
    {
        $shopId = (int) $lockedOrder->shop_id;
        $hubId = (int) $lockedOrder->hub_id;

        $pending = Batch::query()
            ->where('shop_id', $shopId)
            ->where('hub_id', $hubId)
            ->where('status', BatchStatus::Pending)
            ->lockForUpdate()
            ->first();

        if ($pending !== null) {
            $currentCount = Order::query()->where('batch_id', $pending->id)->count();

            if ($currentCount + 1 <= self::CAPACITY_ORDERS) {
                $lockedOrder->forceFill(['batch_id' => $pending->id])->save();
                $pending->forceFill([
                    'status' => BatchStatus::Ready,
                    'expires_at' => now(),
                ])->save();

                $batch = Batch::query()
                    ->with(['orders.shop', 'shop'])
                    ->find($pending->id);
                if ($batch instanceof Batch) {
                    OrderObserver::notifyDriversForReadyBatch($batch);
                }

                return;
            }

            $pending->forceFill(['status' => BatchStatus::Ready])->save();
            $this->notifyOrdersReady(
                Order::query()->where('batch_id', $pending->id)->get()
            );
        }

        $batch = Batch::query()->create([
            'shop_id' => $shopId,
            'hub_id' => $hubId,
            'status' => BatchStatus::Ready,
            'expires_at' => now(),
        ]);

        $lockedOrder->forceFill(['batch_id' => $batch->id])->save();

        $batch->load(['orders.shop', 'shop']);
        OrderObserver::notifyDriversForReadyBatch($batch);
    }

    public function closeTimedOutPendingBatches(): int
    {
        $closed = 0;

        Batch::query()
            ->where('status', BatchStatus::Pending)
            ->where('expires_at', '<=', now())
            ->orderBy('id')
            ->chunkById(50, function (Collection $batches) use (&$closed): void {
                foreach ($batches as $batch) {
                    DB::transaction(function () use ($batch, &$closed): void {
                        $locked = Batch::query()->whereKey($batch->getKey())->lockForUpdate()->first();
                        if (! $locked instanceof Batch || $locked->status !== BatchStatus::Pending) {
                            return;
                        }
                        if ($locked->expires_at > now()) {
                            return;
                        }

                        $locked->loadMissing('shop');

                        if ($locked->shop?->delivery_batching_mode === DeliveryBatchingMode::ScheduledSlot) {
                            $this->releaseScheduledSlotPendingAsReadyChunks($locked);
                        } else {
                            $locked->forceFill(['status' => BatchStatus::Ready])->save();

                            $orders = Order::query()->where('batch_id', $locked->id)->get();
                            $this->notifyOrdersReady($orders);
                        }

                        $closed++;
                    });
                }
            });

        return $closed;
    }

    private function releaseScheduledSlotPendingAsReadyChunks(Batch $locked): void
    {
        $orders = Order::query()
            ->where('batch_id', $locked->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        if ($orders->isEmpty()) {
            $locked->forceFill(['status' => BatchStatus::Ready])->save();

            return;
        }

        $chunks = $orders->chunk(self::CAPACITY_ORDERS);
        $first = true;

        foreach ($chunks as $chunk) {
            if ($first) {
                $locked->forceFill(['status' => BatchStatus::Ready])->save();
                $this->notifyOrdersReady($chunk);
                $first = false;

                continue;
            }

            $newBatch = Batch::query()->create([
                'shop_id' => $locked->shop_id,
                'hub_id' => $locked->hub_id,
                'status' => BatchStatus::Ready,
                'expires_at' => now(),
            ]);

            foreach ($chunk as $order) {
                $order->forceFill(['batch_id' => $newBatch->id])->save();
            }

            $newBatch->load(['orders.shop', 'shop']);
            OrderObserver::notifyDriversForReadyBatch($newBatch);
        }
    }

    /**
     * @param  Collection<int, Order>  $orders
     */
    private function notifyOrdersReady(Collection $orders): void
    {
        $batchIds = $orders->pluck('batch_id')->unique()->filter();

        foreach ($batchIds as $batchId) {
            $batch = Batch::query()
                ->with(['orders.shop', 'shop'])
                ->find((int) $batchId);
            if ($batch instanceof Batch) {
                OrderObserver::notifyDriversForReadyBatch($batch);
            }
        }
    }
}

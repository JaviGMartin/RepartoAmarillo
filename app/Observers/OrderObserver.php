<?php

namespace App\Observers;

use App\Enums\BatchStatus;
use App\Enums\FeeType;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Models\Batch;
use App\Models\DriverSession;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderBatchingService;
use App\Support\DeliveryPricing;
use App\Support\OrderPublicLabelCode;
use DomainException;
use Filament\Notifications\Notification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderObserver
{
    /**
     * Asigna el código único de etiqueta (serie por hub y día).
     */
    public function creating(Order $order): void
    {
        if (blank($order->public_label_code)) {
            $order->public_label_code = OrderPublicLabelCode::assign($order);
        }
    }

    /**
     * Smart batching + aviso a repartidores solo cuando el pedido o lote ya es asumible.
     */
    public function created(Order $order): void
    {
        app(OrderBatchingService::class)->processNewOrder($order);
        $order->refresh();

        if ($order->batch_id !== null) {
            return;
        }

        self::notifyDriversForOrder($order);
    }

    /**
     * Avisa por Filament (BD) a los repartidores del hub.
     */
    public static function notifyDriversForOrder(Order $order): void
    {
        $hubId = $order->hub_id;
        if ($hubId === null) {
            $order->loadMissing('shop');
            $hubId = $order->shop?->hub_id;
        }

        if ($hubId === null) {
            return;
        }

        $drivers = User::query()
            ->where('role', UserRole::Driver)
            ->whereHas('hubs', function (Builder $q) use ($hubId): void {
                $q->where('hubs.id', $hubId);
            })
            ->get();

        if ($drivers->isEmpty()) {
            return;
        }

        $order->loadMissing('shop');
        $shopName = $order->shop?->name ?? '—';
        $code = $order->public_label_code ?? '—';
        $total = number_format((float) $order->orderGrandTotal(), 2, ',', '.');

        $databaseMessage = Notification::make()
            ->title('¡Nuevo pedido disponible!')
            ->body('Código: '.$code.' · Tienda: '.$shopName.' · Importe: '.$total.' €')
            ->success()
            ->icon('heroicon-o-bell-alert')
            ->toDatabase();

        foreach ($drivers as $driver) {
            $driver->notifyNow($databaseMessage);
        }
    }

    /**
     * Un solo aviso en base de datos por lote en estado listo (evita spam por pedido).
     */
    public static function notifyDriversForReadyBatch(Batch $batch): void
    {
        $batch->loadMissing(['orders.shop', 'shop']);

        $hubId = $batch->hub_id;
        if ($hubId === null) {
            return;
        }

        $orders = $batch->orders;
        if ($orders->isEmpty()) {
            return;
        }

        $drivers = User::query()
            ->where('role', UserRole::Driver)
            ->whereHas('hubs', function (Builder $q) use ($hubId): void {
                $q->where('hubs.id', $hubId);
            })
            ->get();

        if ($drivers->isEmpty()) {
            return;
        }

        $shopName = $batch->shop?->name ?? $orders->first()?->shop?->name ?? '—';
        $count = $orders->count();
        $vip = $orders->contains(fn (Order $o): bool => (bool) $o->is_vip);

        $codes = $orders->pluck('public_label_code')->filter()->values()->take(5)->implode(', ');
        if ($orders->count() > 5) {
            $codes .= '…';
        }

        $title = $vip ? '¡Lote prioritario listo para reparto!' : '¡Nuevo lote listo para reparto!';
        $body = $count.' pedido(s) · Tienda: '.$shopName;
        if ($codes !== '') {
            $body .= ' · Códigos: '.$codes;
        }
        if ($vip) {
            $body .= ' · Incluye envío VIP.';
        }

        $databaseMessage = Notification::make()
            ->title($title)
            ->body($body)
            ->success()
            ->icon($vip ? 'heroicon-o-bolt' : 'heroicon-o-cube')
            ->toDatabase();

        foreach ($drivers as $driver) {
            $driver->notifyNow($databaseMessage);
        }
    }

    /**
     * Marca el lote como completado cuando todos sus pedidos están entregados.
     */
    public static function tryMarkBatchCompleted(?int $batchId): void
    {
        if ($batchId === null) {
            return;
        }

        DB::transaction(function () use ($batchId): void {
            $batch = Batch::query()->whereKey($batchId)->lockForUpdate()->first();
            if ($batch === null || $batch->status === BatchStatus::Completed) {
                return;
            }

            $total = $batch->orders()->count();
            if ($total === 0) {
                return;
            }

            $delivered = $batch->orders()->where('status', OrderStatus::Delivered)->count();
            if ($delivered !== $total) {
                return;
            }

            $batch->forceFill(['status' => BatchStatus::Completed])->save();
        });
    }

    /**
     * Vincula el pedido al turno abierto del repartidor cuando se asigna conductor desde el panel o la app.
     */
    public function saving(Order $order): void
    {
        if ($order->driver_id !== null && self::modelStatusIsPending($order->status)) {
            $order->status = OrderStatus::Assigned;
        }

        if (! $order->isDirty('driver_id')) {
            return;
        }

        if ($order->driver_id === null) {
            $order->driver_session_id = null;

            return;
        }

        $driverUser = User::query()->find($order->driver_id);
        if ($driverUser === null) {
            return;
        }

        $session = DriverSession::activeForUserId((int) $driverUser->id);
        if ($session === null) {
            $name = $driverUser->name;

            throw ValidationException::withMessages([
                'driver_id' => "El repartidor seleccionado («{$name}») no tiene un turno de reparto abierto en este momento. Asigne el pedido a otro repartidor que sí tenga el turno abierto, o indíquele que abra turno en el panel de repartidor antes de asignarle pedidos desde administración.",
            ]);
        }

        $order->driver_session_id = $session->id;
    }

    private static function modelStatusIsPending(mixed $status): bool
    {
        if ($status instanceof OrderStatus) {
            return $status === OrderStatus::Pending;
        }

        return OrderStatus::tryFrom((string) $status) === OrderStatus::Pending;
    }

    /**
     * Impide cerrar el pedido como entregado sin repartidor (la validación corre antes del INSERT/UPDATE).
     */
    public function updating(Order $order): void
    {
        if (! $order->isDirty('status')) {
            return;
        }

        if ($order->status !== OrderStatus::Delivered) {
            return;
        }

        if ($order->driver_id === null) {
            throw new DomainException('No se puede marcar como entregado sin repartidor asignado.');
        }
    }

    /**
     * Al pasar a entregado: cierra el reparto económico una sola vez (no recalcula si ya hay márgenes guardados).
     */
    public function updated(Order $order): void
    {
        if (! $order->wasChanged('status')) {
            return;
        }

        if ($order->status !== OrderStatus::Delivered) {
            return;
        }

        if ($order->driver_id === null) {
            throw new DomainException('No se pueden calcular márgenes de entrega sin repartidor asignado.');
        }

        if ($order->repartidor_share === null || $order->empresa_share === null) {
            $feeType = $order->fee_type instanceof FeeType ? $order->fee_type : FeeType::from((string) $order->fee_type);

            $order->loadMissing('shop.hub');

            $shop = $order->shop;
            if ($shop === null) {
                throw new DomainException('No se pueden calcular márgenes: el pedido no tiene tienda asociada.');
            }

            DeliveryPricing::assertDeliveryFeeMatchesTariff($feeType, (string) $order->delivery_fee, $shop);

            [$repartidor, $empresa] = DeliveryPricing::split($feeType, $shop);
            DeliveryPricing::assertSharesMatchDeliveryFee((string) $order->delivery_fee, $repartidor, $empresa);

            $order->repartidor_share = $repartidor;
            $order->empresa_share = $empresa;
            $order->delivered_at = $order->delivered_at ?? now();

            $order->saveQuietly();
        }

        self::tryMarkBatchCompleted($order->batch_id !== null ? (int) $order->batch_id : null);
    }
}

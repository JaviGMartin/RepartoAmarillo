<?php

namespace App\Models;

use App\Casts\Utf8Scrub;
use App\Enums\FeeType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    protected $fillable = [
        'shop_id',
        'shop_session_id',
        'driver_session_id',
        'hub_id',
        'is_vip',
        'batch_id',
        'driver_id',
        'fee_type',
        'product_price',
        'delivery_fee',
        'customer_address',
        'customer_phone',
        'customer_name',
        'payment_method',
        'collected_amount',
        'repartidor_share',
        'empresa_share',
        'status',
        'delivered_at',
        'settled_at',
        'settlement_id',
        'shop_settled_at',
    ];

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * @return BelongsTo<DriverSession, $this>
     */
    public function driverSession(): BelongsTo
    {
        return $this->belongsTo(DriverSession::class);
    }

    /**
     * @return BelongsTo<ShopSession, $this>
     */
    public function shopSession(): BelongsTo
    {
        return $this->belongsTo(ShopSession::class);
    }

    /**
     * @return BelongsTo<Hub, $this>
     */
    public function hub(): BelongsTo
    {
        return $this->belongsTo(Hub::class);
    }

    /**
     * @return BelongsTo<Batch, $this>
     */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
    }

    /**
     * @return BelongsTo<Settlement, $this>
     */
    public function settlement(): BelongsTo
    {
        return $this->belongsTo(Settlement::class);
    }

    /**
     * Suma de producto + envío (importe total del pedido).
     */
    public function orderGrandTotal(): string
    {
        return bcadd(
            number_format((float) $this->product_price, 2, '.', ''),
            number_format((float) $this->delivery_fee, 2, '.', ''),
            2
        );
    }

    /**
     * Importe que el repartidor debe cobrar al cliente (0 si ya pagó en tienda).
     */
    public function expectedCollectionTotal(?PaymentMethod $method = null): string
    {
        $m = $method ?? $this->payment_method;
        if ($m === PaymentMethod::Paid) {
            return '0.00';
        }

        return $this->orderGrandTotal();
    }

    /**
     * Valor por defecto del campo «importe cobrado» en el modal de entrega.
     */
    public function defaultCollectedAmountForDeliveryForm(): string
    {
        if ($this->payment_method === PaymentMethod::Paid) {
            return '0.00';
        }

        return $this->orderGrandTotal();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'customer_name' => Utf8Scrub::class,
            'customer_address' => Utf8Scrub::class,
            'customer_phone' => Utf8Scrub::class,
            'fee_type' => FeeType::class,
            'status' => OrderStatus::class,
            'is_vip' => 'boolean',
            'payment_method' => PaymentMethod::class,
            'product_price' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'collected_amount' => 'decimal:2',
            'repartidor_share' => 'decimal:2',
            'empresa_share' => 'decimal:2',
            'delivered_at' => 'datetime',
            'settled_at' => 'datetime',
            'shop_settled_at' => 'datetime',
        ];
    }

    /**
     * Pedidos entregados cobrados en calle (efectivo/datáfono) pendientes de liquidación contable con la tienda.
     *
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public function scopePendingShopSettlement(Builder $query): Builder
    {
        return $query
            ->where('status', OrderStatus::Delivered)
            ->whereIn('payment_method', [PaymentMethod::Cash, PaymentMethod::Card])
            ->whereNull('shop_settled_at');
    }

    /**
     * Entregas en calle en un intervalo (para resumen de tesorería del periodo).
     *
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public function scopeDeliveredCashOrCardInDeliveryWindow(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $query
            ->where('status', OrderStatus::Delivered)
            ->whereIn('payment_method', [PaymentMethod::Cash, PaymentMethod::Card])
            ->whereBetween('delivered_at', [$start, $end]);
    }

    /**
     * Pedidos entregados pendientes de liquidar en un intervalo de entrega.
     *
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public function scopeDeliveredPendingSettlement(Builder $query, CarbonInterface $start, CarbonInterface $end): Builder
    {
        return $query
            ->where('status', OrderStatus::Delivered)
            ->whereNull('settlement_id')
            ->whereNull('settled_at')
            ->whereBetween('delivered_at', [$start, $end]);
    }
}

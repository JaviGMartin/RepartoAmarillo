<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\ShopSessionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShopSession extends Model
{
    /** @var array<int, self|null> */
    private static array $activeSessionByShopId = [];

    protected $fillable = [
        'shop_id',
        'opened_by_id',
        'closed_by_id',
        'opened_at',
        'closed_at',
        'status',
        'admin_settled_at',
        'admin_settled_by_id',
        'shop_settlement_acknowledged_at',
        'shop_settlement_acknowledged_by_id',
    ];

    /**
     * @return BelongsTo<Shop, $this>
     */
    public function shop(): BelongsTo
    {
        return $this->belongsTo(Shop::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function openedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opened_by_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by_id');
    }

    /**
     * Usuario de administración que registró la liquidación de la sesión con la tienda.
     *
     * @return BelongsTo<User, $this>
     */
    public function adminSettledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_settled_by_id');
    }

    /**
     * Usuario de tienda que confirmó la recepción del importe liquidado por administración.
     *
     * @return BelongsTo<User, $this>
     */
    public function shopSettlementAcknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'shop_settlement_acknowledged_by_id');
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * Pedidos ya entregados (importe de producto que cuenta en el total del turno mostrado en tienda).
     *
     * @return HasMany<Order, $this>
     */
    public function deliveredOrders(): HasMany
    {
        return $this->hasMany(Order::class)->where('status', OrderStatus::Delivered);
    }

    /**
     * @param  Builder<ShopSession>  $query
     * @return Builder<ShopSession>
     */
    public function scopeOpenForShop(Builder $query, int $shopId): Builder
    {
        return $query
            ->where('shop_id', $shopId)
            ->where('status', ShopSessionStatus::Open);
    }

    public static function activeForShopId(int $shopId): ?self
    {
        if (array_key_exists($shopId, self::$activeSessionByShopId)) {
            return self::$activeSessionByShopId[$shopId];
        }

        $session = static::query()->openForShop($shopId)->first();
        self::$activeSessionByShopId[$shopId] = $session;

        return $session;
    }

    public static function forgetActiveSessionCacheForShop(int $shopId): void
    {
        unset(self::$activeSessionByShopId[$shopId]);
    }

    /**
     * Pendiente / liquidado con tienda / sin cobros en calle (para badges en admin y tienda).
     *
     * Cuando el modelo incluye `pending_shop_settlement_count` y `has_street_cash_card_delivered`
     * (p. ej. vía withCount/withExists en el listado), no ejecuta consultas extra por fila.
     */
    public function shopSettlementUiState(): string
    {
        if ($this->hasAggregatedSettlementUiState()) {
            if ((int) $this->pending_shop_settlement_count > 0) {
                return 'pending';
            }

            if (! (bool) $this->has_street_cash_card_delivered) {
                return 'no_street';
            }

            return 'settled';
        }

        if ($this->orders()->pendingShopSettlement()->exists()) {
            return 'pending';
        }

        $hasStreetDelivered = $this->orders()
            ->where('status', OrderStatus::Delivered)
            ->whereIn('payment_method', [PaymentMethod::Cash, PaymentMethod::Card])
            ->exists();

        if (! $hasStreetDelivered) {
            return 'no_street';
        }

        return 'settled';
    }

    private function hasAggregatedSettlementUiState(): bool
    {
        return array_key_exists('pending_shop_settlement_count', $this->attributes)
            && array_key_exists('has_street_cash_card_delivered', $this->attributes);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ShopSessionStatus::class,
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'admin_settled_at' => 'datetime',
            'shop_settlement_acknowledged_at' => 'datetime',
        ];
    }
}

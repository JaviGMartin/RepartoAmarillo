<?php

namespace App\Models;

use App\Casts\Utf8Scrub;
use App\Enums\DeliveryBatchingMode;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shop extends Model
{
    protected $fillable = [
        'hub_id',
        'price_group_id',
        'delivery_schedule_id',
        'delivery_batching_mode',
        'name',
        'slug',
        'phone',
        'address',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'name' => Utf8Scrub::class,
            'slug' => Utf8Scrub::class,
            'phone' => Utf8Scrub::class,
            'address' => Utf8Scrub::class,
            'delivery_batching_mode' => DeliveryBatchingMode::class,
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Shop $shop): void {
            if ($shop->hub_id === null) {
                throw new \InvalidArgumentException('Una tienda debe pertenecer a un núcleo (hub).');
            }
        });
    }

    /** @return BelongsTo<Hub, $this> */
    public function hub(): BelongsTo
    {
        return $this->belongsTo(Hub::class);
    }

    /** @return BelongsTo<PriceGroup, $this> */
    public function priceGroup(): BelongsTo
    {
        return $this->belongsTo(PriceGroup::class);
    }

    /** @return BelongsTo<DeliverySchedule, $this> */
    public function deliverySchedule(): BelongsTo
    {
        return $this->belongsTo(DeliverySchedule::class);
    }

    /** @return HasMany<Order, $this> */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /** @return HasMany<ShopSession, $this> */
    public function shopSessions(): HasMany
    {
        return $this->hasMany(ShopSession::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'shop_user')
            ->withTimestamps();
    }
}

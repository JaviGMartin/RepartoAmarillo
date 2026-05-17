<?php

namespace App\Models;

use App\Enums\DriverSessionStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DriverSession extends Model
{
    /** @var array<int, self|null> */
    private static array $activeSessionByDriverId = [];

    protected $fillable = [
        'driver_id',
        'opened_by_id',
        'closed_by_id',
        'opened_at',
        'closed_at',
        'status',
    ];

    /**
     * @return BelongsTo<User, $this>
     */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'driver_id');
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
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @param  Builder<DriverSession>  $query
     * @return Builder<DriverSession>
     */
    public function scopeOpenForDriver(Builder $query, int $driverUserId): Builder
    {
        return $query
            ->where('driver_id', $driverUserId)
            ->where('status', DriverSessionStatus::Open);
    }

    public static function activeForUserId(int $driverUserId): ?self
    {
        if (array_key_exists($driverUserId, self::$activeSessionByDriverId)) {
            return self::$activeSessionByDriverId[$driverUserId];
        }

        $session = static::query()->openForDriver($driverUserId)->first();
        self::$activeSessionByDriverId[$driverUserId] = $session;

        return $session;
    }

    public static function forgetActiveSessionCacheForDriver(int $driverUserId): void
    {
        unset(self::$activeSessionByDriverId[$driverUserId]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DriverSessionStatus::class,
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }
}

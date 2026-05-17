<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class Fee extends Model
{
    protected $fillable = [
        'price_group_id',
        'key',
        'name',
        'total_amount',
        'driver_base_share',
        'company_base_share',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'driver_base_share' => 'decimal:2',
            'company_base_share' => 'decimal:2',
        ];
    }

    /** @return BelongsTo<PriceGroup, $this> */
    public function priceGroup(): BelongsTo
    {
        return $this->belongsTo(PriceGroup::class);
    }

    protected static function booted(): void
    {
        static::saving(function (Fee $fee): void {
            $total = self::normalizeMoney($fee->total_amount);
            $baseSum = bcadd(
                self::normalizeMoney($fee->driver_base_share),
                self::normalizeMoney($fee->company_base_share),
                2
            );
            if (bccomp($baseSum, $total, 2) !== 0) {
                throw new InvalidArgumentException(
                    'La suma de repartidor y empresa debe coincidir con el importe total.'
                );
            }
        });
    }

    private static function normalizeMoney(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}

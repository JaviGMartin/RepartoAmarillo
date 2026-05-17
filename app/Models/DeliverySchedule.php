<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeliverySchedule extends Model
{
    protected $fillable = [
        'name',
        'description',
    ];

    /**
     * @return HasMany<DeliveryScheduleSlot, $this>
     */
    public function slots(): HasMany
    {
        return $this->hasMany(DeliveryScheduleSlot::class);
    }

    /**
     * @return HasMany<Shop, $this>
     */
    public function shops(): HasMany
    {
        return $this->hasMany(Shop::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeliveryScheduleSlot extends Model
{
    protected $fillable = [
        'delivery_schedule_id',
        'day_of_week',
        'starts_at',
        'ends_at',
        'max_window_minutes',
        'fee_key',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'day_of_week' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<DeliverySchedule, $this>
     */
    public function deliverySchedule(): BelongsTo
    {
        return $this->belongsTo(DeliverySchedule::class);
    }
}

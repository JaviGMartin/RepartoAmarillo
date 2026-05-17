<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OrderPublicCodeSequence extends Model
{
    protected $table = 'order_public_code_sequences';

    protected $fillable = [
        'hub_id',
        'iso_week_year',
        'iso_week',
        'next_serial',
    ];

    /**
     * @return BelongsTo<Hub, $this>
     */
    public function hub(): BelongsTo
    {
        return $this->belongsTo(Hub::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'iso_week_year' => 'integer',
            'iso_week' => 'integer',
            'next_serial' => 'integer',
        ];
    }
}

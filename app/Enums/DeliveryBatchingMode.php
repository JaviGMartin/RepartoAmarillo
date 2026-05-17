<?php

namespace App\Enums;

enum DeliveryBatchingMode: string
{
    case Rolling = 'rolling';
    case ScheduledSlot = 'scheduled_slot';

    public function label(): string
    {
        return match ($this) {
            self::Rolling => 'Por ventana / franja (capacidad o tiempo)',
            self::ScheduledSlot => 'Acumulación hasta el inicio del reparto',
        };
    }
}

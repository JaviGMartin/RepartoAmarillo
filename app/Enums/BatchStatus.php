<?php

namespace App\Enums;

enum BatchStatus: string
{
    case Pending = 'pending';
    case Ready = 'ready';
    case Assigned = 'assigned';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Ready => 'Listo para reparto',
            self::Assigned => 'Asignado',
            self::Completed => 'Completado',
        };
    }
}

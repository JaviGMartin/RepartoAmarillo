<?php

namespace App\Enums;

enum OrderStatus: string
{
    case Pending = 'pending';
    case Assigned = 'assigned';
    case OnRoute = 'on_route';
    case Delivered = 'delivered';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente',
            self::Assigned => 'Asignado',
            self::OnRoute => 'En ruta',
            self::Delivered => 'Entregado',
            self::Cancelled => 'Cancelado',
        };
    }
}

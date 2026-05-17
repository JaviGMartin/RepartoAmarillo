<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case Card = 'card';
    case Paid = 'paid';

    public function label(): string
    {
        return match ($this) {
            self::Cash => 'Efectivo',
            self::Card => 'Tarjeta (datáfono)',
            self::Paid => 'Pagado en tienda',
        };
    }

    /** Texto corto para badges en la app del repartidor */
    public function driverBadgeLabel(): string
    {
        return match ($this) {
            self::Cash => 'EFECTIVO',
            self::Card => 'DATÁFONO',
            self::Paid => 'PAGADO EN TIENDA',
        };
    }
}

<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case ShopStaff = 'shop_staff';
    case Driver = 'driver';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Administrador',
            self::ShopStaff => 'Personal de tienda',
            self::Driver => 'Repartidor',
        };
    }
}

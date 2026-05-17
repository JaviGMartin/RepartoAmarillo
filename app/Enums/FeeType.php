<?php

namespace App\Enums;

enum FeeType: string
{
    case Economico = 'economico';
    case Estandar = 'estandar';
    case Vip = 'vip';

    public function label(): string
    {
        return match ($this) {
            self::Economico => 'Económico',
            self::Estandar => 'Estándar',
            self::Vip => 'VIP',
        };
    }
}

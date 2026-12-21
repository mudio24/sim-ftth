<?php

namespace App\Enums;

enum OdpStatus: string
{
    case Active = 'active';
    case Maintenance = 'maintenance';
    case Inactive = 'inactive';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Maintenance => 'Maintenance',
            self::Inactive => 'Nonaktif',
        };
    }
}

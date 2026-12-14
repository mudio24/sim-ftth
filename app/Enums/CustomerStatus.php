<?php

namespace App\Enums;

enum CustomerStatus: string
{
    case Active = 'active';
    case Isolated = 'isolated';
    case Inactive = 'inactive';
    case Pending = 'pending';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Aktif',
            self::Isolated => 'Terisolir',
            self::Inactive => 'Nonaktif',
            self::Pending => 'Menunggu pemasangan',
        };
    }
}

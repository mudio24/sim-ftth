<?php

namespace App\Enums;

enum OdpPortStatus: string
{
    case Available = 'available';
    case Occupied = 'occupied';
    case Reserved = 'reserved';
    case Damaged = 'damaged';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Tersedia',
            self::Occupied => 'Terpakai',
            self::Reserved => 'Cadangan',
            self::Damaged => 'Rusak',
        };
    }
}

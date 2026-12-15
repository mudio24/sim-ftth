<?php

namespace App\Enums;

enum ImportEntityType: string
{
    case Areas = 'areas';
    case Olts = 'olts';
    case Pons = 'pons';
    case Odps = 'odps';
    case Customers = 'customers';

    public function label(): string
    {
        return match ($this) {
            self::Areas => 'Wilayah',
            self::Olts => 'OLT',
            self::Pons => 'PON',
            self::Odps => 'ODP',
            self::Customers => 'Pelanggan',
        };
    }

    public function singularLabel(): string
    {
        return $this->label();
    }
}

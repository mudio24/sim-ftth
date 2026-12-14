<?php

namespace App\Enums;

enum ConnectionHistoryAction: string
{
    case Installed = 'installed';
    case Moved = 'moved';
    case StatusChanged = 'status_changed';
    case Disconnected = 'disconnected';
    case Reactivated = 'reactivated';

    public function label(): string
    {
        return match ($this) {
            self::Installed => 'Pemasangan baru',
            self::Moved => 'Pindah port/ODP',
            self::StatusChanged => 'Perubahan status',
            self::Disconnected => 'Pemutusan koneksi',
            self::Reactivated => 'Aktivasi kembali',
        };
    }
}

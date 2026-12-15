<?php

namespace App\Enums;

enum ImportBatchStatus: string
{
    case Previewed = 'previewed';
    case Processing = 'processing';
    case Completed = 'completed';
    case CompletedWithErrors = 'completed_with_errors';
    case Failed = 'failed';

    public function label(): string
    {
        return match ($this) {
            self::Previewed => 'Siap Dikonfirmasi',
            self::Processing => 'Sedang Diproses',
            self::Completed => 'Selesai',
            self::CompletedWithErrors => 'Selesai dengan Catatan Error',
            self::Failed => 'Gagal',
        };
    }
}

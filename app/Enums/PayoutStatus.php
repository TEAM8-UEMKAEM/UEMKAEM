<?php

namespace App\Enums;

enum PayoutStatus: string
{
    case PENDING = 'pending';
    case PAID = 'paid';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::PENDING => 'Menunggu Transfer',
            self::PAID => 'Sudah Ditransfer',
            self::REJECTED => 'Ditolak',
        };
    }
}

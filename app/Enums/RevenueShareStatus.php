<?php

namespace App\Enums;

enum RevenueShareStatus: string
{
    case AVAILABLE = 'available';
    case RESERVED = 'reserved';
    case PAID = 'paid';
    case REVERSED = 'reversed';

    public function label(): string
    {
        return match ($this) {
            self::AVAILABLE => 'Tersedia untuk Dicairkan',
            self::RESERVED => 'Dalam Pengajuan Pencairan',
            self::PAID => 'Sudah Dicairkan',
            self::REVERSED => 'Dibatalkan (Refund Penuh)',
        };
    }
}

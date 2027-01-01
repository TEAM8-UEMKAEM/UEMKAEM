<?php

namespace App\Enums;

enum DisputeResolution: string
{
    case FULL_REFUND = 'full_refund';
    case PARTIAL_REFUND = 'partial_refund';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::FULL_REFUND => 'Refund Penuh',
            self::PARTIAL_REFUND => 'Refund Sebagian',
            self::REJECTED => 'Ditolak',
        };
    }
}

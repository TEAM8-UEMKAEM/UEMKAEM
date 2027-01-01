<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PENDING_PAYMENT = 'pending_payment';
    case PAYMENT_UNDER_REVIEW = 'payment_under_review';
    case PAID = 'paid';
    case CONFIRMED = 'confirmed';
    case PROCESSING = 'processing';
    case IN_PRODUCTION = 'in_production';
    case READY_TO_SHIP = 'ready_to_ship';
    case PACKED = 'packed';
    case SHIPPED = 'shipped';
    case IN_TRANSIT = 'in_transit';
    case OUT_FOR_DELIVERY = 'out_for_delivery';
    case DELIVERED = 'delivered';
    case COMPLETED = 'completed';
    case DISPUTED = 'disputed';
    case PARTIALLY_REFUNDED = 'partially_refunded';
    case REFUNDED = 'refunded';
    case CANCELLED = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::PENDING_PAYMENT => 'Menunggu Pembayaran',
            self::PAYMENT_UNDER_REVIEW => 'Verifikasi Pembayaran',
            self::PAID => 'Dibayar',
            self::CONFIRMED => 'Dikonfirmasi Artisan',
            self::PROCESSING => 'Diproses',
            self::IN_PRODUCTION => 'Dalam Produksi',
            self::READY_TO_SHIP => 'Siap Dijemput Kurir',
            self::PACKED => 'Dikemas',
            self::SHIPPED => 'Dikirim',
            self::IN_TRANSIT => 'Dalam Perjalanan',
            self::OUT_FOR_DELIVERY => 'Menuju Alamat Pembeli',
            self::DELIVERED => 'Tiba di Tujuan',
            self::COMPLETED => 'Selesai',
            self::DISPUTED => 'Dalam Sengketa',
            self::PARTIALLY_REFUNDED => 'Refund Sebagian',
            self::REFUNDED => 'Refund Penuh',
            self::CANCELLED => 'Dibatalkan',
        };
    }
}


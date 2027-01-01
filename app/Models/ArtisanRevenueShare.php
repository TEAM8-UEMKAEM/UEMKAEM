<?php

namespace App\Models;

use App\Enums\RevenueShareStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArtisanRevenueShare extends Model
{
    protected $fillable = [
        'order_id',
        'artisan_id',
        'payout_id',
        'gross_amount',
        'refund_adjustment',
        'platform_fee_percent',
        'platform_fee_amount',
        'net_artisan_amount',
        'status',
        'calculated_at',
    ];

    protected $casts = [
        'gross_amount' => 'integer',
        'refund_adjustment' => 'integer',
        'platform_fee_percent' => 'float',
        'platform_fee_amount' => 'integer',
        'net_artisan_amount' => 'integer',
        'status' => RevenueShareStatus::class,
        'calculated_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(Artisan::class);
    }

    public function payout(): BelongsTo
    {
        return $this->belongsTo(ArtisanPayout::class, 'payout_id');
    }

    public function getAdjustedGrossAttribute(): int
    {
        return max(0, $this->gross_amount - $this->refund_adjustment);
    }
}

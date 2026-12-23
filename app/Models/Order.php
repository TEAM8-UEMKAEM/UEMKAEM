<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Services\RevenueShareService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Order extends Model
{
    protected $fillable = [
        'user_id',
        'artisan_id',
        'product_id',
        'total_amount',
        'refunded_amount',
        'status',
        'completed_at',
    ];

    protected $casts = [
        'status' => OrderStatus::class,
        'total_amount' => 'float',
        'refunded_amount' => 'float',
        'completed_at' => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (Order $order) {
            if ($order->status === OrderStatus::COMPLETED && $order->completed_at === null) {
                $order->completed_at = now();
            }
        });

        static::saved(function (Order $order) {
            if (in_array($order->status, [
                OrderStatus::COMPLETED,
                OrderStatus::PARTIALLY_REFUNDED,
                OrderStatus::REFUNDED,
            ], true)) {
                app(RevenueShareService::class)->calculateForOrder($order);
            }
        });
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(Artisan::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest();
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function revenueShares(): HasMany
    {
        return $this->hasMany(ArtisanRevenueShare::class);
    }

    public function disputes(): HasMany
    {
        return $this->hasMany(Dispute::class)->latest();
    }

    public function latestDispute(): HasOne
    {
        return $this->hasOne(Dispute::class)->latestOfMany();
    }

    public function hasActiveDispute(): bool
    {
        return $this->disputes()
            ->whereIn('status', Dispute::ACTIVE_STATUSES)
            ->exists();
    }
}


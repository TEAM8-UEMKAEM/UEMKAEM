<?php

namespace App\Models;

use App\Enums\PayoutStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ArtisanPayout extends Model
{
    protected $fillable = [
        'artisan_id',
        'amount',
        'status',
        'bank_name',
        'bank_account_number',
        'bank_account_holder',
        'transfer_reference',
        'transfer_date',
        'transfer_proof_path',
        'notes',
        'rejection_reason',
        'processed_by',
        'processed_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'status' => PayoutStatus::class,
        'transfer_date' => 'date',
        'processed_at' => 'datetime',
    ];

    public function artisan(): BelongsTo
    {
        return $this->belongsTo(Artisan::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function revenueShares(): HasMany
    {
        return $this->hasMany(ArtisanRevenueShare::class, 'payout_id');
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShippingRate extends Model
{
    protected $fillable = [
        'origin_region_id',
        'destination_region_id',
        'base_weight_grams',
        'base_cost',
        'additional_cost_per_kg',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'base_weight_grams' => 'integer',
        'base_cost' => 'integer',
        'additional_cost_per_kg' => 'integer',
    ];

    public function originRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'origin_region_id');
    }

    public function destinationRegion(): BelongsTo
    {
        return $this->belongsTo(Region::class, 'destination_region_id');
    }
}

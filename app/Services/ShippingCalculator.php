<?php

namespace App\Services;

use App\Models\ShippingRate;
use Illuminate\Validation\ValidationException;

class ShippingCalculator
{
    public function calculate(
        int $originRegionId,
        int $destinationRegionId,
        int $totalWeightGrams
    ): int {
        if ($totalWeightGrams <= 0) {
            throw ValidationException::withMessages([
                'shipping' => 'Berat produk harus lebih dari 0 gram.',
            ]);
        }

        $rate = ShippingRate::query()
            ->where('origin_region_id', $originRegionId)
            ->where('destination_region_id', $destinationRegionId)
            ->where('is_active', true)
            ->first();

        if (! $rate) {
            throw ValidationException::withMessages([
                'shipping' => 'Tarif pengiriman untuk wilayah asal dan tujuan belum tersedia.',
            ]);
        }

        $additionalWeight = max(
            0,
            $totalWeightGrams - $rate->base_weight_grams
        );

        $additionalKg = (int) ceil($additionalWeight / 1000);

        return (int) $rate->base_cost
            + ($additionalKg * (int) $rate->additional_cost_per_kg);
    }
}
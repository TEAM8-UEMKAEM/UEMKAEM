<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PayoutStatus;
use App\Enums\RevenueShareStatus;
use App\Models\ArtisanRevenueShare;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * PBI #40 — Perhitungan otomatis bagi hasil artisan pada pesanan selesai.
 *
 * Rumus transparan per artisan pada satu pesanan:
 *   harga_bersih      = max(0, harga_produk_bruto - penyesuaian_refund)
 *   biaya_platform    = round(harga_bersih * tarif_fee_platform / 100)
 *   hak_bersih_artisan = harga_bersih - biaya_platform
 */
class RevenueShareService
{
    public const PLATFORM_FEE_KEY = 'platform_fee_percent';
    public const DEFAULT_PLATFORM_FEE_PERCENT = 10.0;

    /**
     * Tentukan persentase biaya platform (0–100%).
     * Prioritas: override item -> pengaturan global admin -> (100 - fair_trade_percent produk) -> default 10%.
     */
    public function resolvePlatformFeePercent(?OrderItem $item = null, ?Product $product = null): float
    {
        if ($item && $item->platform_fee_percent !== null) {
            return $this->clampPercent((float) $item->platform_fee_percent);
        }

        $configured = \App\Models\Setting::getValue(self::PLATFORM_FEE_KEY);
        if ($configured !== null && is_numeric($configured)) {
            return $this->clampPercent((float) $configured);
        }

        $targetProduct = $product ?? $item?->product;
        if ($targetProduct && $targetProduct->fair_trade_percent !== null) {
            return $this->clampPercent(100.0 - (float) $targetProduct->fair_trade_percent);
        }

        return self::DEFAULT_PLATFORM_FEE_PERCENT;
    }

    /**
     * Tandai pesanan berstatus dibayar menjadi selesai; perhitungan bagi hasil berjalan otomatis.
     *
     * @return Collection<int, ArtisanRevenueShare>
     */
    public function completeOrder(Order $order): Collection
    {
        if (! in_array($order->status, [OrderStatus::PAID, OrderStatus::DELIVERED, OrderStatus::COMPLETED], true)) {
            throw ValidationException::withMessages([
                'order' => 'Hanya pesanan yang sudah dibayar atau tiba di tujuan yang dapat diselesaikan.',
            ]);
        }

        if ($order->hasActiveDispute()) {
            throw ValidationException::withMessages([
                'order' => 'Pesanan sedang dalam sengketa aktif dan belum dapat diselesaikan.',
            ]);
        }

        return DB::transaction(function () use ($order) {
            if ($order->status !== OrderStatus::COMPLETED) {
                $old = ['status' => $order->status->value];
                $order->update([
                    'status' => OrderStatus::COMPLETED,
                    'completed_at' => $order->completed_at ?? now(),
                ]);
                AuditLogger::record($order, 'completed', $old, ['status' => OrderStatus::COMPLETED->value]);
            }

            return $order->revenueShares()->with('artisan')->get();
        });
    }

    /**
     * Hitung (atau hitung ulang) bagi hasil tiap artisan pada satu pesanan.
     * Idempoten: aman dipanggil berulang kali saat pesanan selesai atau saat refund parsial/penuh diterapkan.
     *
     * @return Collection<int, ArtisanRevenueShare>
     */
    public function calculateForOrder(Order $order): Collection
    {
        if (! Schema::hasTable('artisan_revenue_shares')) {
            return collect();
        }

        $eligible = in_array($order->status, [
            OrderStatus::COMPLETED,
            OrderStatus::PARTIALLY_REFUNDED,
            OrderStatus::REFUNDED,
        ], true);

        if (! $eligible) {
            return collect();
        }

        // Untuk pesanan REFUNDED yang belum pernah selesai & belum punya catatan bagi hasil,
        // hanya catat/update jika pernah selesai atau memang sudah ada baris bagi hasil.
        if (
            $order->status === OrderStatus::REFUNDED
            && $order->completed_at === null
            && ! $order->revenueShares()->exists()
        ) {
            return collect();
        }

        $order->loadMissing(['items.product', 'product']);

        $artisanBuckets = $this->buildArtisanBuckets($order);
        if (empty($artisanBuckets)) {
            return collect();
        }

        $totalGross = array_sum(array_column($artisanBuckets, 'gross_amount'));
        if ($totalGross <= 0) {
            return collect();
        }

        $totalRefund = $order->status === OrderStatus::REFUNDED
            ? $totalGross
            : min($totalGross, max(0, (int) round((float) ($order->refunded_amount ?? 0))));

        $refundAllocations = $this->allocateProportionalRefund($artisanBuckets, $totalGross, $totalRefund);

        return DB::transaction(function () use ($order, $artisanBuckets, $refundAllocations) {
            $shares = collect();

            foreach ($artisanBuckets as $artisanId => $bucket) {
                $gross = $bucket['gross_amount'];
                $refundAdj = $refundAllocations[$artisanId] ?? 0;
                $adjustedGross = max(0, $gross - $refundAdj);
                $feePercent = $bucket['platform_fee_percent'];
                $feeAmount = (int) round($adjustedGross * ($feePercent / 100));
                $netAmount = max(0, $adjustedGross - $feeAmount);

                $existing = ArtisanRevenueShare::where('order_id', $order->id)
                    ->where('artisan_id', $artisanId)
                    ->first();

                // Jangan menimpa histori pencairan yang sudah dibayarkan secara diam-diam.
                if ($existing && $existing->status === RevenueShareStatus::PAID) {
                    $shares->push($existing);
                    continue;
                }

                $targetStatus = $adjustedGross === 0
                    ? RevenueShareStatus::REVERSED
                    : ($existing && $existing->status === RevenueShareStatus::RESERVED
                        ? RevenueShareStatus::RESERVED
                        : RevenueShareStatus::AVAILABLE);

                $payload = [
                    'gross_amount' => $gross,
                    'refund_adjustment' => $refundAdj,
                    'platform_fee_percent' => round($feePercent, 2),
                    'platform_fee_amount' => $feeAmount,
                    'net_artisan_amount' => $netAmount,
                    'status' => $targetStatus,
                    'calculated_at' => now(),
                ];

                if (! $existing) {
                    $share = ArtisanRevenueShare::create(array_merge([
                        'order_id' => $order->id,
                        'artisan_id' => $artisanId,
                    ], $payload));

                    AuditLogger::record($share, 'calculated', null, [
                        'order_id' => $order->id,
                        'artisan_id' => $artisanId,
                        'gross_amount' => $gross,
                        'refund_adjustment' => $refundAdj,
                        'platform_fee_percent' => round($feePercent, 2),
                        'platform_fee_amount' => $feeAmount,
                        'net_artisan_amount' => $netAmount,
                        'status' => $targetStatus->value,
                    ]);
                } else {
                    $old = [
                        'gross_amount' => $existing->gross_amount,
                        'refund_adjustment' => $existing->refund_adjustment,
                        'platform_fee_percent' => $existing->platform_fee_percent,
                        'platform_fee_amount' => $existing->platform_fee_amount,
                        'net_artisan_amount' => $existing->net_artisan_amount,
                        'status' => $existing->status->value,
                    ];

                    if ($targetStatus === RevenueShareStatus::REVERSED && $existing->payout_id) {
                        $payload['payout_id'] = null;
                    }

                    $existing->update($payload);
                    $share = $existing->fresh();

                    // Jika bagi hasil terhubung dengan pengajuan pencairan yang masih PENDING, sinkronkan nominalnya.
                    if ($share->payout_id && $share->payout && $share->payout->status === PayoutStatus::PENDING) {
                        $newPayoutTotal = (int) $share->payout->revenueShares()->sum('net_artisan_amount');
                        $share->payout->update(['amount' => $newPayoutTotal]);
                    }

                    $new = [
                        'gross_amount' => $share->gross_amount,
                        'refund_adjustment' => $share->refund_adjustment,
                        'platform_fee_percent' => $share->platform_fee_percent,
                        'platform_fee_amount' => $share->platform_fee_amount,
                        'net_artisan_amount' => $share->net_artisan_amount,
                        'status' => $share->status->value,
                    ];

                    [$diffOld, $diffNew] = AuditLogger::diff($old, $new);
                    if (! empty($diffNew)) {
                        AuditLogger::record($share, 'updated', $diffOld, $diffNew);
                    }
                }

                $shares->push($share);
            }

            return $shares;
        });
    }

    /**
     * @return array<int, array{gross_amount: int, platform_fee_percent: float}>
     */
    private function buildArtisanBuckets(Order $order): array
    {
        $buckets = [];

        if ($order->items->isNotEmpty()) {
            foreach ($order->items as $item) {
                if (! $item->artisan_id) {
                    continue;
                }
                $subtotal = (int) ($item->subtotal ?: ($item->unit_price * $item->quantity));
                $feePct = $this->resolvePlatformFeePercent($item, $item->product);

                if (! isset($buckets[$item->artisan_id])) {
                    $buckets[$item->artisan_id] = [
                        'gross_amount' => 0,
                        'weighted_fee_sum' => 0.0,
                    ];
                }

                $buckets[$item->artisan_id]['gross_amount'] += $subtotal;
                $buckets[$item->artisan_id]['weighted_fee_sum'] += $subtotal * $feePct;
            }

            foreach ($buckets as $artisanId => $data) {
                $gross = $data['gross_amount'];
                $buckets[$artisanId] = [
                    'gross_amount' => $gross,
                    'platform_fee_percent' => $gross > 0
                        ? round($data['weighted_fee_sum'] / $gross, 2)
                        : self::DEFAULT_PLATFORM_FEE_PERCENT,
                ];
            }

            return $buckets;
        }

        if ($order->artisan_id) {
            $buckets[$order->artisan_id] = [
                'gross_amount' => (int) round((float) $order->total_amount),
                'platform_fee_percent' => $this->resolvePlatformFeePercent(null, $order->product),
            ];
        }

        return $buckets;
    }

    /**
     * Alokasikan refund secara proporsional terhadap kontribusi bruto masing-masing artisan,
     * dengan sisa pembulatan pada artisan terakhir agar total tepat sama dengan $totalRefund.
     *
     * @param  array<int, array{gross_amount: int, platform_fee_percent: float}>  $buckets
     * @return array<int, int>
     */
    private function allocateProportionalRefund(array $buckets, int $totalGross, int $totalRefund): array
    {
        $allocations = [];
        $artisanIds = array_keys($buckets);
        $lastIndex = count($artisanIds) - 1;
        $allocatedSoFar = 0;

        foreach ($artisanIds as $idx => $artisanId) {
            if ($totalRefund <= 0) {
                $allocations[$artisanId] = 0;
                continue;
            }

            if ($idx === $lastIndex) {
                $alloc = min($buckets[$artisanId]['gross_amount'], max(0, $totalRefund - $allocatedSoFar));
            } else {
                $ratio = $buckets[$artisanId]['gross_amount'] / $totalGross;
                $alloc = min($buckets[$artisanId]['gross_amount'], (int) round($totalRefund * $ratio));
            }

            $allocations[$artisanId] = $alloc;
            $allocatedSoFar += $alloc;
        }

        return $allocations;
    }

    private function clampPercent(float $percent): float
    {
        return round(max(0.0, min(100.0, $percent)), 2);
    }
}

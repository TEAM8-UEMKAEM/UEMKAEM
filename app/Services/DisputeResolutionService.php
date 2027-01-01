<?php

namespace App\Services;

use App\Enums\DisputeResolution;
use App\Enums\OrderStatus;
use App\Models\Dispute;
use App\Models\User;
use App\Notifications\DisputeResolvedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * PBI #42 — Penanganan & penyelesaian sengketa pembeli oleh admin
 * (refund penuh, refund sebagian, atau penolakan) yang terintegrasi penuh dengan
 * skema tabel `disputes` PBI #28 (PR #8) dan perhitungan bagi hasil artisan PBI #40.
 */
class DisputeResolutionService
{
    public function __construct(private RevenueShareService $revenueShareService) {}

    /**
     * Tandai sengketa sedang ditinjau oleh admin (`pending_review` -> `open`).
     */
    public function markUnderReview(Dispute $dispute): Dispute
    {
        if ($dispute->isResolved()) {
            throw ValidationException::withMessages([
                'status' => 'Sengketa sudah diselesaikan dan tidak dapat diubah statusnya.',
            ]);
        }

        if (strtolower((string) $dispute->status) === Dispute::STATUS_OPEN) {
            return $dispute;
        }

        return DB::transaction(function () use ($dispute) {
            $old = ['status' => (string) $dispute->status];
            $dispute->update(['status' => Dispute::STATUS_OPEN]);
            AuditLogger::record($dispute, 'updated', $old, [
                'ticket_code' => $dispute->ticket_code,
                'status' => Dispute::STATUS_OPEN,
            ]);

            return $dispute->fresh();
        });
    }

    /**
     * Admin menyelesaikan sengketa melalui refund penuh, refund sebagian, atau penolakan.
     */
    public function resolve(
        Dispute $dispute,
        DisputeResolution $resolution,
        ?int $refundAmount,
        string $notes,
        User $admin
    ): Dispute {
        if ($dispute->isResolved()) {
            throw ValidationException::withMessages([
                'status' => 'Sengketa ini sudah diselesaikan sebelumnya.',
            ]);
        }

        $order = $dispute->order()->firstOrFail();
        $orderTotal = (int) round((float) $order->total_amount);

        $finalRefund = match ($resolution) {
            DisputeResolution::FULL_REFUND => $orderTotal,
            DisputeResolution::REJECTED => 0,
            DisputeResolution::PARTIAL_REFUND => $this->validatePartialRefund($refundAmount, $orderTotal),
        };

        $targetDisputeStatus = match ($resolution) {
            DisputeResolution::FULL_REFUND => Dispute::STATUS_FULL_REFUND,
            DisputeResolution::PARTIAL_REFUND => Dispute::STATUS_PARTIAL_REFUND,
            DisputeResolution::REJECTED => Dispute::STATUS_REJECTED,
        };

        return DB::transaction(function () use ($dispute, $order, $resolution, $targetDisputeStatus, $finalRefund, $notes, $admin) {
            $old = [
                'status' => (string) $dispute->status,
                'refund_amount' => $dispute->refund_amount !== null ? (float) $dispute->refund_amount : null,
                'resolution_note' => $dispute->resolution_note,
            ];

            $dispute->update([
                'status' => $targetDisputeStatus,
                'refund_amount' => $finalRefund,
                'resolution_note' => trim($notes),
                'resolved_by' => $admin->id,
                'resolved_at' => now(),
            ]);

            $previousOrderStatus = $order->status instanceof OrderStatus
                ? $order->status->value
                : (string) $order->status;

            $targetOrderStatus = match ($resolution) {
                DisputeResolution::FULL_REFUND => OrderStatus::REFUNDED,
                DisputeResolution::PARTIAL_REFUND => OrderStatus::PARTIALLY_REFUNDED,
                DisputeResolution::REJECTED => $order->completed_at !== null
                    ? OrderStatus::COMPLETED
                    : ($order->status === OrderStatus::DISPUTED ? OrderStatus::PAID : $order->status),
            };

            $order->update([
                'status' => $targetOrderStatus,
                'refunded_amount' => $finalRefund,
            ]);

            // Pastikan bagi hasil artisan disesuaikan secara otomatis setelah resolusi sengketa (PBI #40).
            $this->revenueShareService->calculateForOrder($order->fresh());

            // Catat ke `order_status_histories` (PBI #34) bila tabel sudah tersedia.
            $this->recordStatusHistory(
                orderId: (int) $order->id,
                fromStatus: $previousOrderStatus,
                toStatus: $targetOrderStatus->value,
                admin: $admin,
                note: "Admin memutuskan sengketa #{$dispute->ticket_code}: {$resolution->label()}."
            );

            AuditLogger::record($dispute, 'resolved', $old, [
                'ticket_code' => $dispute->ticket_code,
                'order_id' => $order->id,
                'status' => $targetDisputeStatus,
                'refund_amount' => $finalRefund,
                'resolution_note' => $dispute->resolution_note,
            ]);

            $dispute->loadMissing('user');
            if ($dispute->user) {
                $dispute->user->notify(new DisputeResolvedNotification($dispute));
            }

            return $dispute->fresh(['order.revenueShares.artisan', 'user', 'resolver']);
        });
    }

    private function validatePartialRefund(?int $refundAmount, int $orderTotal): int
    {
        if ($refundAmount === null || $refundAmount < 1) {
            throw ValidationException::withMessages([
                'refund_amount' => 'Nominal refund sebagian wajib diisi dan lebih besar dari Rp 0.',
            ]);
        }

        if ($refundAmount >= $orderTotal) {
            throw ValidationException::withMessages([
                'refund_amount' => 'Nominal refund sebagian harus lebih kecil dari total pesanan (Rp '
                    . number_format($orderTotal, 0, ',', '.') . '). Gunakan Refund Penuh untuk mengembalikan seluruh nilai.',
            ]);
        }

        return $refundAmount;
    }

    private function recordStatusHistory(int $orderId, string $fromStatus, string $toStatus, User $admin, string $note): void
    {
        if (! Schema::hasTable('order_status_histories')) {
            return;
        }

        $columns = Schema::getColumnListing('order_status_histories');
        $now = now();
        $payload = [];

        if (in_array('order_id', $columns, true)) {
            $payload['order_id'] = $orderId;
        }
        if (in_array('from_status', $columns, true)) {
            $payload['from_status'] = $fromStatus;
        } elseif (in_array('previous_status', $columns, true)) {
            $payload['previous_status'] = $fromStatus;
        }
        if (in_array('status', $columns, true)) {
            $payload['status'] = $toStatus;
        } elseif (in_array('to_status', $columns, true)) {
            $payload['to_status'] = $toStatus;
        }
        if (in_array('changed_by', $columns, true)) {
            $payload['changed_by'] = $admin->id;
        } elseif (in_array('actor_id', $columns, true)) {
            $payload['actor_id'] = $admin->id;
        } elseif (in_array('user_id', $columns, true)) {
            $payload['user_id'] = $admin->id;
        }
        if (in_array('actor_role', $columns, true)) {
            $payload['actor_role'] = 'admin';
        } elseif (in_array('actor_type', $columns, true)) {
            $payload['actor_type'] = 'admin';
        }
        if (in_array('actor_name', $columns, true)) {
            $payload['actor_name'] = (string) $admin->name;
        }
        if (in_array('note', $columns, true)) {
            $payload['note'] = $note;
        } elseif (in_array('notes', $columns, true)) {
            $payload['notes'] = $note;
        } elseif (in_array('description', $columns, true)) {
            $payload['description'] = $note;
        }
        if (in_array('created_at', $columns, true)) {
            $payload['created_at'] = $now;
        }
        if (in_array('updated_at', $columns, true)) {
            $payload['updated_at'] = $now;
        }

        if (! empty($payload)) {
            DB::table('order_status_histories')->insert($payload);
        }
    }
}

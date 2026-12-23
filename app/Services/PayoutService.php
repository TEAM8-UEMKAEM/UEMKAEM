<?php

namespace App\Services;

use App\Enums\PayoutStatus;
use App\Enums\RevenueShareStatus;
use App\Models\Artisan;
use App\Models\ArtisanPayout;
use App\Models\ArtisanRevenueShare;
use App\Models\Dispute;
use App\Models\User;
use App\Notifications\PayoutProcessedNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * PBI #41 — Pengajuan pencairan dana artisan, pencatatan detail transfer bank, dan unggah bukti transfer.
 */
class PayoutService
{
    /**
     * Buat pengajuan pencairan dana berdasarkan saldo bagi hasil yang tersedia.
     *
     * @param  array{bank_name: string, bank_account_number: string, bank_account_holder: string, notes?: ?string}  $bankData
     * @param  array<int, int>|null  $shareIds
     */
    public function createRequest(Artisan $artisan, array $bankData, ?array $shareIds = null): ArtisanPayout
    {
        return DB::transaction(function () use ($artisan, $bankData, $shareIds) {
            $query = ArtisanRevenueShare::query()
                ->where('artisan_id', $artisan->id)
                ->where('status', RevenueShareStatus::AVAILABLE->value)
                ->where('net_artisan_amount', '>', 0)
                ->whereHas('order', function ($q) {
                    $q->whereDoesntHave('disputes', function ($dq) {
                        $dq->whereIn('status', Dispute::ACTIVE_STATUSES);
                    });
                });

            if ($shareIds !== null && count($shareIds) > 0) {
                $query->whereIn('id', $shareIds);
            }

            $shares = $query->lockForUpdate()->get();

            if ($shares->isEmpty()) {
                throw ValidationException::withMessages([
                    'artisan_id' => 'Tidak ada saldo bagi hasil yang tersedia untuk dicairkan (atau pesanan masih dalam sengketa aktif).',
                ]);
            }

            $amount = (int) $shares->sum('net_artisan_amount');
            if ($amount <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'Nominal pencairan harus lebih besar dari Rp 0.',
                ]);
            }

            $payout = ArtisanPayout::create([
                'artisan_id' => $artisan->id,
                'amount' => $amount,
                'status' => PayoutStatus::PENDING,
                'bank_name' => trim($bankData['bank_name']),
                'bank_account_number' => trim($bankData['bank_account_number']),
                'bank_account_holder' => trim($bankData['bank_account_holder']),
                'notes' => isset($bankData['notes']) ? trim((string) $bankData['notes']) : null,
            ]);

            ArtisanRevenueShare::whereIn('id', $shares->pluck('id'))->update([
                'payout_id' => $payout->id,
                'status' => RevenueShareStatus::RESERVED->value,
            ]);

            AuditLogger::record($payout, 'created', null, [
                'artisan_id' => $artisan->id,
                'amount' => $amount,
                'bank_name' => $payout->bank_name,
                'bank_account_number' => $payout->bank_account_number,
                'bank_account_holder' => $payout->bank_account_holder,
                'status' => PayoutStatus::PENDING->value,
            ]);

            return $payout->load(['artisan', 'revenueShares']);
        });
    }

    /**
     * Admin mencatat detail transfer bank & mengunggah bukti transfer untuk mencairkan pengajuan payout.
     *
     * @param  array{bank_name: string, bank_account_number: string, bank_account_holder: string, transfer_reference: string, transfer_date: string, notes?: ?string}  $data
     */
    public function recordTransfer(ArtisanPayout $payout, array $data, UploadedFile $proofFile, User $admin): ArtisanPayout
    {
        if ($payout->status !== PayoutStatus::PENDING) {
            throw ValidationException::withMessages([
                'status' => 'Pengajuan pencairan ini sudah diproses sebelumnya dan tidak dapat diubah lagi.',
            ]);
        }

        $hasActiveDispute = $payout->revenueShares()
            ->whereHas('order.disputes', function ($q) {
                $q->whereIn('status', Dispute::ACTIVE_STATUSES);
            })
            ->exists();

        if ($hasActiveDispute) {
            throw ValidationException::withMessages([
                'status' => 'Pencairan ditahan karena terdapat pesanan terkait yang masih memiliki sengketa aktif.',
            ]);
        }

        $proofPath = $proofFile->store('payout_proofs', 'public');

        return DB::transaction(function () use ($payout, $data, $proofPath, $admin) {
            $old = [
                'status' => $payout->status->value,
                'bank_name' => $payout->bank_name,
                'bank_account_number' => $payout->bank_account_number,
                'bank_account_holder' => $payout->bank_account_holder,
                'transfer_reference' => $payout->transfer_reference,
                'transfer_date' => $payout->transfer_date?->toDateString(),
                'transfer_proof_path' => $payout->transfer_proof_path,
            ];

            $payout->update([
                'bank_name' => trim($data['bank_name']),
                'bank_account_number' => trim($data['bank_account_number']),
                'bank_account_holder' => trim($data['bank_account_holder']),
                'transfer_reference' => trim($data['transfer_reference']),
                'transfer_date' => $data['transfer_date'],
                'transfer_proof_path' => $proofPath,
                'notes' => array_key_exists('notes', $data) ? trim((string) $data['notes']) : $payout->notes,
                'status' => PayoutStatus::PAID,
                'processed_by' => $admin->id,
                'processed_at' => now(),
            ]);

            $payout->revenueShares()->update([
                'status' => RevenueShareStatus::PAID->value,
            ]);

            AuditLogger::record($payout, 'disbursed', $old, [
                'status' => PayoutStatus::PAID->value,
                'amount' => $payout->amount,
                'bank_name' => $payout->bank_name,
                'bank_account_number' => $payout->bank_account_number,
                'bank_account_holder' => $payout->bank_account_holder,
                'transfer_reference' => $payout->transfer_reference,
                'transfer_date' => $payout->transfer_date?->toDateString(),
                'transfer_proof_path' => $payout->transfer_proof_path,
            ]);

            $payout->loadMissing('artisan.user');
            if ($payout->artisan?->user) {
                $payout->artisan->user->notify(new PayoutProcessedNotification($payout));
            }

            return $payout->fresh(['artisan', 'processor', 'revenueShares.order']);
        });
    }

    /**
     * Admin menolak pengajuan pencairan dan mengembalikan saldo bagi hasil ke status tersedia.
     */
    public function reject(ArtisanPayout $payout, string $reason, User $admin): ArtisanPayout
    {
        if ($payout->status !== PayoutStatus::PENDING) {
            throw ValidationException::withMessages([
                'status' => 'Hanya pengajuan berstatus menunggu transfer yang dapat ditolak.',
            ]);
        }

        return DB::transaction(function () use ($payout, $reason, $admin) {
            $old = ['status' => $payout->status->value, 'rejection_reason' => $payout->rejection_reason];

            $payout->update([
                'status' => PayoutStatus::REJECTED,
                'rejection_reason' => trim($reason),
                'processed_by' => $admin->id,
                'processed_at' => now(),
            ]);

            foreach ($payout->revenueShares()->get() as $share) {
                $share->update([
                    'payout_id' => null,
                    'status' => $share->net_artisan_amount > 0
                        ? RevenueShareStatus::AVAILABLE
                        : RevenueShareStatus::REVERSED,
                ]);
            }

            AuditLogger::record($payout, 'rejected', $old, [
                'status' => PayoutStatus::REJECTED->value,
                'rejection_reason' => $payout->rejection_reason,
            ]);

            $payout->loadMissing('artisan.user');
            if ($payout->artisan?->user) {
                $payout->artisan->user->notify(new PayoutProcessedNotification($payout));
            }

            return $payout->fresh(['artisan', 'processor']);
        });
    }
}

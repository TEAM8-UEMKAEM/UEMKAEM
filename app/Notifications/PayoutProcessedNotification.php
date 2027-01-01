<?php

namespace App\Notifications;

use App\Enums\PayoutStatus;
use App\Models\ArtisanPayout;
use Illuminate\Notifications\Notification;

class PayoutProcessedNotification extends Notification
{
    public function __construct(public ArtisanPayout $payout) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $amount = 'Rp ' . number_format($this->payout->amount, 0, ',', '.');

        return [
            'payout_id' => $this->payout->id,
            'status' => $this->payout->status->value,
            'amount' => $this->payout->amount,
            'transfer_reference' => $this->payout->transfer_reference,
            'message' => $this->payout->status === PayoutStatus::PAID
                ? "Pencairan dana #{$this->payout->id} sebesar {$amount} telah ditransfer (Ref: {$this->payout->transfer_reference})."
                : "Pengajuan pencairan dana #{$this->payout->id} sebesar {$amount} ditolak: {$this->payout->rejection_reason}",
        ];
    }
}

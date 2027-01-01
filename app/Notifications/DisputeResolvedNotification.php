<?php

namespace App\Notifications;

use App\Models\Dispute;
use Illuminate\Notifications\Notification;

class DisputeResolvedNotification extends Notification
{
    public function __construct(public Dispute $dispute) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        $resolutionLabel = $this->dispute->status_label;
        $refundAmount = (int) round((float) ($this->dispute->refund_amount ?? 0));
        $refundText = $refundAmount > 0
            ? ' (Refund: Rp ' . number_format($refundAmount, 0, ',', '.') . ')'
            : '';

        return [
            'dispute_id' => $this->dispute->id,
            'ticket_code' => $this->dispute->ticket_code,
            'order_id' => $this->dispute->order_id,
            'status' => (string) $this->dispute->status,
            'refund_amount' => $refundAmount,
            'message' => "Sengketa {$this->dispute->ticket_code} untuk Pesanan #{$this->dispute->order_id} telah diputuskan: {$resolutionLabel}{$refundText}. Catatan: {$this->dispute->resolution_note}",
        ];
    }
}

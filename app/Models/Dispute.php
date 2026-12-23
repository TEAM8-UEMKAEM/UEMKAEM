<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Dispute extends Model
{
    use HasFactory;

    public const STATUS_PENDING_REVIEW = 'pending_review';
    public const STATUS_OPEN = 'open';
    public const STATUS_FULL_REFUND = 'full_refund';
    public const STATUS_PARTIAL_REFUND = 'partial_refund';
    public const STATUS_REJECTED = 'rejected';

    public const ACTIVE_STATUSES = [
        self::STATUS_PENDING_REVIEW,
        self::STATUS_OPEN,
    ];

    public const REASON_LABELS = [
        'damaged_item' => 'Barang Rusak / Cacat',
        'not_as_described' => 'Tidak Sesuai Deskripsi',
        'missing_item' => 'Jumlah Item Kurang',
        'damaged_packaging' => 'Kemasan Rusak Parah Saat Pengiriman',
        'other' => 'Kendala Lainnya',
    ];

    protected $fillable = [
        'ticket_code',
        'order_id',
        'user_id',
        'reason',
        'description',
        'evidence_path',
        'evidence_paths',
        'status',
        'resolution_note',
        'refund_amount',
        'resolved_by',
        'resolved_at',
    ];

    protected function casts(): array
    {
        return [
            'evidence_paths' => 'array',
            'refund_amount' => 'decimal:2',
            'resolved_at' => 'datetime',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function buyer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function resolver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'resolved_by');
    }

    public function isActive(): bool
    {
        return in_array(strtolower((string) $this->status), self::ACTIVE_STATUSES, true);
    }

    public function isResolved(): bool
    {
        return ! $this->isActive();
    }

    /**
     * Normalisasi daftar bukti pendukung dari kolom JSON `evidence_paths` atau `evidence_path`.
     *
     * @return list<array{path: string, original_name: string, mime_type: ?string, size: ?int}>
     */
    public function evidenceEntries(): array
    {
        $entries = [];
        $raw = $this->evidence_paths;

        if (is_array($raw) && ! empty($raw)) {
            foreach ($raw as $item) {
                if (is_string($item) && $item !== '') {
                    $entries[] = [
                        'path' => $item,
                        'original_name' => basename($item),
                        'mime_type' => null,
                        'size' => null,
                    ];
                } elseif (is_array($item) && ! empty($item['path'])) {
                    $entries[] = [
                        'path' => (string) $item['path'],
                        'original_name' => (string) ($item['original_name'] ?? basename((string) $item['path'])),
                        'mime_type' => isset($item['mime_type']) ? (string) $item['mime_type'] : null,
                        'size' => isset($item['size']) ? (int) $item['size'] : null,
                    ];
                }
            }
        } elseif (! empty($this->evidence_path)) {
            $entries[] = [
                'path' => (string) $this->evidence_path,
                'original_name' => basename((string) $this->evidence_path),
                'mime_type' => null,
                'size' => null,
            ];
        }

        return $entries;
    }

    public function getReasonLabelAttribute(): string
    {
        return self::REASON_LABELS[$this->reason] ?? ucwords(str_replace('_', ' ', (string) $this->reason));
    }

    public function getStatusLabelAttribute(): string
    {
        return match (strtolower((string) $this->status)) {
            self::STATUS_FULL_REFUND => 'Full Refund',
            self::STATUS_PARTIAL_REFUND => 'Partial Refund',
            self::STATUS_REJECTED => 'Ditolak',
            self::STATUS_OPEN => 'Sedang Ditinjau Admin',
            default => 'Menunggu Tinjauan Admin',
        };
    }
}

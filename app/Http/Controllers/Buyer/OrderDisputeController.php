<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Controller PBI #28 - Pengajuan & Status Dispute (Sengketa) oleh Buyer.
 *
 * - Mendukung pengajuan dispute hanya untuk pesanan `delivered` atau `completed`.
 * - Mencegah duplikat dispute aktif (`pending_review`/`open`) pada pesanan yang sama.
 * - Menyimpan bukti pendukung secara aman di disk `local` dengan endpoint preview terproteksi `auth` + kepemilikan.
 * - Mencatat riwayat ke `order_status_histories` (PBI #34) dalam transaksi DB bila tabel tersedia.
 */
class OrderDisputeController extends Controller
{
    private const ELIGIBLE_ORDER_STATUSES = [
        'delivered',
        'completed',
        'finished',
    ];

    /**
     * Menampilkan halaman form pengajuan dispute & kartu status sengketa terkini.
     */
    public function show(Request $request, int|string $order)
    {
        if (! Schema::hasTable('orders') || ! is_numeric($order)) {
            abort(404);
        }

        $orderId = (int) $order;
        $userId = (int) $request->user()->id;

        $orderRow = DB::table('orders')->where('id', $orderId)->first();
        if (! $orderRow) {
            abort(404);
        }

        abort_if(
            (int) $orderRow->user_id !== $userId,
            403,
            'Anda tidak memiliki akses untuk melihat sengketa pesanan ini.'
        );

        $rawStatus = strtolower(trim((string) ($orderRow->status ?? '')));
        $createdAt = ! empty($orderRow->created_at) ? Carbon::parse($orderRow->created_at) : null;
        $orderNumber = (string) (
            $orderRow->order_number
            ?? $orderRow->order_code
            ?? ('ORD-' . ($createdAt?->format('Y') ?? now()->format('Y')) . '-' . str_pad((string) $orderId, 4, '0', STR_PAD_LEFT))
        );

        $disputes = Schema::hasTable('disputes')
            ? Dispute::where('order_id', $orderId)
                ->where('user_id', $userId)
                ->latest('id')
                ->get()
            : collect();

        $activeDispute = $disputes->first(fn (Dispute $d) => $d->isActive());
        $latestDispute = $disputes->first();
        $isEligibleStatus = in_array($rawStatus, self::ELIGIBLE_ORDER_STATUSES, true);
        $canSubmitDispute = $isEligibleStatus && $activeDispute === null;

        $formattedDisputes = $disputes->map(fn (Dispute $d) => $this->formatDispute($d, $orderId))->values();
        $formattedLatest = $latestDispute ? $this->formatDispute($latestDispute, $orderId) : null;

        $artisan = $this->resolveArtisanSummary($orderRow);

        $orderSummary = [
            'id' => $orderId,
            'order_number' => $orderNumber,
            'status' => $rawStatus,
            'total_amount' => (float) ($orderRow->total_amount ?? 0),
            'created_at' => $createdAt,
            'artisan' => $artisan,
            'urls' => [
                'detail' => route('buyer.orders.show', $orderId),
                'store_dispute' => route('buyer.orders.dispute.store', $orderId),
                'reviews' => route('buyer.orders.reviews.show', $orderId),
            ],
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'order' => $orderSummary,
                'latest_dispute' => $formattedLatest,
                'disputes' => $formattedDisputes,
                'can_submit_dispute' => $canSubmitDispute,
                'reasons' => Dispute::REASON_LABELS,
            ]);
        }

        return view('buyer.orders.dispute', [
            'order' => $orderSummary,
            'latestDispute' => $formattedLatest,
            'disputes' => $formattedDisputes,
            'canSubmitDispute' => $canSubmitDispute,
            'isEligibleStatus' => $isEligibleStatus,
            'reasons' => Dispute::REASON_LABELS,
        ]);
    }

    /**
     * Mengajukan dispute baru beserta unggahan bukti pendukung secara transaksional.
     */
    public function store(Request $request, int|string $order)
    {
        if (! Schema::hasTable('orders') || ! Schema::hasTable('disputes') || ! is_numeric($order)) {
            abort(404);
        }

        $orderId = (int) $order;
        $user = $request->user();

        $orderPreview = DB::table('orders')->where('id', $orderId)->first();
        if (! $orderPreview) {
            abort(404);
        }

        abort_if(
            (int) $orderPreview->user_id !== (int) $user->id,
            403,
            'Anda tidak berhak mengajukan dispute untuk pesanan ini.'
        );

        $allowedReasons = implode(',', array_keys(Dispute::REASON_LABELS));

        $validated = $request->validate([
            'reason' => ['required', 'string', "in:{$allowedReasons}"],
            'description' => ['required', 'string', 'min:15', 'max:2000'],
            'evidence' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'evidences' => ['nullable', 'array', 'max:5'],
            'evidences.*' => ['file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
        ], [
            'reason.required' => 'Silakan pilih alasan atau kategori masalah.',
            'reason.in' => 'Kategori alasan dispute tidak valid.',
            'description.required' => 'Kronologi dan detail masalah wajib diisi.',
            'description.min' => 'Kronologi masalah minimal 15 karakter agar tim mediasi dapat meninjau secara objektif.',
            'description.max' => 'Kronologi masalah maksimal 2000 karakter.',
            'evidence.mimes' => 'Bukti pendukung harus berformat JPG, JPEG, PNG, WEBP, atau PDF.',
            'evidence.max' => 'Ukuran setiap file bukti maksimal 5MB.',
            'evidences.max' => 'Maksimal 5 file bukti pendukung per pengajuan.',
            'evidences.*.mimes' => 'Semua file bukti harus berformat JPG, JPEG, PNG, WEBP, atau PDF.',
            'evidences.*.max' => 'Ukuran setiap file bukti maksimal 5MB.',
        ]);

        // Kumpulkan file bukti dari input `evidences[]` maupun `evidence`
        $uploadedFiles = [];
        if ($request->hasFile('evidences')) {
            foreach ((array) $request->file('evidences') as $file) {
                if ($file) {
                    $uploadedFiles[] = $file;
                }
            }
        }
        if ($request->hasFile('evidence')) {
            $uploadedFiles[] = $request->file('evidence');
        }

        if (empty($uploadedFiles)) {
            $msg = 'Minimal 1 file bukti pendukung (foto atau PDF) wajib diunggah.';
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $msg,
                    'errors' => ['evidences' => [$msg]],
                ], 422);
            }

            return back()
                ->withErrors(['evidences' => $msg])
                ->withInput();
        }

        $storedPaths = [];

        try {
            $result = DB::transaction(function () use ($orderId, $user, $validated, $uploadedFiles, &$storedPaths) {
                $orderRow = DB::table('orders')
                    ->where('id', $orderId)
                    ->lockForUpdate()
                    ->first();

                if (! $orderRow) {
                    return ['code' => 404, 'message' => 'Pesanan tidak ditemukan.'];
                }

                if ((int) $orderRow->user_id !== (int) $user->id) {
                    return ['code' => 403, 'message' => 'Anda tidak berhak mengajukan dispute untuk pesanan ini.'];
                }

                $rawStatus = strtolower(trim((string) ($orderRow->status ?? '')));
                if (! in_array($rawStatus, self::ELIGIBLE_ORDER_STATUSES, true)) {
                    return [
                        'code' => 422,
                        'message' => 'Dispute hanya dapat diajukan untuk pesanan yang sudah tiba (delivered) atau selesai (completed).',
                    ];
                }

                $hasActiveDispute = Dispute::where('order_id', $orderId)
                    ->whereIn('status', Dispute::ACTIVE_STATUSES)
                    ->exists();

                if ($hasActiveDispute) {
                    return [
                        'code' => 422,
                        'message' => 'Pesanan ini sudah memiliki pengajuan dispute yang sedang ditinjau admin.',
                    ];
                }

                $evidenceMeta = [];
                foreach ($uploadedFiles as $file) {
                    $path = $file->store("dispute_evidences/order-{$orderId}", 'local');
                    $storedPaths[] = $path;
                    $evidenceMeta[] = [
                        'path' => $path,
                        'original_name' => $file->getClientOriginalName(),
                        'mime_type' => $file->getClientMimeType(),
                        'size' => $file->getSize(),
                    ];
                }

                $now = now();
                $nextSeq = ((int) Dispute::max('id')) + 1;
                $ticketCode = sprintf('DSP-%s-%04d', $now->format('Y'), $nextSeq);
                while (Dispute::where('ticket_code', $ticketCode)->exists()) {
                    $nextSeq++;
                    $ticketCode = sprintf('DSP-%s-%04d', $now->format('Y'), $nextSeq);
                }

                $dispute = Dispute::create([
                    'ticket_code' => $ticketCode,
                    'order_id' => $orderId,
                    'user_id' => $user->id,
                    'reason' => $validated['reason'],
                    'description' => trim($validated['description']),
                    'evidence_path' => $evidenceMeta[0]['path'] ?? null,
                    'evidence_paths' => $evidenceMeta,
                    'status' => Dispute::STATUS_PENDING_REVIEW,
                ]);

                $reasonLabel = Dispute::REASON_LABELS[$validated['reason']] ?? $validated['reason'];
                $this->recordStatusHistory(
                    orderId: $orderId,
                    fromStatus: $rawStatus,
                    toStatus: 'disputed',
                    actorId: (int) $user->id,
                    actorName: (string) $user->name,
                    note: "Pembeli mengajukan dispute (#{$ticketCode}): {$reasonLabel}.",
                    timestamp: $now
                );

                return [
                    'code' => 201,
                    'message' => "Pengajuan dispute #{$ticketCode} berhasil dikirim dan menunggu tinjauan admin.",
                    'dispute' => $this->formatDispute($dispute, $orderId),
                ];
            });
        } catch (\Throwable $e) {
            foreach ($storedPaths as $p) {
                Storage::disk('local')->delete($p);
            }
            throw $e;
        }

        if ($result['code'] === 404) {
            abort(404, $result['message']);
        }
        if ($result['code'] === 403) {
            abort(403, $result['message']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => $result['code'] === 201,
                'message' => $result['message'],
                'dispute' => $result['dispute'] ?? null,
            ], $result['code']);
        }

        $redirectUrl = $request->input('redirect_to') === 'detail'
            ? route('buyer.orders.show', $orderId) . '#section-dispute'
            : route('buyer.orders.dispute.show', $orderId);

        if ($result['code'] !== 201) {
            return redirect($redirectUrl)
                ->with('dispute_error', $result['message']);
        }

        return redirect($redirectUrl)
            ->with('dispute_success', $result['message']);
    }

    /**
     * Endpoint terproteksi (auth + kepemilikan order) untuk pratinjau/unduh file bukti dispute.
     */
    public function evidence(Request $request, int|string $order, int $index)
    {
        if (! Schema::hasTable('orders') || ! Schema::hasTable('disputes') || ! is_numeric($order)) {
            abort(404);
        }

        $orderId = (int) $order;
        $orderRow = DB::table('orders')->where('id', $orderId)->first();
        if (! $orderRow) {
            abort(404);
        }

        abort_if(
            (int) $orderRow->user_id !== (int) $request->user()->id,
            403,
            'Anda tidak memiliki akses ke lampiran bukti ini.'
        );

        $disputeId = $request->query('dispute_id');
        $disputeQuery = Dispute::where('order_id', $orderId)
            ->where('user_id', $request->user()->id);

        $dispute = is_numeric($disputeId)
            ? $disputeQuery->where('id', (int) $disputeId)->first()
            : $disputeQuery->latest('id')->first();

        if (! $dispute) {
            abort(404);
        }

        $files = $this->extractEvidenceEntries($dispute);
        if (! isset($files[$index])) {
            abort(404);
        }

        $entry = $files[$index];
        $path = $entry['path'];
        $filename = $entry['original_name'] ?: basename($path);

        foreach (['local', 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                if ($request->boolean('download')) {
                    return Storage::disk($disk)->download($path, $filename);
                }

                return Storage::disk($disk)->response($path);
            }
        }

        abort(404);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatDispute(Dispute $dispute, int $orderId): array
    {
        $entries = $this->extractEvidenceEntries($dispute);
        $evidences = [];
        foreach ($entries as $idx => $entry) {
            $mime = (string) ($entry['mime_type'] ?? '');
            $isImage = str_starts_with($mime, 'image/')
                || preg_match('/\.(jpg|jpeg|png|webp)$/i', (string) ($entry['path'] ?? '')) === 1;

            $evidences[] = [
                'index' => $idx,
                'original_name' => $entry['original_name'] ?: basename((string) $entry['path']),
                'mime_type' => $mime,
                'size' => $entry['size'] ?? null,
                'is_image' => $isImage,
                'preview_url' => route('buyer.orders.dispute.evidence', ['order' => $orderId, 'index' => $idx, 'dispute_id' => $dispute->id]),
                'download_url' => route('buyer.orders.dispute.evidence', ['order' => $orderId, 'index' => $idx, 'dispute_id' => $dispute->id, 'download' => 1]),
            ];
        }

        $status = strtolower((string) $dispute->status);
        $badge = match ($status) {
            Dispute::STATUS_FULL_REFUND => 'success',
            Dispute::STATUS_PARTIAL_REFUND => 'info',
            Dispute::STATUS_REJECTED => 'danger',
            default => 'warning',
        };

        return [
            'id' => $dispute->id,
            'ticket_code' => $dispute->ticket_code,
            'order_id' => $dispute->order_id,
            'reason' => $dispute->reason,
            'reason_label' => $dispute->reason_label,
            'description' => $dispute->description,
            'status' => $status,
            'status_label' => $dispute->status_label,
            'badge' => $badge,
            'is_active' => $dispute->isActive(),
            'resolution_note' => $dispute->resolution_note,
            'refund_amount' => $dispute->refund_amount !== null ? (float) $dispute->refund_amount : null,
            'resolved_at' => $dispute->resolved_at,
            'created_at' => $dispute->created_at,
            'evidences' => $evidences,
        ];
    }

    /**
     * @return list<array{path: string, original_name: ?string, mime_type: ?string, size: ?int}>
     */
    private function extractEvidenceEntries(Dispute $dispute): array
    {
        $raw = $dispute->evidence_paths;
        $entries = [];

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
                        'original_name' => $item['original_name'] ?? basename((string) $item['path']),
                        'mime_type' => $item['mime_type'] ?? null,
                        'size' => isset($item['size']) ? (int) $item['size'] : null,
                    ];
                }
            }
        } elseif (! empty($dispute->evidence_path)) {
            $entries[] = [
                'path' => (string) $dispute->evidence_path,
                'original_name' => basename((string) $dispute->evidence_path),
                'mime_type' => null,
                'size' => null,
            ];
        }

        return $entries;
    }

    /**
     * Mencatat riwayat ke tabel `order_status_histories` (PBI #34) bila tabel sudah tersedia.
     */
    private function recordStatusHistory(
        int $orderId,
        string $fromStatus,
        string $toStatus,
        int $actorId,
        string $actorName,
        string $note,
        Carbon $timestamp
    ): void {
        if (! Schema::hasTable('order_status_histories')) {
            return;
        }

        $columns = Schema::getColumnListing('order_status_histories');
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
            $payload['changed_by'] = $actorId;
        } elseif (in_array('actor_id', $columns, true)) {
            $payload['actor_id'] = $actorId;
        } elseif (in_array('user_id', $columns, true)) {
            $payload['user_id'] = $actorId;
        }
        if (in_array('actor_role', $columns, true)) {
            $payload['actor_role'] = 'buyer';
        } elseif (in_array('actor_type', $columns, true)) {
            $payload['actor_type'] = 'buyer';
        }
        if (in_array('actor_name', $columns, true)) {
            $payload['actor_name'] = $actorName;
        }
        if (in_array('note', $columns, true)) {
            $payload['note'] = $note;
        } elseif (in_array('notes', $columns, true)) {
            $payload['notes'] = $note;
        } elseif (in_array('description', $columns, true)) {
            $payload['description'] = $note;
        }
        if (in_array('created_at', $columns, true)) {
            $payload['created_at'] = $timestamp;
        }
        if (in_array('updated_at', $columns, true)) {
            $payload['updated_at'] = $timestamp;
        }

        if (! empty($payload)) {
            DB::table('order_status_histories')->insert($payload);
        }
    }

    /**
     * @return array{name: string, workshop_name: string, location: string}
     */
    private function resolveArtisanSummary(object $orderRow): array
    {
        $artisanObj = null;
        if (Schema::hasColumn('orders', 'artisan_id') && ! empty($orderRow->artisan_id) && Schema::hasTable('artisans')) {
            $artisanObj = DB::table('artisans')->where('id', (int) $orderRow->artisan_id)->first();
        }

        return [
            'name' => (string) ($artisanObj->name ?? $orderRow->artisan_name ?? 'Perajin Mitra UEMKAEM'),
            'workshop_name' => (string) ($artisanObj->workshop_name ?? $orderRow->workshop_name ?? 'Sanggar Kriya Nusantara'),
            'location' => (string) ($artisanObj->location ?? 'Nusantara'),
        ];
    }
}

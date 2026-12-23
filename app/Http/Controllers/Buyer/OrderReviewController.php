<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Controller PBI #28 - Rate & Review Produk oleh Buyer (khusus pesanan `completed`).
 */
class OrderReviewController extends Controller
{
    private const COMPLETED_STATUSES = ['completed', 'finished'];

    /**
     * Menampilkan halaman form & daftar ulasan untuk pesanan tertentu milik buyer.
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
            'Anda tidak memiliki akses untuk mengulas pesanan ini.'
        );

        $rawStatus = strtolower(trim((string) ($orderRow->status ?? '')));
        $isCompleted = in_array($rawStatus, self::COMPLETED_STATUSES, true);
        $createdAt = ! empty($orderRow->created_at) ? Carbon::parse($orderRow->created_at) : null;
        $orderNumber = (string) (
            $orderRow->order_number
            ?? $orderRow->order_code
            ?? ('ORD-' . ($createdAt?->format('Y') ?? now()->format('Y')) . '-' . str_pad((string) $orderId, 4, '0', STR_PAD_LEFT))
        );

        // Muat ulasan yang sudah dikirim buyer untuk pesanan ini
        $existingReviews = Schema::hasTable('reviews')
            ? Review::where('order_id', $orderId)
                ->where('user_id', $userId)
                ->latest('id')
                ->get()
            : collect();

        // Muat item produk (dari order_items bila ada; fallback 1 entri tingkat pesanan)
        $reviewableItems = collect();
        if (Schema::hasTable('order_items')) {
            $itemsQuery = DB::table('order_items')->where('order_items.order_id', $orderId);
            if (Schema::hasTable('products') && Schema::hasColumn('order_items', 'product_id')) {
                $itemsQuery
                    ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
                    ->select(
                        'order_items.*',
                        'products.name as joined_product_name',
                        'products.slug as joined_product_slug',
                        'products.image as joined_product_image',
                        'products.fair_trade_percent as joined_fair_trade_percent'
                    );
            }

            $reviewableItems = $itemsQuery->get()->map(function (object $it) use ($existingReviews) {
                $itemId = isset($it->id) ? (int) $it->id : null;
                $productId = isset($it->product_id) ? (int) $it->product_id : null;
                $matchedReview = $existingReviews->first(function (Review $rev) use ($itemId, $productId) {
                    if ($itemId !== null && $rev->order_item_id !== null) {
                        return (int) $rev->order_item_id === $itemId;
                    }

                    return $productId !== null && (int) $rev->product_id === $productId;
                });

                return [
                    'order_item_id' => $itemId,
                    'product_id' => $productId,
                    'name' => (string) ($it->product_name ?? $it->joined_product_name ?? 'Produk Kriya'),
                    'slug' => $it->joined_product_slug ?? null,
                    'image' => $this->resolvePublicUrl($it->product_image ?? $it->joined_product_image ?? null),
                    'quantity' => (int) ($it->quantity ?? $it->qty ?? 1),
                    'unit_price' => (float) ($it->unit_price ?? $it->price ?? 0),
                    'fair_trade_percent' => (int) ($it->joined_fair_trade_percent ?? 90),
                    'review' => $matchedReview ? $this->formatReview($matchedReview) : null,
                ];
            })->values();
        }

        if ($reviewableItems->isEmpty()) {
            $orderLevelReview = $existingReviews->first();
            $reviewableItems = collect([[
                'order_item_id' => null,
                'product_id' => null,
                'name' => 'Pesanan Kriya #' . $orderNumber,
                'slug' => null,
                'image' => null,
                'quantity' => 1,
                'unit_price' => (float) ($orderRow->total_amount ?? 0),
                'fair_trade_percent' => 90,
                'review' => $orderLevelReview ? $this->formatReview($orderLevelReview) : null,
            ]]);
        }

        $artisan = $this->resolveArtisanSummary($orderRow);

        $orderSummary = [
            'id' => $orderId,
            'order_number' => $orderNumber,
            'status' => $rawStatus,
            'is_completed' => $isCompleted,
            'total_amount' => (float) ($orderRow->total_amount ?? 0),
            'created_at' => $createdAt,
            'artisan' => $artisan,
            'urls' => [
                'detail' => route('buyer.orders.show', $orderId),
                'store_review' => route('buyer.orders.reviews.store', $orderId),
                'dispute' => route('buyer.orders.dispute.show', $orderId),
            ],
        ];

        if ($request->expectsJson()) {
            return response()->json([
                'order' => $orderSummary,
                'items' => $reviewableItems,
                'can_submit_review' => $isCompleted,
            ]);
        }

        return view('buyer.orders.reviews', [
            'order' => $orderSummary,
            'items' => $reviewableItems,
            'canSubmitReview' => $isCompleted,
        ]);
    }

    /**
     * Menyimpan rating (1-5) & ulasan (+ foto opsional) dari buyer.
     *
     * - Otorisasi ketat: hanya pemilik pesanan (`user_id === auth()->id()`).
     * - Hanya diizinkan jika status pesanan `completed`.
     * - Mencegah duplikat ulasan pada pesanan/item yang sama dalam transaksi DB.
     */
    public function store(Request $request, int|string $order)
    {
        if (! Schema::hasTable('orders') || ! Schema::hasTable('reviews') || ! is_numeric($order)) {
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
            'Anda tidak berhak memberikan ulasan untuk pesanan ini.'
        );

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'comment' => ['required', 'string', 'min:10', 'max:1000'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'order_item_id' => ['nullable', 'integer'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'rating.required' => 'Silakan pilih rating 1 sampai 5 bintang.',
            'rating.min' => 'Rating minimal adalah 1 bintang.',
            'rating.max' => 'Rating maksimal adalah 5 bintang.',
            'comment.required' => 'Ulasan produk wajib diisi.',
            'comment.min' => 'Ulasan minimal 10 karakter agar informatif bagi pengrajin dan pembeli lain.',
            'comment.max' => 'Ulasan maksimal 1000 karakter.',
            'photo.image' => 'Lampiran foto ulasan harus berupa file gambar.',
            'photo.mimes' => 'Format foto ulasan harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto ulasan maksimal 2MB.',
        ]);

        $productId = isset($validated['product_id']) ? (int) $validated['product_id'] : null;
        $orderItemId = isset($validated['order_item_id']) ? (int) $validated['order_item_id'] : null;

        $storedPhotoPath = null;

        try {
            $result = DB::transaction(function () use (
                $orderId,
                $user,
                $validated,
                $productId,
                $orderItemId,
                $request,
                &$storedPhotoPath
            ) {
                $orderRow = DB::table('orders')
                    ->where('id', $orderId)
                    ->lockForUpdate()
                    ->first();

                if (! $orderRow) {
                    return ['code' => 404, 'message' => 'Pesanan tidak ditemukan.'];
                }

                if ((int) $orderRow->user_id !== (int) $user->id) {
                    return ['code' => 403, 'message' => 'Anda tidak berhak memberikan ulasan untuk pesanan ini.'];
                }

                $rawStatus = strtolower(trim((string) ($orderRow->status ?? '')));
                if (! in_array($rawStatus, self::COMPLETED_STATUSES, true)) {
                    return [
                        'code' => 422,
                        'message' => 'Rating dan ulasan hanya dapat dikirim untuk pesanan berstatus Selesai.',
                    ];
                }

                // Cek duplikat ulasan pada pesanan / item yang sama
                $dupQuery = Review::where('order_id', $orderId)
                    ->where('user_id', $user->id);

                if ($orderItemId !== null) {
                    $dupQuery->where('order_item_id', $orderItemId);
                } elseif ($productId !== null) {
                    $dupQuery->where('product_id', $productId);
                } else {
                    $dupQuery->whereNull('product_id')->whereNull('order_item_id');
                }

                if ($dupQuery->exists()) {
                    return [
                        'code' => 422,
                        'message' => 'Anda sudah mengirimkan ulasan untuk produk/pesanan ini.',
                    ];
                }

                if ($request->hasFile('photo')) {
                    $storedPhotoPath = $request->file('photo')->store('review_photos', 'public');
                }

                $review = Review::create([
                    'order_id' => $orderId,
                    'order_item_id' => $orderItemId,
                    'product_id' => $productId,
                    'user_id' => $user->id,
                    'rating' => (int) $validated['rating'],
                    'comment' => trim($validated['comment']),
                    'photo_path' => $storedPhotoPath,
                ]);

                return [
                    'code' => 201,
                    'message' => 'Terima kasih! Ulasan Anda berhasil dikirim.',
                    'review' => $this->formatReview($review),
                ];
            });
        } catch (\Throwable $e) {
            if ($storedPhotoPath) {
                Storage::disk('public')->delete($storedPhotoPath);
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
                'review' => $result['review'] ?? null,
            ], $result['code']);
        }

        $redirectUrl = $request->input('redirect_to') === 'detail'
            ? route('buyer.orders.show', $orderId) . '#section-review'
            : route('buyer.orders.reviews.show', $orderId);

        if ($result['code'] !== 201) {
            return redirect($redirectUrl)
                ->with('review_error', $result['message']);
        }

        return redirect($redirectUrl)
            ->with('review_success', $result['message']);
    }

    /**
     * @return array<string, mixed>
     */
    private function formatReview(Review $review): array
    {
        return [
            'id' => $review->id,
            'order_id' => $review->order_id,
            'order_item_id' => $review->order_item_id,
            'product_id' => $review->product_id,
            'rating' => (int) $review->rating,
            'comment' => $review->comment,
            'photo_path' => $review->photo_path,
            'photo_url' => $this->resolvePublicUrl($review->photo_path),
            'created_at' => $review->created_at,
        ];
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

    private function resolvePublicUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '/')) {
            return $path;
        }

        return asset('storage/' . ltrim($path, '/'));
    }
}

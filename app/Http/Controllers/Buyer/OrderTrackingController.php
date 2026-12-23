<?php

namespace App\Http\Controllers\Buyer;

use App\Http\Controllers\Controller;
use App\Models\Dispute;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/**
 * Controller PBI #27 - Track order status & confirm receipt (sisi Buyer).
 *
 * Menggunakan Query Builder & deteksi dinamis Schema::hasTable/hasColumn agar:
 * - Aman terhadap nilai status pesanan Sprint 2 (produksi, pengiriman, selesai)
 *   tanpa mengubah enum/model milik anggota tim lain.
 * - Otomatis menampilkan data order_items, order_status_histories (PBI #34),
 *   progres produksi (PBI #19-#20), dan pengiriman/POD (PBI #12-#14) saat tersedia di DB.
 */
class OrderTrackingController extends Controller
{
    /**
     * Pemetaan tab filter status pada halaman Daftar Pesanan Saya.
     *
     * @var array<string, list<string>>
     */
    private const STATUS_TAB_MAP = [
        'pending_payment' => ['pending_payment', 'payment_under_review', 'unpaid', 'awaiting_payment'],
        'processing' => ['paid', 'confirmed', 'processing', 'in_production', 'ready_to_ship', 'packed'],
        'shipped' => ['shipped', 'in_transit', 'out_for_delivery', 'delivered'],
        'completed' => ['completed', 'finished'],
        'cancelled' => ['cancelled', 'canceled', 'rejected', 'refunded'],
    ];

    /**
     * Status pesanan yang diizinkan untuk aksi "Konfirmasi Pesanan Diterima".
     *
     * @var list<string>
     */
    private const CONFIRMABLE_STATUSES = [
        'shipped',
        'in_transit',
        'out_for_delivery',
        'delivered',
    ];

    /**
     * Status pesanan yang sudah selesai (mencegah double-confirm).
     *
     * @var list<string>
     */
    private const COMPLETED_STATUSES = [
        'completed',
        'finished',
    ];

    /**
     * Daftar pesanan milik buyer yang sedang login (paginasi + filter tab status + pencarian).
     */
    public function index(Request $request)
    {
        $userId = (int) $request->user()->id;
        $activeTab = trim((string) $request->input('status', 'all'));
        if ($activeTab !== 'all' && ! array_key_exists($activeTab, self::STATUS_TAB_MAP)) {
            $activeTab = 'all';
        }
        $search = trim((string) $request->input('q', ''));

        $statusTabs = [
            'all' => 'Semua',
            'pending_payment' => 'Menunggu Pembayaran',
            'processing' => 'Diproses/Produksi',
            'shipped' => 'Dikirim',
            'completed' => 'Selesai',
            'cancelled' => 'Dibatalkan',
        ];

        $statusCounts = array_fill_keys(array_keys($statusTabs), 0);

        if (! Schema::hasTable('orders')) {
            $orders = new LengthAwarePaginator([], 0, 10, 1, [
                'path' => $request->url(),
                'query' => $request->query(),
            ]);

            if ($request->expectsJson()) {
                return response()->json([
                    'orders' => $orders,
                    'status_counts' => $statusCounts,
                    'active_tab' => $activeTab,
                    'search' => $search,
                ]);
            }

            return view('buyer.orders.index', compact(
                'orders',
                'statusTabs',
                'statusCounts',
                'activeTab',
                'search'
            ));
        }

        // Hitung jumlah pesanan per tab status untuk buyer saat ini
        $allStatuses = DB::table('orders')
            ->where('user_id', $userId)
            ->pluck('status');

        $statusCounts['all'] = $allStatuses->count();
        foreach ($allStatuses as $rawStatus) {
            $group = $this->resolveStatusGroup((string) $rawStatus);
            if (isset($statusCounts[$group])) {
                $statusCounts[$group]++;
            }
        }

        $query = DB::table('orders')
            ->where('orders.user_id', $userId);

        if ($activeTab !== 'all') {
            $query->whereIn('orders.status', self::STATUS_TAB_MAP[$activeTab]);
        }

        if ($search !== '') {
            $hasOrderNumber = Schema::hasColumn('orders', 'order_number');
            $hasOrderCode = Schema::hasColumn('orders', 'order_code');
            $hasArtisanId = Schema::hasColumn('orders', 'artisan_id');
            $hasArtisansTable = Schema::hasTable('artisans');
            $hasOrderItemsTable = Schema::hasTable('order_items');
            $hasProductsTable = Schema::hasTable('products');

            $query->where(function ($q) use (
                $search,
                $hasOrderNumber,
                $hasOrderCode,
                $hasArtisanId,
                $hasArtisansTable,
                $hasOrderItemsTable,
                $hasProductsTable
            ) {
                $numeric = preg_replace('/\D+/', '', $search);
                if ($numeric !== '') {
                    $q->orWhere('orders.id', (int) $numeric);
                }
                if ($hasOrderNumber) {
                    $q->orWhere('orders.order_number', 'like', "%{$search}%");
                }
                if ($hasOrderCode) {
                    $q->orWhere('orders.order_code', 'like', "%{$search}%");
                }
                if ($hasArtisanId && $hasArtisansTable) {
                    $q->orWhereExists(function ($sub) use ($search) {
                        $sub->select(DB::raw(1))
                            ->from('artisans')
                            ->whereColumn('artisans.id', 'orders.artisan_id')
                            ->where(function ($aq) use ($search) {
                                $aq->where('artisans.name', 'like', "%{$search}%")
                                    ->orWhere('artisans.workshop_name', 'like', "%{$search}%");
                            });
                    });
                }
                if ($hasOrderItemsTable && $hasProductsTable) {
                    $q->orWhereExists(function ($sub) use ($search) {
                        $sub->select(DB::raw(1))
                            ->from('order_items')
                            ->join('products', 'products.id', '=', 'order_items.product_id')
                            ->whereColumn('order_items.order_id', 'orders.id')
                            ->where(function ($pq) use ($search) {
                                $pq->where('products.name', 'like', "%{$search}%")
                                    ->orWhere('products.artisan_name', 'like', "%{$search}%");
                            });
                    });
                }
            });
        }

        $orders = $query
            ->orderByDesc('orders.created_at')
            ->orderByDesc('orders.id')
            ->paginate(10)
            ->withQueryString();

        $orderRows = collect($orders->items());
        $hydrated = $this->hydrateOrders($orderRows, includeFullTimeline: false);
        $orders->setCollection($hydrated);

        if ($request->expectsJson()) {
            return response()->json([
                'orders' => $orders,
                'status_counts' => $statusCounts,
                'active_tab' => $activeTab,
                'search' => $search,
            ]);
        }

        return view('buyer.orders.index', compact(
            'orders',
            'statusTabs',
            'statusCounts',
            'activeTab',
            'search'
        ));
    }

    /**
     * Detail & pelacakan pesanan milik buyer.
     */
    public function show(Request $request, int|string $order)
    {
        if (! Schema::hasTable('orders') || ! is_numeric($order)) {
            abort(404);
        }

        $orderRow = DB::table('orders')->where('id', (int) $order)->first();
        if (! $orderRow) {
            abort(404);
        }

        abort_if(
            (int) $orderRow->user_id !== (int) $request->user()->id,
            403,
            'Anda tidak memiliki akses untuk melihat pesanan ini.'
        );

        $orderDetail = $this->hydrateOrders(collect([$orderRow]), includeFullTimeline: true)->first();

        if ($request->expectsJson()) {
            return response()->json(['order' => $orderDetail]);
        }

        return view('buyer.orders.show', [
            'order' => $orderDetail,
            'disputeReasons' => Dispute::REASON_LABELS,
        ]);
    }

    /**
     * Konfirmasi pesanan diterima (confirm receipt) oleh buyer.
     *
     * - Transaksional (`DB::transaction`) + `lockForUpdate` untuk mencegah race condition / double-confirm.
     * - Otorisasi ketat: hanya pemilik pesanan (`user_id === auth()->id()`).
     * - Hanya mengizinkan status dikirim/tiba (`shipped`, `in_transit`, `out_for_delivery`, `delivered`).
     * - Mengubah status menjadi `completed`, mengisi `completed_at` bila kolom ada,
     *   dan mencatat entri riwayat status ke `order_status_histories` bila tabel PBI #34 tersedia.
     */
    public function confirmReceipt(Request $request, int|string $order)
    {
        if (! Schema::hasTable('orders') || ! is_numeric($order)) {
            abort(404);
        }

        $user = $request->user();
        $orderId = (int) $order;

        $result = DB::transaction(function () use ($orderId, $user) {
            $orderRow = DB::table('orders')
                ->where('id', $orderId)
                ->lockForUpdate()
                ->first();

            if (! $orderRow) {
                return ['code' => 404, 'message' => 'Pesanan tidak ditemukan.'];
            }

            if ((int) $orderRow->user_id !== (int) $user->id) {
                return ['code' => 403, 'message' => 'Anda tidak berhak mengonfirmasi pesanan ini.'];
            }

            $currentStatus = strtolower(trim((string) $orderRow->status));

            if (in_array($currentStatus, self::COMPLETED_STATUSES, true)) {
                return [
                    'code' => 422,
                    'message' => 'Pesanan ini sudah dikonfirmasi selesai sebelumnya.',
                ];
            }

            if (! in_array($currentStatus, self::CONFIRMABLE_STATUSES, true)) {
                return [
                    'code' => 422,
                    'message' => 'Konfirmasi penerimaan hanya dapat dilakukan ketika pesanan berstatus dikirim atau tiba di tujuan.',
                ];
            }

            $now = now();
            $updatePayload = [
                'status' => 'completed',
                'updated_at' => $now,
            ];

            if (Schema::hasColumn('orders', 'completed_at')) {
                $updatePayload['completed_at'] = $now;
            }
            if (Schema::hasColumn('orders', 'received_at')) {
                $updatePayload['received_at'] = $now;
            }
            if (Schema::hasColumn('orders', 'confirmed_at')) {
                $updatePayload['confirmed_at'] = $now;
            }

            DB::table('orders')
                ->where('id', $orderRow->id)
                ->update($updatePayload);

            // PBI #40 — Hitung otomatis bagi hasil artisan saat pembeli mengonfirmasi pesanan selesai.
            if ($completedOrder = \App\Models\Order::find($orderRow->id)) {
                app(\App\Services\RevenueShareService::class)->calculateForOrder($completedOrder);
            }

            $this->recordStatusHistory(
                orderId: (int) $orderRow->id,
                fromStatus: $currentStatus,
                toStatus: 'completed',
                actorId: (int) $user->id,
                actorName: (string) $user->name,
                note: 'Pembeli mengonfirmasi pesanan telah diterima dengan baik.',
                timestamp: $now
            );

            return [
                'code' => 200,
                'message' => 'Terima kasih! Pesanan telah dikonfirmasi selesai.',
            ];
        });

        if ($result['code'] === 404) {
            abort(404, $result['message']);
        }

        if ($result['code'] === 403) {
            abort(403, $result['message']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'success' => $result['code'] === 200,
                'message' => $result['message'],
            ], $result['code']);
        }

        if ($result['code'] !== 200) {
            return redirect()
                ->route('buyer.orders.show', $orderId)
                ->with('order_error', $result['message']);
        }

        return redirect()
            ->route('buyer.orders.show', $orderId)
            ->with('order_success', $result['message']);
    }

    /**
     * Memperkaya koleksi row `orders` dengan relasi pembayaran, item, artisan,
     * progres produksi, kurir/POD, serta timeline riwayat status sesuai tabel/kolom yang ada.
     *
     * @param  \Illuminate\Support\Collection<int, object>  $orderRows
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function hydrateOrders($orderRows, bool $includeFullTimeline)
    {
        if ($orderRows->isEmpty()) {
            return collect();
        }

        $orderIds = $orderRows->pluck('id')->map(fn ($id) => (int) $id)->all();

        // 1. Pembayaran & bukti transfer (PBI #32 / #39)
        $paymentsByOrder = collect();
        if (Schema::hasTable('payments')) {
            $paymentsQuery = DB::table('payments')
                ->whereIn('payments.order_id', $orderIds)
                ->orderByDesc('payments.created_at')
                ->orderByDesc('payments.id');

            if (Schema::hasTable('users') && Schema::hasColumn('payments', 'verified_by')) {
                $paymentsQuery
                    ->leftJoin('users as verifier', 'verifier.id', '=', 'payments.verified_by')
                    ->select('payments.*', 'verifier.name as verifier_name');
            }

            $paymentsByOrder = $paymentsQuery->get()->groupBy('order_id');
        }

        // 2. Rincian item produk (order_items)
        $itemsByOrder = collect();
        if (Schema::hasTable('order_items')) {
            $itemsQuery = DB::table('order_items')
                ->whereIn('order_items.order_id', $orderIds);

            if (Schema::hasTable('products') && Schema::hasColumn('order_items', 'product_id')) {
                $itemsQuery
                    ->leftJoin('products', 'products.id', '=', 'order_items.product_id')
                    ->select(
                        'order_items.*',
                        'products.name as joined_product_name',
                        'products.slug as joined_product_slug',
                        'products.image as joined_product_image',
                        'products.artisan_id as joined_artisan_id',
                        'products.artisan_name as joined_artisan_name',
                        'products.origin as joined_origin',
                        'products.fair_trade_percent as joined_fair_trade_percent'
                    );
            }

            $itemsByOrder = $itemsQuery->get()->groupBy('order_id');
        }

        // 3. Data artisan (PBI #33 split per artisan)
        $artisanIds = [];
        if (Schema::hasColumn('orders', 'artisan_id')) {
            foreach ($orderRows as $row) {
                if (! empty($row->artisan_id)) {
                    $artisanIds[] = (int) $row->artisan_id;
                }
            }
        }
        foreach ($itemsByOrder as $orderItems) {
            foreach ($orderItems as $it) {
                if (! empty($it->joined_artisan_id)) {
                    $artisanIds[] = (int) $it->joined_artisan_id;
                }
            }
        }
        $artisansById = collect();
        if (! empty($artisanIds) && Schema::hasTable('artisans')) {
            $artisansById = DB::table('artisans')
                ->whereIn('id', array_values(array_unique($artisanIds)))
                ->get()
                ->keyBy('id');
        }

        // 4. Data pengiriman & proof of delivery (PBI #12-#14)
        $shipmentsByOrder = collect();
        if (Schema::hasTable('shipments') && Schema::hasColumn('shipments', 'order_id')) {
            $shipmentsByOrder = DB::table('shipments')
                ->whereIn('order_id', $orderIds)
                ->orderByDesc('id')
                ->get()
                ->groupBy('order_id');
        }

        // 5. Riwayat status pesanan (PBI #34)
        $historiesByOrder = collect();
        if ($includeFullTimeline && Schema::hasTable('order_status_histories') && Schema::hasColumn('order_status_histories', 'order_id')) {
            $histQuery = DB::table('order_status_histories')
                ->whereIn('order_status_histories.order_id', $orderIds)
                ->orderByDesc('order_status_histories.created_at')
                ->orderByDesc('order_status_histories.id');

            $actorIdCol = $this->firstExistingColumn('order_status_histories', ['changed_by', 'actor_id', 'user_id']);
            if ($actorIdCol && Schema::hasTable('users')) {
                $histQuery
                    ->leftJoin('users as actor_user', 'actor_user.id', '=', "order_status_histories.{$actorIdCol}")
                    ->select('order_status_histories.*', 'actor_user.name as joined_actor_name');
            }

            $historiesByOrder = $histQuery->get()->groupBy('order_id');
        }

        // 6. Ulasan produk (PBI #28)
        $reviewsByOrder = collect();
        if (Schema::hasTable('reviews')) {
            $reviewsByOrder = DB::table('reviews')
                ->whereIn('order_id', $orderIds)
                ->orderByDesc('id')
                ->get()
                ->groupBy('order_id');
        }

        // 7. Pengajuan dispute (PBI #28 / PBI #42)
        $disputesByOrder = collect();
        if (Schema::hasTable('disputes')) {
            $disputesByOrder = Dispute::whereIn('order_id', $orderIds)
                ->latest('id')
                ->get()
                ->groupBy('order_id');
        }

        return $orderRows->map(function (object $row) use (
            $paymentsByOrder,
            $itemsByOrder,
            $artisansById,
            $shipmentsByOrder,
            $historiesByOrder,
            $reviewsByOrder,
            $disputesByOrder,
            $includeFullTimeline
        ) {
            $orderId = (int) $row->id;
            $rawStatus = strtolower(trim((string) ($row->status ?? 'pending_payment')));
            $createdAt = ! empty($row->created_at) ? Carbon::parse($row->created_at) : null;
            $completedAt = ! empty($row->completed_at ?? $row->received_at ?? null)
                ? Carbon::parse($row->completed_at ?? $row->received_at)
                : null;

            $orderNumber = (string) (
                $row->order_number
                ?? $row->order_code
                ?? ('ORD-' . ($createdAt?->format('Y') ?? now()->format('Y')) . '-' . str_pad((string) $orderId, 4, '0', STR_PAD_LEFT))
            );

            $checkoutGroup = $row->checkout_group_code ?? $row->checkout_code ?? $row->parent_order_id ?? null;

            // Pembayaran
            $payments = collect($paymentsByOrder->get($orderId, []))->map(function (object $p) {
                $pStatus = strtolower(trim((string) ($p->status ?? 'pending')));

                return [
                    'id' => (int) $p->id,
                    'status' => $pStatus,
                    'status_label' => match ($pStatus) {
                        'approved', 'verified', 'paid' => 'Disetujui',
                        'rejected', 'declined' => 'Ditolak',
                        default => 'Menunggu Verifikasi',
                    },
                    'proof_path' => $p->proof_path ?? null,
                    'proof_url' => $this->resolvePublicFileUrl($p->proof_path ?? null),
                    'rejection_reason' => $p->rejection_reason ?? null,
                    'verifier_name' => $p->verifier_name ?? null,
                    'verified_at' => ! empty($p->verified_at) ? Carbon::parse($p->verified_at) : null,
                    'created_at' => ! empty($p->created_at) ? Carbon::parse($p->created_at) : null,
                ];
            })->values();

            $latestPayment = $payments->first();
            $isPaymentRejected = $latestPayment !== null && in_array($latestPayment['status'], ['rejected', 'declined'], true);
            $paymentReuploadUrl = Route::has('buyer.orders.payment.show')
                ? route('buyer.orders.payment.show', $orderId)
                : url("/orders/{$orderId}/payment");

            // Items
            $items = collect($itemsByOrder->get($orderId, []))->map(function (object $it) {
                $qty = (int) ($it->quantity ?? $it->qty ?? 1);
                $unitPrice = (float) ($it->unit_price ?? $it->price ?? 0);
                $lineSubtotal = isset($it->subtotal) ? (float) $it->subtotal : ($unitPrice * $qty);

                return [
                    'order_item_id' => isset($it->id) ? (int) $it->id : null,
                    'product_id' => isset($it->product_id) ? (int) $it->product_id : null,
                    'name' => (string) ($it->product_name ?? $it->joined_product_name ?? 'Produk Kriya'),
                    'slug' => $it->joined_product_slug ?? null,
                    'image' => $this->resolvePublicFileUrl($it->product_image ?? $it->joined_product_image ?? null),
                    'quantity' => $qty,
                    'unit_price' => $unitPrice,
                    'subtotal' => $lineSubtotal,
                    'fair_trade_percent' => isset($it->joined_fair_trade_percent) ? (int) $it->joined_fair_trade_percent : 90,
                    'artisan_id' => isset($it->joined_artisan_id) ? (int) $it->joined_artisan_id : null,
                    'artisan_name' => $it->joined_artisan_name ?? null,
                    'origin' => $it->joined_origin ?? null,
                ];
            })->values();

            // Artisan / Toko
            $resolvedArtisanId = ! empty($row->artisan_id)
                ? (int) $row->artisan_id
                : ($items->first()['artisan_id'] ?? null);
            $artisanObj = $resolvedArtisanId ? $artisansById->get($resolvedArtisanId) : null;
            $artisan = [
                'id' => $resolvedArtisanId,
                'name' => (string) ($artisanObj->name ?? $row->artisan_name ?? ($items->first()['artisan_name'] ?? 'Perajin Mitra UEMKAEM')),
                'workshop_name' => (string) ($artisanObj->workshop_name ?? $row->workshop_name ?? 'Sanggar Kriya Nusantara'),
                'location' => (string) ($artisanObj->location ?? ($items->first()['origin'] ?? 'Nusantara')),
                'is_verified' => $artisanObj ? (bool) ($artisanObj->is_verified ?? true) : true,
            ];

            // Produksi (PBI #19-#20)
            $productionStatus = $row->production_status ?? match (true) {
                in_array($rawStatus, ['in_production', 'processing'], true) => 'in_production',
                in_array($rawStatus, ['ready_to_ship', 'packed', 'shipped', 'in_transit', 'out_for_delivery', 'delivered', 'completed', 'finished'], true) => 'completed',
                $rawStatus === 'paid' => 'queued',
                default => null,
            };
            $production = [
                'status' => $productionStatus,
                'status_label' => match ($productionStatus) {
                    'queued' => 'Menunggu Antrean Sanggar',
                    'in_production' => 'Sedang Diproduksi Pengrajin',
                    'completed' => 'Selesai Diproduksi & Lolos Kurasi',
                    default => 'Belum Dimulai',
                },
                'notes' => $row->production_notes ?? $row->artisan_notes ?? null,
                'estimated_days' => $row->estimated_production_days ?? null,
                'started_at' => ! empty($row->production_started_at ?? null) ? Carbon::parse($row->production_started_at) : null,
                'completed_at' => ! empty($row->production_completed_at ?? null) ? Carbon::parse($row->production_completed_at) : null,
            ];

            // Pengiriman & Proof of Delivery (PBI #12-#14)
            $shipmentRow = collect($shipmentsByOrder->get($orderId, []))->first();
            $podPath = $shipmentRow->proof_of_delivery_path
                ?? $shipmentRow->proof_of_delivery
                ?? $shipmentRow->pod_photo
                ?? $row->proof_of_delivery_path
                ?? $row->proof_of_delivery
                ?? null;

            $shipping = [
                'courier' => $shipmentRow->courier ?? $shipmentRow->courier_name ?? $row->courier ?? $row->shipping_courier ?? null,
                'service' => $shipmentRow->service ?? $shipmentRow->shipping_service ?? $row->shipping_service ?? null,
                'tracking_number' => $shipmentRow->tracking_number ?? $shipmentRow->resi ?? $row->tracking_number ?? $row->resi ?? null,
                'status' => $shipmentRow->status ?? (in_array($rawStatus, ['shipped', 'in_transit', 'out_for_delivery', 'delivered', 'completed'], true) ? $rawStatus : null),
                'shipped_at' => ! empty($shipmentRow->shipped_at ?? $row->shipped_at ?? null)
                    ? Carbon::parse($shipmentRow->shipped_at ?? $row->shipped_at)
                    : null,
                'delivered_at' => ! empty($shipmentRow->delivered_at ?? $row->delivered_at ?? null)
                    ? Carbon::parse($shipmentRow->delivered_at ?? $row->delivered_at)
                    : null,
                'proof_of_delivery_path' => $podPath,
                'proof_of_delivery_url' => $this->resolvePublicFileUrl($podPath),
                'receiver_name' => $shipmentRow->receiver_name ?? $row->receiver_name ?? null,
                'delivery_notes' => $shipmentRow->notes ?? $shipmentRow->delivery_notes ?? $row->delivery_notes ?? null,
                'recipient_name' => $row->shipping_name ?? $row->recipient_name ?? null,
                'recipient_phone' => $row->shipping_phone ?? $row->recipient_phone ?? null,
                'address' => $row->shipping_address ?? $row->address ?? null,
            ];

            // Ringkasan biaya
            $totalAmount = (float) ($row->total_amount ?? 0);
            $shippingCost = isset($row->shipping_cost)
                ? (float) $row->shipping_cost
                : (isset($shipmentRow->shipping_cost) ? (float) $shipmentRow->shipping_cost : 0.0);
            $itemsSubtotal = $items->isNotEmpty()
                ? (float) $items->sum('subtotal')
                : max(0.0, $totalAmount - $shippingCost);
            $subtotal = isset($row->subtotal) ? (float) $row->subtotal : $itemsSubtotal;

            $amounts = [
                'subtotal' => $subtotal,
                'shipping_cost' => $shippingCost,
                'total_amount' => $totalAmount,
            ];

            // Status metadata & stepper 4 langkah
            $statusMeta = $this->buildStatusMeta($rawStatus);
            $stepper = $this->buildStepper($rawStatus);

            // Timeline riwayat status
            $timeline = collect();
            if ($includeFullTimeline) {
                $dbHistories = collect($historiesByOrder->get($orderId, []));
                if ($dbHistories->isNotEmpty()) {
                    $timeline = $dbHistories->map(function (object $h) {
                        $st = strtolower(trim((string) ($h->status ?? $h->to_status ?? '')));

                        return [
                            'status' => $st,
                            'status_label' => $this->buildStatusMeta($st)['label'],
                            'note' => (string) ($h->note ?? $h->notes ?? $h->description ?? 'Status pesanan diperbarui.'),
                            'actor_name' => (string) ($h->actor_name ?? $h->joined_actor_name ?? 'Sistem UEMKAEM'),
                            'actor_role' => (string) ($h->actor_role ?? $h->actor_type ?? ''),
                            'timestamp' => ! empty($h->created_at) ? Carbon::parse($h->created_at) : null,
                        ];
                    })->values();
                } else {
                    $timeline = $this->buildFallbackTimeline($row, $payments, $shipping, $completedAt, $artisan['name']);
                }
            }

            $isCompleted = in_array($rawStatus, self::COMPLETED_STATUSES, true);
            $isCancelled = in_array($rawStatus, self::STATUS_TAB_MAP['cancelled'], true);
            $canConfirmReceipt = in_array($rawStatus, self::CONFIRMABLE_STATUSES, true) && ! $isCompleted && ! $isCancelled;

            // Format ulasan (PBI #28)
            $orderReviews = collect($reviewsByOrder->get($orderId, []))
                ->filter(fn (object $r) => (int) $r->user_id === (int) $row->user_id)
                ->map(fn (object $r) => [
                    'id' => (int) $r->id,
                    'order_item_id' => isset($r->order_item_id) ? (int) $r->order_item_id : null,
                    'product_id' => isset($r->product_id) ? (int) $r->product_id : null,
                    'rating' => (int) $r->rating,
                    'comment' => (string) $r->comment,
                    'photo_path' => $r->photo_path ?? null,
                    'photo_url' => $this->resolvePublicFileUrl($r->photo_path ?? null),
                    'created_at' => ! empty($r->created_at) ? Carbon::parse($r->created_at) : null,
                ])
                ->values();

            $hasReviewed = $items->isNotEmpty()
                ? $orderReviews->count() >= $items->count()
                : $orderReviews->isNotEmpty();

            // Format dispute terkini (PBI #28)
            $orderDisputes = collect($disputesByOrder->get($orderId, []))
                ->filter(fn (Dispute $d) => (int) $d->user_id === (int) $row->user_id)
                ->values();
            /** @var Dispute|null $latestDisputeModel */
            $latestDisputeModel = $orderDisputes->first();
            $hasActiveDispute = $orderDisputes->contains(fn (Dispute $d) => $d->isActive());
            $formattedDispute = $latestDisputeModel ? $this->formatDisputeForOrder($latestDisputeModel, $orderId) : null;
            $canSubmitDispute = in_array($rawStatus, ['delivered', 'completed', 'finished'], true) && ! $hasActiveDispute;

            return [
                'id' => $orderId,
                'order_number' => $orderNumber,
                'checkout_group' => $checkoutGroup,
                'user_id' => (int) $row->user_id,
                'status' => $rawStatus,
                'status_meta' => $statusMeta,
                'stepper' => $stepper,
                'created_at' => $createdAt,
                'completed_at' => $completedAt,
                'artisan' => $artisan,
                'payment' => [
                    'latest' => $latestPayment,
                    'history' => $payments,
                    'is_rejected' => $isPaymentRejected,
                    'rejection_reason' => $isPaymentRejected ? ($latestPayment['rejection_reason'] ?? null) : null,
                    'needs_upload' => in_array($rawStatus, ['pending_payment', 'unpaid', 'awaiting_payment'], true) || $isPaymentRejected,
                    'reupload_url' => $paymentReuploadUrl,
                ],
                'production' => $production,
                'shipping' => $shipping,
                'items' => $items,
                'amounts' => $amounts,
                'timeline' => $timeline,
                'reviews' => $orderReviews,
                'has_reviewed' => $hasReviewed,
                'can_review' => $isCompleted && ! $hasReviewed,
                'dispute' => $formattedDispute,
                'has_active_dispute' => $hasActiveDispute,
                'can_submit_dispute' => $canSubmitDispute,
                'can_confirm_receipt' => $canConfirmReceipt,
                'is_completed' => $isCompleted,
                'is_cancelled' => $isCancelled,
                'urls' => [
                    'detail' => route('buyer.orders.show', $orderId),
                    'payment' => $paymentReuploadUrl,
                    'confirm_receipt' => route('buyer.orders.confirm-receipt', $orderId),
                    'reviews' => Route::has('buyer.orders.reviews.show') ? route('buyer.orders.reviews.show', $orderId) : null,
                    'store_review' => Route::has('buyer.orders.reviews.store') ? route('buyer.orders.reviews.store', $orderId) : null,
                    'dispute' => Route::has('buyer.orders.dispute.show') ? route('buyer.orders.dispute.show', $orderId) : null,
                    'store_dispute' => Route::has('buyer.orders.dispute.store') ? route('buyer.orders.dispute.store', $orderId) : null,
                ],
            ];
        });
    }

    /**
     * @return array<string, mixed>
     */
    private function formatDisputeForOrder(Dispute $dispute, int $orderId): array
    {
        $raw = $dispute->evidence_paths;
        $entries = [];
        if (is_array($raw) && ! empty($raw)) {
            foreach ($raw as $item) {
                if (is_array($item) && ! empty($item['path'])) {
                    $entries[] = $item;
                } elseif (is_string($item) && $item !== '') {
                    $entries[] = ['path' => $item, 'original_name' => basename($item), 'mime_type' => null, 'size' => null];
                }
            }
        } elseif (! empty($dispute->evidence_path)) {
            $entries[] = ['path' => (string) $dispute->evidence_path, 'original_name' => basename((string) $dispute->evidence_path), 'mime_type' => null, 'size' => null];
        }

        $evidences = [];
        foreach ($entries as $idx => $entry) {
            $mime = (string) ($entry['mime_type'] ?? '');
            $path = (string) ($entry['path'] ?? '');
            $isImage = str_starts_with($mime, 'image/') || preg_match('/\.(jpg|jpeg|png|webp)$/i', $path) === 1;
            $evidences[] = [
                'index' => $idx,
                'original_name' => $entry['original_name'] ?? basename($path),
                'mime_type' => $mime,
                'size' => isset($entry['size']) ? (int) $entry['size'] : null,
                'is_image' => $isImage,
                'preview_url' => Route::has('buyer.orders.dispute.evidence')
                    ? route('buyer.orders.dispute.evidence', ['order' => $orderId, 'index' => $idx, 'dispute_id' => $dispute->id])
                    : null,
                'download_url' => Route::has('buyer.orders.dispute.evidence')
                    ? route('buyer.orders.dispute.evidence', ['order' => $orderId, 'index' => $idx, 'dispute_id' => $dispute->id, 'download' => 1])
                    : null,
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
     * Mencatat riwayat perubahan status ke tabel `order_status_histories` (PBI #34) bila tabelnya sudah ada.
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
     * Menyusun timeline faktual dari timestamp yang tersedia bila tabel `order_status_histories` belum ada.
     *
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $payments
     * @param  array<string, mixed>  $shipping
     * @return \Illuminate\Support\Collection<int, array<string, mixed>>
     */
    private function buildFallbackTimeline(
        object $row,
        $payments,
        array $shipping,
        ?Carbon $completedAt,
        string $artisanName
    ) {
        $entries = [];

        if (! empty($row->created_at)) {
            $entries[] = [
                'status' => 'pending_payment',
                'status_label' => 'Pesanan Dibuat',
                'note' => 'Pesanan berhasil dibuat dan menunggu pembayaran.',
                'actor_name' => 'Pembeli',
                'actor_role' => 'buyer',
                'timestamp' => Carbon::parse($row->created_at),
            ];
        }

        foreach ($payments->reverse() as $p) {
            if ($p['created_at']) {
                $entries[] = [
                    'status' => 'payment_under_review',
                    'status_label' => 'Bukti Pembayaran Diunggah',
                    'note' => 'Pembeli mengunggah bukti transfer untuk diverifikasi admin.',
                    'actor_name' => 'Pembeli',
                    'actor_role' => 'buyer',
                    'timestamp' => $p['created_at'],
                ];
            }
            if ($p['verified_at']) {
                $approved = in_array($p['status'], ['approved', 'verified', 'paid'], true);
                $entries[] = [
                    'status' => $approved ? 'paid' : 'pending_payment',
                    'status_label' => $approved ? 'Pembayaran Disetujui' : 'Pembayaran Ditolak',
                    'note' => $approved
                        ? 'Bukti transfer diverifikasi & disetujui.'
                        : ('Bukti transfer ditolak: ' . ($p['rejection_reason'] ?: 'Mohon unggah ulang bukti pembayaran.')),
                    'actor_name' => $p['verifier_name'] ?: 'Admin UEMKAEM',
                    'actor_role' => 'admin',
                    'timestamp' => $p['verified_at'],
                ];
            }
        }

        if (! empty($shipping['shipped_at'])) {
            $entries[] = [
                'status' => 'shipped',
                'status_label' => 'Pesanan Dikirim',
                'note' => 'Pesanan diserahkan ke kurir' . (! empty($shipping['courier']) ? ' ' . $shipping['courier'] : '') . '.',
                'actor_name' => $artisanName,
                'actor_role' => 'artisan',
                'timestamp' => $shipping['shipped_at'],
            ];
        }

        if (! empty($shipping['delivered_at'])) {
            $entries[] = [
                'status' => 'delivered',
                'status_label' => 'Paket Tiba di Tujuan',
                'note' => 'Paket diterima di alamat tujuan' . (! empty($shipping['proof_of_delivery_url']) ? ' dengan foto proof of delivery.' : '.'),
                'actor_name' => ! empty($shipping['courier']) ? ('Kurir ' . $shipping['courier']) : 'Kurir',
                'actor_role' => 'courier',
                'timestamp' => $shipping['delivered_at'],
            ];
        }

        if ($completedAt) {
            $entries[] = [
                'status' => 'completed',
                'status_label' => 'Pesanan Selesai',
                'note' => 'Pembeli mengonfirmasi pesanan telah diterima dengan baik.',
                'actor_name' => 'Pembeli',
                'actor_role' => 'buyer',
                'timestamp' => $completedAt,
            ];
        }

        return collect($entries)
            ->sortByDesc(fn (array $e) => $e['timestamp']?->timestamp ?? 0)
            ->values();
    }

    private function resolveStatusGroup(string $rawStatus): string
    {
        $normalized = strtolower(trim($rawStatus));
        foreach (self::STATUS_TAB_MAP as $group => $statuses) {
            if (in_array($normalized, $statuses, true)) {
                return $group;
            }
        }

        return 'pending_payment';
    }

    /**
     * @return array{label: string, group: string, badge: string}
     */
    private function buildStatusMeta(string $rawStatus): array
    {
        $normalized = strtolower(trim($rawStatus));

        return match ($normalized) {
            'pending_payment', 'unpaid', 'awaiting_payment' => [
                'label' => 'Menunggu Pembayaran',
                'group' => 'pending_payment',
                'badge' => 'warning',
            ],
            'payment_under_review' => [
                'label' => 'Verifikasi Pembayaran',
                'group' => 'pending_payment',
                'badge' => 'warning',
            ],
            'paid', 'confirmed' => [
                'label' => 'Pembayaran Lunas',
                'group' => 'processing',
                'badge' => 'info',
            ],
            'processing', 'in_production' => [
                'label' => 'Dalam Produksi',
                'group' => 'processing',
                'badge' => 'info',
            ],
            'ready_to_ship', 'packed' => [
                'label' => 'Siap Dikirim',
                'group' => 'processing',
                'badge' => 'info',
            ],
            'shipped', 'in_transit', 'out_for_delivery' => [
                'label' => 'Dalam Pengiriman',
                'group' => 'shipped',
                'badge' => 'info',
            ],
            'delivered' => [
                'label' => 'Paket Tiba di Tujuan',
                'group' => 'shipped',
                'badge' => 'warning',
            ],
            'completed', 'finished' => [
                'label' => 'Pesanan Selesai',
                'group' => 'completed',
                'badge' => 'success',
            ],
            'disputed' => [
                'label' => 'Dalam Sengketa (Dispute)',
                'group' => 'completed',
                'badge' => 'danger',
            ],
            'cancelled', 'canceled', 'rejected', 'refunded' => [
                'label' => 'Dibatalkan',
                'group' => 'cancelled',
                'badge' => 'danger',
            ],
            default => [
                'label' => ucwords(str_replace('_', ' ', $normalized ?: 'pending')),
                'group' => $this->resolveStatusGroup($normalized),
                'badge' => 'neutral',
            ],
        };
    }

    /**
     * Menyusun 4 tahap progres horizontal: Pembayaran -> Produksi -> Pengiriman -> Selesai.
     *
     * @return list<array{key: string, label: string, state: string}>
     */
    private function buildStepper(string $rawStatus): array
    {
        $normalized = strtolower(trim($rawStatus));
        $isCancelled = in_array($normalized, self::STATUS_TAB_MAP['cancelled'], true);

        $currentStep = match (true) {
            in_array($normalized, ['completed', 'finished'], true) => 4,
            in_array($normalized, ['shipped', 'in_transit', 'out_for_delivery', 'delivered'], true) => 3,
            in_array($normalized, ['paid', 'confirmed', 'processing', 'in_production', 'ready_to_ship', 'packed'], true) => 2,
            default => 1,
        };

        $steps = [
            1 => ['key' => 'payment', 'label' => 'Pembayaran'],
            2 => ['key' => 'production', 'label' => 'Produksi'],
            3 => ['key' => 'shipping', 'label' => 'Pengiriman'],
            4 => ['key' => 'completed', 'label' => 'Selesai'],
        ];

        $result = [];
        foreach ($steps as $num => $step) {
            if ($isCancelled) {
                $state = $num === 1 ? 'cancelled' : 'upcoming';
            } elseif ($currentStep === 4) {
                $state = 'completed';
            } elseif ($num < $currentStep) {
                $state = 'completed';
            } elseif ($num === $currentStep) {
                $state = 'active';
            } else {
                $state = 'upcoming';
            }

            $result[] = [
                'key' => $step['key'],
                'label' => $step['label'],
                'state' => $state,
            ];
        }

        return $result;
    }

    private function firstExistingColumn(string $table, array $candidates): ?string
    {
        foreach ($candidates as $col) {
            if (Schema::hasColumn($table, $col)) {
                return $col;
            }
        }

        return null;
    }

    private function resolvePublicFileUrl(?string $path): ?string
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

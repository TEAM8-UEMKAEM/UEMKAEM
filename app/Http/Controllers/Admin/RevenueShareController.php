<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\RevenueShareStatus;
use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Models\ArtisanRevenueShare;
use App\Models\Order;
use App\Services\RevenueShareService;
use Illuminate\Http\Request;

class RevenueShareController extends Controller
{
    public function index(Request $request, RevenueShareService $service)
    {
        $query = ArtisanRevenueShare::with(['order.buyer', 'artisan', 'payout'])
            ->latest('calculated_at')
            ->latest('id');

        if ($request->filled('artisan_id')) {
            $query->where('artisan_id', (int) $request->input('artisan_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->input('status'));
        }

        $shares = $query->paginate(20)->withQueryString();

        $summary = [
            'total_gross' => (int) ArtisanRevenueShare::sum('gross_amount'),
            'total_refund_adjustment' => (int) ArtisanRevenueShare::sum('refund_adjustment'),
            'total_platform_fee' => (int) ArtisanRevenueShare::sum('platform_fee_amount'),
            'total_net_artisan' => (int) ArtisanRevenueShare::sum('net_artisan_amount'),
            'available_balance' => (int) ArtisanRevenueShare::where('status', RevenueShareStatus::AVAILABLE->value)
                ->sum('net_artisan_amount'),
        ];

        $completableOrders = Order::with(['buyer', 'items.artisan', 'artisan'])
            ->whereIn('status', [OrderStatus::PAID->value, OrderStatus::DELIVERED->value])
            ->latest()
            ->limit(15)
            ->get();

        $artisans = Artisan::orderBy('name')->get(['id', 'name', 'workshop_name']);
        $defaultFeePercent = $service->resolvePlatformFeePercent();

        return view('admin.revenue-shares.index', compact(
            'shares',
            'summary',
            'completableOrders',
            'artisans',
            'defaultFeePercent'
        ));
    }

    public function show(ArtisanRevenueShare $revenueShare)
    {
        $revenueShare->load([
            'order.buyer',
            'order.items.product',
            'order.disputes',
            'artisan',
            'payout',
        ]);

        return view('admin.revenue-shares.show', compact('revenueShare'));
    }

    public function completeOrder(Order $order, RevenueShareService $service)
    {
        $shares = $service->completeOrder($order);

        return redirect()
            ->route('admin.revenue-shares.index')
            ->with('success', "Pesanan #{$order->id} diselesaikan dan {$shares->count()} catatan bagi hasil artisan berhasil dihitung otomatis.");
    }

    public function recalculate(Order $order, RevenueShareService $service)
    {
        $shares = $service->calculateForOrder($order);

        if ($shares->isEmpty()) {
            return back()->with('error', "Pesanan #{$order->id} belum memenuhi syarat perhitungan bagi hasil (pastikan status selesai dan memiliki item artisan).");
        }

        return back()->with('success', "Bagi hasil untuk Pesanan #{$order->id} berhasil dihitung ulang ({$shares->count()} artisan).");
    }
}

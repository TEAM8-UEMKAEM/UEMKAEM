<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PayoutStatus;
use App\Enums\RevenueShareStatus;
use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Models\ArtisanPayout;
use App\Services\PayoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PayoutController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'all');

        $query = ArtisanPayout::with(['artisan', 'processor'])
            ->latest('id');

        if (in_array($status, [PayoutStatus::PENDING->value, PayoutStatus::PAID->value, PayoutStatus::REJECTED->value], true)) {
            $query->where('status', $status);
        }

        $payouts = $query->paginate(20)->withQueryString();

        $counts = [
            'all' => ArtisanPayout::count(),
            'pending' => ArtisanPayout::where('status', PayoutStatus::PENDING->value)->count(),
            'paid' => ArtisanPayout::where('status', PayoutStatus::PAID->value)->count(),
            'rejected' => ArtisanPayout::where('status', PayoutStatus::REJECTED->value)->count(),
        ];

        $totalDisbursed = (int) ArtisanPayout::where('status', PayoutStatus::PAID->value)->sum('amount');
        $totalPendingAmount = (int) ArtisanPayout::where('status', PayoutStatus::PENDING->value)->sum('amount');

        return view('admin.payouts.index', compact(
            'payouts',
            'status',
            'counts',
            'totalDisbursed',
            'totalPendingAmount'
        ));
    }

    public function create()
    {
        $artisans = Artisan::with(['revenueShares' => function ($q) {
            $q->where('status', RevenueShareStatus::AVAILABLE->value)
                ->where('net_artisan_amount', '>', 0);
        }])->orderBy('name')->get();

        return view('admin.payouts.create', compact('artisans'));
    }

    public function store(Request $request, PayoutService $service)
    {
        $data = $request->validate([
            'artisan_id' => ['required', 'integer', 'exists:artisans,id'],
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:50'],
            'bank_account_holder' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'revenue_share_ids' => ['nullable', 'array'],
            'revenue_share_ids.*' => ['integer'],
        ], [], [
            'artisan_id' => 'Artisan',
            'bank_name' => 'Nama bank',
            'bank_account_number' => 'Nomor rekening',
            'bank_account_holder' => 'Nama pemilik rekening',
            'notes' => 'Catatan',
        ]);

        $artisan = Artisan::findOrFail($data['artisan_id']);
        $payout = $service->createRequest($artisan, $data, $data['revenue_share_ids'] ?? null);

        return redirect()
            ->route('admin.payouts.show', $payout)
            ->with('success', "Pengajuan pencairan #{$payout->id} sebesar Rp " . number_format($payout->amount, 0, ',', '.') . ' berhasil dibuat.');
    }

    public function show(ArtisanPayout $payout)
    {
        $payout->load([
            'artisan.user',
            'processor',
            'revenueShares.order.disputes',
        ]);

        return view('admin.payouts.show', compact('payout'));
    }

    public function recordTransfer(Request $request, ArtisanPayout $payout, PayoutService $service)
    {
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:50'],
            'bank_account_holder' => ['required', 'string', 'max:120'],
            'transfer_reference' => ['required', 'string', 'max:120'],
            'transfer_date' => ['required', 'date', 'before_or_equal:today'],
            'transfer_proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'bank_name' => 'Nama bank',
            'bank_account_number' => 'Nomor rekening',
            'bank_account_holder' => 'Nama pemilik rekening',
            'transfer_reference' => 'Nomor referensi transfer',
            'transfer_date' => 'Tanggal transfer',
            'transfer_proof' => 'Bukti transfer',
            'notes' => 'Catatan',
        ]);

        $service->recordTransfer($payout, $data, $request->file('transfer_proof'), Auth::user());

        return redirect()
            ->route('admin.payouts.show', $payout)
            ->with('success', "Detail transfer dan bukti pencairan #{$payout->id} berhasil dicatat.");
    }

    public function reject(Request $request, ArtisanPayout $payout, PayoutService $service)
    {
        $data = $request->validate([
            'rejection_reason' => ['required', 'string', 'min:5', 'max:1000'],
        ], [], [
            'rejection_reason' => 'Alasan penolakan',
        ]);

        $service->reject($payout, $data['rejection_reason'], Auth::user());

        return redirect()
            ->route('admin.payouts.show', $payout)
            ->with('success', "Pengajuan pencairan #{$payout->id} ditolak dan saldo bagi hasil dikembalikan ke status tersedia.");
    }
}

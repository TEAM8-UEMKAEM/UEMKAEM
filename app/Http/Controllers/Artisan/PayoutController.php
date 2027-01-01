<?php

namespace App\Http\Controllers\Artisan;

use App\Enums\PayoutStatus;
use App\Enums\RevenueShareStatus;
use App\Http\Controllers\Controller;
use App\Models\Artisan;
use App\Services\PayoutService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PayoutController extends Controller
{
    public function index()
    {
        /** @var Artisan $artisan */
        $artisan = Auth::user()->artisan;

        $revenueShares = $artisan->revenueShares()
            ->with(['order', 'payout'])
            ->latest('calculated_at')
            ->latest('id')
            ->paginate(15, ['*'], 'shares_page');

        $payouts = $artisan->payouts()
            ->with('processor')
            ->paginate(10, ['*'], 'payouts_page');

        $summary = [
            'available' => (int) $artisan->revenueShares()
                ->where('status', RevenueShareStatus::AVAILABLE->value)
                ->sum('net_artisan_amount'),
            'reserved' => (int) $artisan->revenueShares()
                ->where('status', RevenueShareStatus::RESERVED->value)
                ->sum('net_artisan_amount'),
            'paid' => (int) $artisan->payouts()
                ->where('status', PayoutStatus::PAID->value)
                ->sum('amount'),
        ];

        return view('artisan.earnings.index', compact('artisan', 'revenueShares', 'payouts', 'summary'));
    }

    public function store(Request $request, PayoutService $service)
    {
        /** @var Artisan $artisan */
        $artisan = Auth::user()->artisan;

        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'bank_account_number' => ['required', 'string', 'max:50'],
            'bank_account_holder' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [], [
            'bank_name' => 'Nama bank',
            'bank_account_number' => 'Nomor rekening',
            'bank_account_holder' => 'Nama pemilik rekening',
            'notes' => 'Catatan',
        ]);

        $payout = $service->createRequest($artisan, $data);

        return redirect()
            ->route('artisan.earnings.index')
            ->with('success', "Pengajuan pencairan #{$payout->id} sebesar Rp " . number_format($payout->amount, 0, ',', '.') . ' berhasil dikirim ke admin.');
    }
}

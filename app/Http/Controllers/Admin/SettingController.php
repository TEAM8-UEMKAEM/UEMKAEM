<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Services\PriceCheckService;
use App\Services\RevenueShareService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SettingController extends Controller
{
    public function edit()
    {
        return view('admin.settings.edit', [
            'rate' => Setting::getValue(PriceCheckService::LABOR_RATE_KEY),
            'platformFeePercent' => Setting::getValue(
                RevenueShareService::PLATFORM_FEE_KEY,
                (string) RevenueShareService::DEFAULT_PLATFORM_FEE_PERCENT
            ),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'labor_hourly_rate' => ['required', 'integer', 'min:1', 'max:10000000'],
            'platform_fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ], [
            'labor_hourly_rate.min' => 'Tarif upah per jam harus lebih dari 0.',
        ]);

        DB::transaction(function () use ($data) {
            $key = PriceCheckService::LABOR_RATE_KEY;
            $old = Setting::getValue($key);
            $new = (string) $data['labor_hourly_rate'];

            if ($old !== $new) {
                $setting = Setting::setValue($key, $new);
                AuditLogger::record($setting, $old === null ? 'created' : 'updated',
                    $old === null ? null : [$key => (int) $old], [$key => (int) $new]);
            }

            if (array_key_exists('platform_fee_percent', $data) && $data['platform_fee_percent'] !== null && $data['platform_fee_percent'] !== '') {
                $feeKey = RevenueShareService::PLATFORM_FEE_KEY;
                $oldFee = Setting::getValue($feeKey);
                $newFee = (string) round((float) $data['platform_fee_percent'], 2);

                if ($oldFee !== $newFee) {
                    $feeSetting = Setting::setValue($feeKey, $newFee);
                    AuditLogger::record(
                        $feeSetting,
                        $oldFee === null ? 'created' : 'updated',
                        $oldFee === null ? null : [$feeKey => (float) $oldFee],
                        [$feeKey => (float) $newFee]
                    );
                }
            }
        });

        return redirect()->route('admin.settings.edit')->with('success', 'Pengaturan tarif dan biaya platform disimpan.');
    }
}

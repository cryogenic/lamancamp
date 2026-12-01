<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Services\ToyyibPayService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(ToyyibPayService $gateway)
    {
        return view('admin.settings', [
            'mode' => $gateway->mode(),
            'sandboxSecret' => AppSetting::get('toyyibpay_sandbox_secret', config('toyyibpay.sandbox.secret')),
            'sandboxCategory' => AppSetting::get('toyyibpay_sandbox_category', config('toyyibpay.sandbox.category')),
            'liveSecret' => AppSetting::get('toyyibpay_live_secret', config('toyyibpay.live.secret')),
            'liveCategory' => AppSetting::get('toyyibpay_live_category', config('toyyibpay.live.category')),
            'feePercent' => AppSetting::get('platform_fee_percent', 0),
            'feeFixed' => AppSetting::get('platform_fee_fixed', 0),
            'configured' => $gateway->isConfigured(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'mode' => ['required', 'in:sandbox,live'],
            'sandbox_secret' => ['nullable', 'string', 'max:255'],
            'sandbox_category' => ['nullable', 'string', 'max:100'],
            'live_secret' => ['nullable', 'string', 'max:255'],
            'live_category' => ['nullable', 'string', 'max:100'],
            'fee_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'fee_fixed' => ['nullable', 'numeric', 'min:0'],
        ]);

        AppSetting::set('toyyibpay_mode', $data['mode']);
        AppSetting::set('toyyibpay_sandbox_secret', $data['sandbox_secret'], true);
        AppSetting::set('toyyibpay_sandbox_category', $data['sandbox_category'], true);
        AppSetting::set('toyyibpay_live_secret', $data['live_secret'], true);
        AppSetting::set('toyyibpay_live_category', $data['live_category'], true);
        AppSetting::set('platform_fee_percent', $data['fee_percent'] ?? 0);
        AppSetting::set('platform_fee_fixed', $data['fee_fixed'] ?? 0);

        AuditLog::create([
            'actor_id' => auth()->id(),
            'action' => 'settings_updated',
            'description' => 'ToyyibPay mode set to '.$data['mode'],
            'meta' => ['fee_percent' => $data['fee_percent'] ?? 0, 'fee_fixed' => $data['fee_fixed'] ?? 0],
            'ip' => $request->ip(),
        ]);

        return back()->with('success', __('common.saved'));
    }
}

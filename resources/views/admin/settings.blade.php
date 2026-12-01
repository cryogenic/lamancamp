@extends('layouts.dashboard')
@section('title', __('nav.settings'))

@section('content')
    <div class="grid grid-2">
        <form method="POST" action="{{ route('admin.settings.update') }}" class="card card-pad">
            @csrf
            <div class="eyebrow">ToyyibPay</div>
            <h3>{{ __('admin.payment_settings') }}</h3>

            <div class="field mt-2">
                <label class="label">{{ __('admin.gateway_mode') }}</label>
                <select name="mode" class="input">
                    <option value="sandbox" {{ $mode === 'sandbox' ? 'selected' : '' }}>Sandbox (dev)</option>
                    <option value="live" {{ $mode === 'live' ? 'selected' : '' }}>Live</option>
                </select>
                <div class="error">{{ __('admin.mode_hint') }}</div>
            </div>

            <div class="divider"></div>
            <h4>Sandbox</h4>
            <div class="field"><label class="label">User Secret Key</label><input name="sandbox_secret" class="input" value="{{ $sandboxSecret }}" autocomplete="off"></div>
            <div class="field"><label class="label">Category Code</label><input name="sandbox_category" class="input" value="{{ $sandboxCategory }}" autocomplete="off"></div>

            <div class="divider"></div>
            <h4>Live</h4>
            <div class="field"><label class="label">User Secret Key</label><input name="live_secret" class="input" value="{{ $liveSecret }}" autocomplete="off"></div>
            <div class="field"><label class="label">Category Code</label><input name="live_category" class="input" value="{{ $liveCategory }}" autocomplete="off"></div>

            <div class="divider"></div>
            <div class="grid grid-2">
                <div class="field"><label class="label">{{ __('admin.fee_percent') }}</label><input type="number" step="0.01" name="fee_percent" class="input" value="{{ $feePercent }}"></div>
                <div class="field"><label class="label">{{ __('admin.fee_fixed') }}</label><input type="number" step="0.01" name="fee_fixed" class="input" value="{{ $feeFixed }}"></div>
            </div>

            <button class="btn btn-gold btn-block">{{ __('common.save') }}</button>
        </form>

        <div class="card card-pad">
            <div class="eyebrow">{{ __('admin.status') }}</div>
            <h3>{{ __('admin.gateway_status') }}</h3>
            <div class="flash {{ $configured ? 'flash-success' : 'flash-error' }} mt-2">
                {{ $configured ? __('admin.gateway_ready', ['mode' => strtoupper($mode)]) : __('admin.gateway_missing') }}
            </div>
            <h4 class="mt-3">{{ __('admin.callback_note_title') }}</h4>
            <p class="text-muted" style="font-size:13px;">{{ __('admin.callback_note') }}</p>
            <code style="display:block;padding:12px;background:var(--paper);border-radius:8px;word-break:break-all;">{{ route('payments.callback') }}</code>
            <p class="text-muted mt-2" style="font-size:12px;">{{ __('admin.hash_note') }}</p>
        </div>
    </div>
@endsection

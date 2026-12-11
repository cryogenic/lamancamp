@extends('layouts.app')
@section('title', 'Cart')

@section('content')
    <section class="section" style="padding-top:48px;">
        <div class="container">
            <h2>{{ __('cart.title') ?? 'Cart' }}</h2>
            @if (session('success'))<div class="flash success">{{ session('success') }}</div>@endif
            @if (session('error'))<div class="flash error">{{ session('error') }}</div>@endif

            @if (empty($items))
                <div class="card card-pad">{{ __('cart.empty') }}</div>
            @else
                @php
                    $cartFullTotal = 0.0;
                    $cartDepositTotal = 0.0;
                    $canPayDeposit = false;
                @endphp
                <div class="card card-pad">
                    @foreach ($items as $index => $item)
                        @php
                            $lot = $lots[$index] ?? null;
                            $site = $lot?->campsite;
                            $nights = max(1, \Carbon\Carbon::parse($item['check_in'])->diffInDays(\Carbon\Carbon::parse($item['check_out'])));
                            $subtotal = $lot ? $nights * (float) $lot->price_per_night : 0.0;
                            $itemDeposit = ($lot && $site) ? $site->depositAmountFor($lot, $subtotal) : 0.0;
                            $itemTotal = ($lot && $site) ? $site->totalFor($lot, $subtotal) : 0.0;
                            $itemAllowsDeposit = ($lot && $site) ? $site->allowsDepositChoice($lot) : false;
                            if ($itemAllowsDeposit) {
                                $canPayDeposit = true;
                            }
                            $cartFullTotal += $itemTotal;
                            $cartDepositTotal += $itemAllowsDeposit ? min($itemTotal, $itemDeposit) : $itemTotal;
                        @endphp
                        <div style="border-bottom:1px solid var(--border);padding:14px 0;">
                            <div class="flex-between wrap">
                                <div>
                                    <strong>{{ $lot?->name }}</strong>
                                    <div class="text-muted" style="font-size:13px;">{{ $site?->name }} · {{ $lot?->code }}</div>
                                </div>
                                <form method="POST" action="{{ route('cart.remove', $index) }}">
                                    @csrf
                                    <button class="btn btn-danger btn-sm">{{ __('common.delete') }}</button>
                                </form>
                            </div>
                            <form method="POST" action="{{ route('cart.update', $index) }}" class="grid grid-3 mt-2">
                                @csrf
                                <div class="field"><label class="label">{{ __('booking.check_in') }}</label><input type="date" name="check_in" class="input" value="{{ $item['check_in'] }}" min="{{ now()->toDateString() }}" required></div>
                                <div class="field"><label class="label">{{ __('booking.check_out') }}</label><input type="date" name="check_out" class="input" value="{{ $item['check_out'] }}" min="{{ now()->addDay()->toDateString() }}" required></div>
                                <div class="field"><label class="label">{{ __('booking.guests') }}</label><input type="number" name="guests" class="input" min="1" max="{{ $lot?->capacity }}" value="{{ $item['guests'] }}" required></div>
                                <div style="grid-column:1/-1;"><button class="btn btn-ghost btn-sm">{{ __('common.save') }}</button></div>
                            </form>
                            @if ($lot)
                                <div class="flex-between wrap text-muted" style="font-size:13px;margin-top:8px;">
                                    <span>
                                        RM{{ number_format($lot->price_per_night, 2) }} / {{ __('campsite.night') }} · {{ $nights }} {{ __('booking.nights') }} · {{ $lot->capacity }} {{ __('campsite.guests') }} max
                                        @if ($site && ($depositLabel = $site->depositSummaryLabel($lot)))
                                            · <strong style="color:#8a6416;">{{ $depositLabel }}</strong>
                                        @endif
                                    </span>
                                    <strong>{{ __('booking.total') }}: RM{{ number_format($itemTotal, 2) }}</strong>
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="card card-pad mt-2">
                    <form method="POST" action="{{ route('cart.checkout') }}" id="cart-checkout-form">
                        @csrf
                        @if ($canPayDeposit)
                            <div class="field">
                                <label class="label">{{ __('booking.payment_option') }}</label>
                                <div class="grid grid-2">
                                    <label class="checkbox-item" style="cursor:pointer;justify-content:space-between;">
                                        <span>
                                            <input type="radio" name="payment_option" value="full" checked>
                                            <strong>{{ __('booking.pay_full') }}</strong>
                                        </span>
                                        <span>RM{{ number_format($cartFullTotal, 2) }}</span>
                                    </label>
                                    <label class="checkbox-item" style="cursor:pointer;justify-content:space-between;">
                                        <span>
                                            <input type="radio" name="payment_option" value="deposit">
                                            <strong>{{ __('booking.pay_deposit_only') }}</strong>
                                        </span>
                                        <span>RM{{ number_format($cartDepositTotal, 2) }}</span>
                                    </label>
                                </div>
                                <div class="text-muted mt-1" style="font-size:12px;">{{ __('booking.pay_deposit_hint') }}</div>
                            </div>
                        @endif
                        <div class="flex-between wrap" style="gap:10px;">
                            <button type="submit" form="cart-clear-form" class="btn btn-ghost">{{ __('cart.clear') ?? 'Clear cart' }}</button>
                            <button type="submit" class="btn btn-gold">{{ __('cart.checkout') ?? 'Checkout' }}</button>
                        </div>
                    </form>
                    <form method="POST" action="{{ route('cart.clear') }}" id="cart-clear-form" hidden>@csrf</form>
                </div>
            @endif
        </div>
    </section>
@endsection

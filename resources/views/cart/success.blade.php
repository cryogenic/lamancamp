@extends('layouts.app')
@section('title', __('cart.success_title'))

@section('content')
    <section class="section" style="padding-top:48px;">
        <div class="container-narrow">
            <h2>{{ __('cart.success_title') }}</h2>
            <p class="text-muted">{{ __('booking.created') }}</p>

            @php
            $cartPayableTotal = $bookings->sum(fn ($booking) => $booking->payableAmount());
            $billCode = $bookings->first()?->toyyibpay_bill_code;
            $hasUnpaid = $bookings->contains(fn ($booking) => ! $booking->isPaid());
        @endphp

            @foreach ($bookings as $booking)
                <div class="card card-pad mt-2">
                    <div class="flex-between wrap">
                        <div>
                            <strong>{{ $booking->lot?->name }}</strong>
                            <div class="text-muted" style="font-size:13px;">{{ $booking->campsite?->name }} · {{ $booking->reference }}</div>
                            <div class="text-muted" style="font-size:13px;">{{ $booking->check_in->format('d M Y') }} → {{ $booking->check_out->format('d M Y') }} · {{ $booking->guests }} {{ __('campsite.guests') }}</div>
                        </div>
                        <div style="text-align:right;">
                            <div class="text-gold" style="font-size:20px;font-weight:700;">RM{{ number_format($booking->payableAmount(), 2) }}</div>
                            @if ($booking->payableAmount() < (float) $booking->total)
                                <div class="text-muted" style="font-size:12px;">{{ __('booking.total') }}: RM{{ number_format($booking->total, 2) }}</div>
                            @endif
                            @if ($booking->isPaid())
                                <span class="badge badge-success">{{ $booking->paymentStatusLabel() }}</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach

            @if ($hasUnpaid)
                <div class="card card-pad mt-2" style="border:2px solid var(--gold-500,#c09030);">
                    <div class="flex-between wrap">
                        <strong>{{ __('cart.pay_all') ?? 'Pay for all bookings in one payment' }}</strong>
                        <div class="text-gold" style="font-size:22px;font-weight:700;">RM{{ number_format($cartPayableTotal, 2) }}</div>
                    </div>
                    @if (! $billCode)
                        <form method="POST" action="{{ route('cart.pay') }}" class="mt-2">
                            @csrf
                            <button class="btn btn-gold btn-block">{{ __('payment.pay_now') }}</button>
                        </form>
                    @else
                        <div class="flex wrap mt-2">
                            <a href="{{ $gateway->paymentUrl($billCode) }}" class="btn btn-gold">{{ __('payment.continue_to_gateway') }}</a>
                            <form method="POST" action="{{ route('payments.check-status', $bookings->first()) }}">
                                @csrf
                                <button class="btn btn-ghost">{{ __('payment.check_status') }}</button>
                            </form>
                        </div>
                        <div class="text-muted mt-1" style="font-size:12px;">{{ __('payment.bill_code') }}: <code>{{ $billCode }}</code></div>
                    @endif
                </div>
            @else
                <div class="flash flash-success mt-2">{{ __('payment.paid_thanks') }}</div>
            @endif

            <div class="mt-2">
                <a href="{{ route('home') }}" class="btn btn-ghost">{{ __('common.back') }}</a>
            </div>
        </div>
    </section>
@endsection

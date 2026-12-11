@extends('layouts.app')

@section('title', __('booking.detail_title'))

@section('content')
    <section class="section" style="padding-top:48px;">
        <div class="container-narrow">
            <div class="flex-between wrap">
                <div>
                    <div class="eyebrow">{{ $booking->reference }}</div>
                    <h2 class="mb-0">{{ $booking->campsite->name }}</h2>
                    <p class="text-muted">{{ $booking->lot->name }} · {{ $booking->check_in->format('d M Y') }} → {{ $booking->check_out->format('d M Y') }}</p>
                </div>
                <div class="flex wrap">
                    <span class="badge {{ $booking->isPaid() ? 'badge-success' : 'badge-warning' }}">{{ $booking->paymentStatusLabel() }}</span>
                    <span class="badge badge-gold">{{ $booking->statusLabel() }}</span>
                </div>
            </div>

            <div class="card card-pad mt-3">
                <h3>{{ __('booking.summary') }}</h3>
                <div class="flex-between"><span>{{ __('booking.nights') }}</span><strong>{{ $booking->nights }}</strong></div>
                <div class="flex-between"><span>{{ __('booking.guests') }}</span><strong>{{ $booking->guests }}</strong></div>
                <div class="flex-between"><span>{{ __('booking.rate_per_night') }}</span><strong>RM{{ number_format($booking->subtotal / max(1, $booking->nights), 2) }}</strong></div>
                <div class="flex-between"><span>{{ __('booking.deposit') }}</span><strong>RM{{ number_format($booking->deposit, 2) }}</strong></div>
                @if ($booking->fees > 0)
                    <div class="flex-between"><span>{{ __('booking.fees') }}</span><strong>RM{{ number_format($booking->fees, 2) }}</strong></div>
                @endif
                <div class="divider" style="margin:12px 0;"></div>
                <div class="flex-between"><span>{{ __('booking.total') }}</span><strong class="text-gold" style="font-size:24px;">RM{{ number_format($booking->total, 2) }}</strong></div>
                @if (! $booking->isPaid() && $booking->payment_option === 'deposit')
                    <div class="flex-between mt-1"><span>{{ __('booking.payable_now') }}</span><strong>RM{{ number_format($booking->payableAmount(), 2) }}</strong></div>
                @endif
                @if ($booking->isPaid() && $booking->balanceDue() > 0)
                    <div class="flex-between mt-1"><span>{{ __('payment.total_paid') }}</span><strong>RM{{ number_format($booking->paidAmount(), 2) }}</strong></div>
                    <div class="flex-between mt-1"><span>{{ __('booking.balance_due') }}</span><strong>RM{{ number_format($booking->balanceDue(), 2) }}</strong></div>
                @endif

                @if (! $booking->isPaid())
                    <div class="divider"></div>
                    @if (! $booking->toyyibpay_bill_code)
                        <form method="POST" action="{{ route('bookings.pay', $booking) }}">
                            @csrf
                            <button class="btn btn-gold btn-block">{{ __('payment.pay_now') }}</button>
                        </form>
                        <p class="text-muted text-center mt-1" style="font-size:12px;">{{ __('payment.sandbox_note') }}</p>
                    @else
                        <div class="flex wrap" style="margin-top:16px;">
                            <a href="{{ $gateway->paymentUrl($booking->toyyibpay_bill_code) }}" class="btn btn-gold">{{ __('payment.continue_to_gateway') }}</a>
                            <form method="POST" action="{{ route('payments.check-status', $booking) }}">
                                @csrf
                                <button class="btn btn-ghost">{{ __('payment.check_status') }}</button>
                            </form>
                        </div>
                        <div class="text-muted mt-1" style="font-size:12px;">{{ __('payment.bill_code') }}: <code>{{ $booking->toyyibpay_bill_code }}</code></div>
                    @endif
                @else
                    <div class="flash flash-success mt-2">{{ __('payment.paid_thanks') }}</div>
                    <div class="mt-2">
                        <a href="{{ route('bookings.receipt', $booking) }}" class="btn btn-gold">↓ {{ __('payment.download_receipt') }}</a>
                    </div>
                @endif
            </div>
        </div>
    </section>
@endsection

@extends('layouts.app')

@section('title', __('booking.create_title'))

@section('content')
    <section class="section" style="padding-top:48px;">
        <div class="container-narrow">
            <a href="{{ route('campsites.show', $campsite) }}" class="badge">← {{ $campsite->name }}</a>
            <div class="eyebrow mt-2">{{ $lot->name }}</div>
            <h2>{{ __('booking.create_title') }}</h2>

            <form method="POST" action="{{ route('bookings.store') }}" class="card card-pad mt-3">
                @csrf
                <input type="hidden" name="campsite_id" value="{{ $campsite->id }}">
                <input type="hidden" name="lot_id" value="{{ $lot->id }}">

                <div class="grid grid-2">
                    <div class="field">
                        <label class="label">{{ __('booking.check_in') }}</label>
                        <input type="date" name="check_in" id="check_in" class="input" value="{{ old('check_in', $checkIn->toDateString()) }}" min="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="field">
                        <label class="label">{{ __('booking.check_out') }}</label>
                        <input type="date" name="check_out" id="check_out" class="input" value="{{ old('check_out', $checkOut->toDateString()) }}" min="{{ now()->addDay()->toDateString() }}" required>
                    </div>
                </div>

                <div class="field">
                    <label class="label">{{ __('booking.guests') }}</label>
                    <input type="number" name="guests" class="input" min="1" max="{{ $lot->capacity }}" value="{{ old('guests', 2) }}" required>
                    <div class="error">{{ __('booking.capacity_hint', ['n' => $lot->capacity]) }}</div>
                </div>

                <div class="divider"></div>
                <div class="grid grid-2">
                    <div class="field">
                        <label class="label">{{ __('auth.name') }}</label>
                        <input name="guest_name" class="input" value="{{ old('guest_name', auth()->user()->name) }}" required>
                    </div>
                    <div class="field">
                        <label class="label">{{ __('auth.email') }}</label>
                        <input type="email" name="guest_email" class="input" value="{{ old('guest_email', auth()->user()->email) }}" required>
                    </div>
                </div>
                <div class="field">
                    <label class="label">{{ __('auth.phone') }}</label>
                    <input name="guest_phone" class="input" value="{{ old('guest_phone', auth()->user()->phone) }}">
                </div>
                <div class="field">
                    <label class="label">{{ __('common.description') }}</label>
                    <textarea name="notes" class="input">{{ old('notes') }}</textarea>
                </div>

                <div class="card card-pad" style="background:var(--paper);box-shadow:none;margin-bottom:20px;">
                    <div class="flex-between"><span>{{ __('booking.nights') }}</span><strong id="nights">{{ $nights }}</strong></div>
                    <div class="flex-between"><span>{{ __('booking.rate_per_night') }}</span><strong>RM{{ number_format($lot->price_per_night, 2) }}</strong></div>
                    <div class="flex-between"><span>{{ __('booking.deposit') }}</span><strong>RM{{ number_format($lot->deposit_amount, 2) }}</strong></div>
                    <div class="divider" style="margin:12px 0;"></div>
                    <div class="flex-between"><span>{{ __('booking.total') }}</span><strong class="text-gold" id="total" style="font-size:22px;">RM{{ number_format($subtotal + $lot->deposit_amount, 2) }}</strong></div>
                </div>

                <button class="btn btn-gold btn-block">{{ __('booking.continue_payment') }}</button>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    const rate = {{ $lot->price_per_night }};
    const deposit = {{ $lot->deposit_amount }};
    function refresh() {
        const a = new Date(document.getElementById('check_in').value);
        const b = new Date(document.getElementById('check_out').value);
        const nights = Math.max(0, Math.round((b - a) / 86400000));
        document.getElementById('nights').textContent = nights;
        document.getElementById('total').textContent = 'RM' + (nights * rate + deposit).toFixed(2);
    }
    document.getElementById('check_in').addEventListener('change', refresh);
    document.getElementById('check_out').addEventListener('change', refresh);
</script>
@endpush

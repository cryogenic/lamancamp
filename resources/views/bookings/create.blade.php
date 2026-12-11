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

                @if ($campsite->allowsDepositChoice($lot))
                    @php
                        $initialDepositPayable = min($total, $deposit);
                        $initialOption = old('payment_option', 'full');
                    @endphp
                    <div class="field">
                        <label class="label">{{ __('booking.payment_option') }}</label>
                        <div class="grid grid-2">
                            <label class="checkbox-item" style="cursor:pointer;justify-content:space-between;">
                                <span>
                                    <input type="radio" name="payment_option" value="full" {{ $initialOption === 'full' ? 'checked' : '' }}>
                                    <strong>{{ __('booking.pay_full') }}</strong>
                                </span>
                                <span id="option-full-amount">RM{{ number_format($total, 2) }}</span>
                            </label>
                            <label class="checkbox-item" style="cursor:pointer;justify-content:space-between;">
                                <span>
                                    <input type="radio" name="payment_option" value="deposit" {{ $initialOption === 'deposit' ? 'checked' : '' }}>
                                    <strong>{{ __('booking.pay_deposit_only') }}</strong>
                                </span>
                                <span id="option-deposit-amount">RM{{ number_format($initialDepositPayable, 2) }}</span>
                            </label>
                        </div>
                        <div class="text-muted mt-1" style="font-size:12px;">{{ __('booking.pay_deposit_hint') }}</div>
                    </div>
                @endif

                <div class="card card-pad" style="background:var(--paper);box-shadow:none;margin-bottom:20px;">
                    <div class="flex-between"><span>{{ __('booking.nights') }}</span><strong id="nights">{{ $nights }}</strong></div>
                    <div class="flex-between"><span>{{ __('booking.rate_per_night') }}</span><strong>RM{{ number_format($lot->price_per_night, 2) }}</strong></div>
                    <div class="flex-between"><span>{{ __('booking.deposit') }}@if ($campsite->depositMode() === 'half') (50%)@endif</span><strong id="deposit-display">RM{{ number_format($deposit, 2) }}</strong></div>
                    <div class="divider" style="margin:12px 0;"></div>
                    <div class="flex-between"><span>{{ __('booking.total') }}</span><strong id="total">RM{{ number_format($total, 2) }}</strong></div>
                    @if ($campsite->allowsDepositChoice($lot))
                        <div class="flex-between mt-1"><span>{{ __('booking.payable_now') }}</span><strong class="text-gold" id="pay-now" style="font-size:22px;">RM{{ number_format($initialOption === 'deposit' ? $initialDepositPayable : $total, 2) }}</strong></div>
                        <div class="flex-between mt-1" id="balance-row" style="{{ $initialOption === 'deposit' ? '' : 'display:none;' }}">
                            <span class="text-muted">{{ __('booking.balance_due') }}</span>
                            <strong id="balance-due">RM{{ number_format(max(0, $total - $initialDepositPayable), 2) }}</strong>
                        </div>
                    @endif
                </div>

                <button class="btn btn-gold btn-block">{{ __('booking.continue_payment') }}</button>
            </form>
        </div>
    </section>
@endsection

@push('scripts')
<script>
    const rate = {{ (float) $lot->price_per_night }};
    const fixedDeposit = {{ (float) $lot->deposit_amount }};
    const depositMode = @json($campsite->depositMode());

    function refresh() {
        const a = new Date(document.getElementById('check_in').value);
        const b = new Date(document.getElementById('check_out').value);
        const nights = Math.max(0, Math.round((b - a) / 86400000));
        const subtotal = nights * rate;
        const deposit = depositMode === 'half'
            ? Math.round(subtotal * 0.5 * 100) / 100
            : (depositMode === 'none' ? 0 : fixedDeposit);
        const total = depositMode === 'half' ? subtotal : subtotal + deposit;
        const depositPayable = Math.min(total, deposit);

        document.getElementById('nights').textContent = nights;
        document.getElementById('deposit-display').textContent = 'RM' + deposit.toFixed(2);
        document.getElementById('total').textContent = 'RM' + total.toFixed(2);

        const fullAmountEl = document.getElementById('option-full-amount');
        const depositAmountEl = document.getElementById('option-deposit-amount');
        if (fullAmountEl) fullAmountEl.textContent = 'RM' + total.toFixed(2);
        if (depositAmountEl) depositAmountEl.textContent = 'RM' + depositPayable.toFixed(2);

        const selected = document.querySelector('input[name="payment_option"]:checked')?.value || 'full';
        const payNowEl = document.getElementById('pay-now');
        const balanceRow = document.getElementById('balance-row');
        const balanceEl = document.getElementById('balance-due');

        if (payNowEl) {
            const payNow = selected === 'deposit' ? depositPayable : total;
            payNowEl.textContent = 'RM' + payNow.toFixed(2);
            if (balanceRow && balanceEl) {
                balanceRow.style.display = selected === 'deposit' ? 'flex' : 'none';
                balanceEl.textContent = 'RM' + Math.max(0, total - payNow).toFixed(2);
            }
        } else {
            document.getElementById('total').classList.add('text-gold');
            document.getElementById('total').style.fontSize = '22px';
        }
    }
    document.getElementById('check_in').addEventListener('change', refresh);
    document.getElementById('check_out').addEventListener('change', refresh);
    document.querySelectorAll('input[name="payment_option"]').forEach((el) => el.addEventListener('change', refresh));
    refresh();
</script>
@endpush

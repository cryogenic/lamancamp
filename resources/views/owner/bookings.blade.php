@extends('layouts.dashboard')
@section('title', __('nav.bookings'))

@section('content')
    @php
        $previousMonthDate = $calendarMonth->copy()->subMonth();
        $nextMonthDate = $calendarMonth->copy()->addMonth();
        $filterQuery = ['search' => $search, 'sort' => $sort];

        $occupiedDays = [];
        foreach ($bookings as $booking) {
            for ($date = $booking->check_in->copy(); $date->lt($booking->check_out); $date->addDay()) {
                $occupiedDays[$date->toDateString()][] = $booking;
            }
        }

        $yearOptions = range(now()->year - 5, now()->year + 5);
        $showManualForm = $errors->any() || old('lot_id') !== null;
    @endphp

    <div class="flex-between wrap" style="margin-bottom:16px;gap:12px;">
        <div>
            <p class="text-muted mb-0">{{ __('owner.bookings_subtitle') }}</p>
        </div>
        <button type="button" class="btn btn-gold" id="toggle-manual-booking" aria-expanded="{{ $showManualForm ? 'true' : 'false' }}" aria-controls="manual-booking-panel">+ {{ __('owner.manual_booking_btn') }}</button>
    </div>

    <div class="card card-pad" id="manual-booking-panel" style="margin-bottom:16px;" {{ $showManualForm ? '' : 'hidden' }}>
        <div class="flex-between wrap" style="margin-bottom:12px;gap:8px;">
            <div>
                <div class="eyebrow">{{ __('nav.bookings') }}</div>
                <h3 class="mb-0">{{ __('owner.manual_booking_title') }}</h3>
                <p class="text-muted mb-0" style="font-size:13px;">{{ __('owner.manual_booking_hint') }}</p>
            </div>
        </div>

        @if ($lots->isEmpty())
            <p class="text-muted mb-0">{{ __('owner.no_active_lots') }}</p>
        @else
            <form method="POST" action="{{ route('owner.bookings.store') }}" id="manual-booking-form">
                @csrf
                <div class="grid grid-3">
                    <div class="field">
                        <label class="label" for="manual-lot-id">{{ __('owner.select_lot') }}</label>
                        <select id="manual-lot-id" name="lot_id" class="input" required>
                            @foreach ($lots as $lot)
                                <option value="{{ $lot->id }}"
                                    data-price="{{ (float) $lot->price_per_night }}"
                                    data-deposit="{{ (float) $lot->deposit_amount }}"
                                    data-capacity="{{ $lot->capacity }}"
                                    {{ (string) old('lot_id') === (string) $lot->id ? 'selected' : '' }}>
                                    {{ $lot->code }} — {{ $lot->name ?: $lot->code }} (RM{{ number_format($lot->price_per_night, 2) }}/{{ __('booking.nights') }}, max {{ $lot->capacity }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="manual-check-in">{{ __('booking.check_in') }}</label>
                        <input id="manual-check-in" type="date" name="check_in" class="input" value="{{ old('check_in', now()->toDateString()) }}" required>
                    </div>
                    <div class="field">
                        <label class="label" for="manual-check-out">{{ __('booking.check_out') }}</label>
                        <input id="manual-check-out" type="date" name="check_out" class="input" value="{{ old('check_out', now()->addDay()->toDateString()) }}" required>
                    </div>
                </div>

                <div class="grid grid-4">
                    <div class="field">
                        <label class="label" for="manual-guest-name">{{ __('auth.name') }}</label>
                        <input id="manual-guest-name" type="text" name="guest_name" class="input" value="{{ old('guest_name') }}" required maxlength="120">
                    </div>
                    <div class="field">
                        <label class="label" for="manual-guest-email">{{ __('auth.email') }}</label>
                        <input id="manual-guest-email" type="email" name="guest_email" class="input" value="{{ old('guest_email') }}" required maxlength="150">
                    </div>
                    <div class="field">
                        <label class="label" for="manual-guest-phone">{{ __('auth.phone') }}</label>
                        <input id="manual-guest-phone" type="text" name="guest_phone" class="input" value="{{ old('guest_phone') }}" maxlength="30">
                    </div>
                    <div class="field">
                        <label class="label" for="manual-guests">{{ __('booking.guests') }}</label>
                        <input id="manual-guests" type="number" name="guests" class="input" value="{{ old('guests', 1) }}" min="1" required>
                    </div>
                </div>

                <div class="grid grid-4">
                    <div class="field">
                        <label class="label" for="manual-status">{{ __('common.status') }}</label>
                        <select id="manual-status" name="status" class="input" required>
                            @foreach (['confirmed', 'checked_in', 'pending_payment', 'completed'] as $statusOption)
                                <option value="{{ $statusOption }}" {{ old('status', 'confirmed') === $statusOption ? 'selected' : '' }}>{{ __('booking.status.'.$statusOption) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="manual-payment-status">{{ __('owner.payment_status') }}</label>
                        <select id="manual-payment-status" name="payment_status" class="input" required>
                            @foreach (['paid', 'deposit_paid', 'unpaid'] as $paymentOption)
                                <option value="{{ $paymentOption }}" {{ old('payment_status', 'paid') === $paymentOption ? 'selected' : '' }}>{{ __('booking.payment_status.'.$paymentOption) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label class="label" for="manual-deposit">{{ __('booking.deposit') }} (RM)</label>
                        <input id="manual-deposit" type="number" step="0.01" min="0" name="deposit" class="input" value="{{ old('deposit') }}" placeholder="0.00">
                    </div>
                    <div class="field">
                        <label class="label" for="manual-notes">{{ __('owner.notes') }}</label>
                        <input id="manual-notes" type="text" name="notes" class="input" value="{{ old('notes') }}" maxlength="1000" placeholder="{{ __('owner.notes_hint') }}">
                    </div>
                </div>

                <div class="flex-between wrap" style="gap:12px;padding-top:4px;">
                    <div class="text-muted" id="manual-booking-estimate" style="font-size:13.5px;"></div>
                    <div class="flex wrap" style="gap:8px;">
                        <button type="button" class="btn btn-ghost btn-sm" id="cancel-manual-booking">{{ __('common.cancel') }}</button>
                        <button type="submit" class="btn btn-gold">{{ __('owner.manual_booking_submit') }}</button>
                    </div>
                </div>
            </form>
        @endif
    </div>

    <form method="GET" action="{{ route('owner.bookings.index') }}" class="card card-pad" style="margin-bottom:16px;display:flex;flex-wrap:wrap;gap:10px;align-items:end;">
        <div class="field" style="min-width:110px;">
            <label class="label">{{ __('common.month') ?? 'Month' }}</label>
            <select name="month" class="input">
                @for ($m = 1; $m <= 12; $m++)
                    <option value="{{ $m }}" {{ $selectedMonth === $m ? 'selected' : '' }}>{{ \Carbon\Carbon::create(null, $m, 1)->format('F') }}</option>
                @endfor
            </select>
        </div>
        <div class="field" style="min-width:100px;">
            <label class="label">{{ __('common.year') ?? 'Year' }}</label>
            <select name="year" class="input">
                @foreach ($yearOptions as $yearOption)
                    <option value="{{ $yearOption }}" {{ $selectedYear === $yearOption ? 'selected' : '' }}>{{ $yearOption }}</option>
                @endforeach
            </select>
        </div>
        <div class="field" style="min-width:220px;flex:1;">
            <label class="label">{{ __('common.search') ?? 'Search' }}</label>
            <input type="text" name="search" class="input" value="{{ $search }}" placeholder="{{ __('common.search') ?? 'Reference, name, email, lot...' }}">
        </div>
        <div class="field" style="min-width:150px;">
            <label class="label">{{ __('common.sort') ?? 'Sort' }}</label>
            <select name="sort" class="input">
                <option value="date_desc" {{ $sort === 'date_desc' ? 'selected' : '' }}>{{ __('booking.check_in') }} ({{ __('common.latest') ?? 'latest' }})</option>
                <option value="date_asc" {{ $sort === 'date_asc' ? 'selected' : '' }}>{{ __('booking.check_in') }} ({{ __('common.earliest') ?? 'earliest' }})</option>
                <option value="status" {{ $sort === 'status' ? 'selected' : '' }}>{{ __('common.status') }}</option>
                <option value="name" {{ $sort === 'name' ? 'selected' : '' }}>{{ __('auth.name') }}</option>
                <option value="reference" {{ $sort === 'reference' ? 'selected' : '' }}>{{ __('admin.reference') }}</option>
                <option value="email" {{ $sort === 'email' ? 'selected' : '' }}>{{ __('auth.email') ?? 'Email' }}</option>
            </select>
        </div>
        <button class="btn btn-gold btn-sm">{{ __('common.apply') ?? 'Apply' }}</button>
    </form>

    <div class="card card-pad" style="margin-bottom:16px;">
        <div class="flex-between wrap" style="margin-bottom:12px;gap:8px;">
            <a href="{{ route('owner.bookings.index', array_merge($filterQuery, ['month' => $previousMonthDate->month, 'year' => $previousMonthDate->year])) }}" class="btn btn-ghost btn-sm">‹ {{ $previousMonthDate->format('M Y') }}</a>
            <h3 style="margin:0;">{{ $calendarMonth->format('F Y') }}</h3>
            <a href="{{ route('owner.bookings.index', array_merge($filterQuery, ['month' => $nextMonthDate->month, 'year' => $nextMonthDate->year])) }}" class="btn btn-ghost btn-sm">{{ $nextMonthDate->format('M Y') }} ›</a>
        </div>

        <div style="display:grid;grid-template-columns:repeat(7,minmax(0,1fr));gap:6px;">
            @foreach (['Sun','Mon','Tue','Wed','Thu','Fri','Sat'] as $dayName)
                <div style="text-align:center;font-weight:700;font-size:12px;padding:4px 0;">{{ $dayName }}</div>
            @endforeach

            @for ($blank = 0; $blank < $calendarMonth->dayOfWeek; $blank++)
                <div></div>
            @endfor

            @for ($day = 1; $day <= $calendarMonth->daysInMonth; $day++)
                @php
                    $date = $calendarMonth->copy()->day($day)->toDateString();
                    $dayBookings = $occupiedDays[$date] ?? [];
                @endphp
                <div style="min-height:92px;max-height:132px;overflow-y:auto;border:1px solid var(--border);border-radius:8px;padding:6px;{{ count($dayBookings) ? 'background:rgba(192,144,48,.08);' : '' }}">
                    <div style="font-weight:700;font-size:13px;margin-bottom:4px;">{{ $day }}</div>
                    @foreach ($dayBookings as $calendarBooking)
                        <div style="font-size:10px;line-height:1.3;margin-bottom:4px;padding:3px 4px;border-radius:5px;background:rgba(47,125,109,.14);">
                            <a href="{{ route('bookings.show', $calendarBooking) }}" onclick="openBookingLightbox(event, {{ $calendarBooking->id }})" style="font-weight:700;">{{ $calendarBooking->reference }}</a><br>
                            {{ $calendarBooking->lot->code }}
                        </div>
                    @endforeach
                </div>
            @endfor
        </div>
    </div>

    <div class="card">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>{{ __('admin.reference') }}</th><th>{{ __('auth.name') }}</th><th>{{ __('booking.check_in') }}</th><th>{{ __('booking.total') }}</th><th>{{ __('booking.payment_status.unpaid') }}</th><th>{{ __('common.actions') }}</th></tr></thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <td>
                                <a href="{{ route('bookings.show', $booking) }}" class="booking-ref-link" onclick="openBookingLightbox(event, {{ $booking->id }})"><strong>{{ $booking->reference }}</strong></a>
                                <div class="text-muted" style="font-size:12px;">{{ $booking->lot->name ?? $booking->lot->code }} · {{ $booking->lot->code }}</div>
                                <div class="text-muted" style="font-size:12px;">{{ $booking->guests }} {{ __('booking.guests') }}</div>
                            </td>
                            <td>{{ $booking->guest_name }}<div class="text-muted" style="font-size:12px;">{{ $booking->guest_email }}</div></td>
                            <td>{{ $booking->check_in->format('d M Y') }}<div class="text-muted" style="font-size:12px;">→ {{ $booking->check_out->format('d M Y') }}</div></td>
                            <td>
                                RM{{ number_format($booking->total, 2) }}
                                @if ($booking->balanceDue() > 0 && $booking->isPaid())
                                    <div class="text-muted" style="font-size:11.5px;">{{ __('booking.balance_due') }}: RM{{ number_format($booking->balanceDue(), 2) }}</div>
                                @endif
                            </td>
                            <td><span class="badge {{ $booking->isFullyPaid() ? 'badge-success' : ($booking->isPaid() ? 'badge-gold' : 'badge-warning') }}">{{ $booking->paymentStatusLabel() }}</span><div class="mt-1"><span class="badge badge-gold">{{ $booking->statusLabel() }}</span></div></td>
                            <td>
                                <form method="POST" action="{{ route('owner.bookings.status', $booking) }}" class="flex wrap">
                                    @csrf
                                    <select name="status" class="input" style="width:130px;">
                                        @foreach (['confirmed','checked_in','completed','cancelled','refunded'] as $status)
                                            <option value="{{ $status }}" {{ $booking->status === $status ? 'selected' : '' }}>{{ __('booking.status.'.$status) }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-ghost btn-sm">{{ __('common.save') }}</button>
                                    @if ($booking->isPaid())
                                        <a href="{{ route('bookings.receipt', $booking) }}" class="btn btn-gold btn-sm">↓ {{ __('payment.download_receipt') }}</a>
                                    @endif
                                </form>
                                @if (! $booking->isFullyPaid())
                                    <form method="POST" action="{{ route('owner.bookings.mark-paid', $booking) }}" class="mt-1">
                                        @csrf
                                        <button class="btn btn-ghost btn-sm">{{ __('owner.mark_paid_full') }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">{{ __('common.no_records') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @foreach ($bookings as $booking)
        <div id="booking-details-{{ $booking->id }}" hidden>
            <div class="booking-detail-grid">
                <div><span class="text-muted">{{ __('admin.reference') }}</span><br><strong>{{ $booking->reference }}</strong></div>
                <div><span class="text-muted">{{ __('nav.camp_lots') }}</span><br>{{ $booking->lot->name ?? $booking->lot->code }} ({{ $booking->lot->code }})</div>
                <div><span class="text-muted">{{ __('auth.name') }}</span><br>{{ $booking->guest_name }}</div>
                <div><span class="text-muted">{{ __('auth.email') ?? 'Email' }}</span><br>{{ $booking->guest_email }}</div>
                @if ($booking->guest_phone)
                    <div><span class="text-muted">{{ __('auth.phone') }}</span><br>{{ $booking->guest_phone }}</div>
                @endif
                @if ($booking->notes)
                    <div><span class="text-muted">{{ __('owner.notes') }}</span><br>{{ $booking->notes }}</div>
                @endif
                <div><span class="text-muted">{{ __('booking.check_in') }}</span><br>{{ $booking->check_in->format('d M Y') }}</div>
                <div><span class="text-muted">{{ __('booking.check_out') }}</span><br>{{ $booking->check_out->format('d M Y') }}</div>
                <div><span class="text-muted">{{ __('booking.nights') }}</span><br>{{ $booking->nights }}</div>
                <div><span class="text-muted">{{ __('booking.guests') }}</span><br>{{ $booking->guests }}</div>
                <div><span class="text-muted">Subtotal</span><br>RM{{ number_format($booking->subtotal, 2) }}</div>
                <div><span class="text-muted">{{ __('booking.deposit') }}</span><br>RM{{ number_format($booking->deposit, 2) }}</div>
                <div><span class="text-muted">{{ __('booking.fees') }}</span><br>RM{{ number_format($booking->fees, 2) }}</div>
                <div><span class="text-muted">{{ __('booking.total') }}</span><br><strong>RM{{ number_format($booking->total, 2) }}</strong></div>
                @if ($booking->balanceDue() > 0 && $booking->isPaid())
                    <div><span class="text-muted">{{ __('payment.total_paid') }}</span><br>RM{{ number_format($booking->paidAmount(), 2) }}</div>
                    <div><span class="text-muted">{{ __('booking.balance_due') }}</span><br><strong>RM{{ number_format($booking->balanceDue(), 2) }}</strong></div>
                @endif
                <div><span class="text-muted">{{ __('common.status') }}</span><br><span class="badge badge-gold">{{ $booking->statusLabel() }}</span></div>
                <div><span class="text-muted">{{ __('booking.payment_status.unpaid') }}</span><br><span class="badge {{ $booking->isPaid() ? 'badge-success' : 'badge-warning' }}">{{ $booking->paymentStatusLabel() }}</span></div>
            </div>
            @if ($booking->isPaid())
                <div class="mt-2">
                    <a href="{{ route('bookings.receipt', $booking) }}" class="btn btn-gold btn-sm">↓ {{ __('payment.download_receipt') }}</a>
                </div>
            @endif
        </div>
    @endforeach

    <div id="booking-lightbox" style="display:none;position:fixed;inset:0;z-index:1000;align-items:center;justify-content:center;padding:24px;">
        <div onclick="closeBookingLightbox()" style="position:absolute;inset:0;background:rgba(15,23,42,.55);"></div>
        <div style="position:relative;width:min(760px,100%);max-height:85vh;overflow:auto;background:#fff;border-radius:12px;padding:24px;box-shadow:0 20px 60px rgba(0,0,0,.25);">
            <button type="button" onclick="closeBookingLightbox()" style="position:absolute;top:12px;right:12px;border:0;background:transparent;font-size:24px;line-height:1;cursor:pointer;">&times;</button>
            <h3 style="margin-top:0;">{{ __('booking.detail_title') ?? 'Booking details' }}</h3>
            <div id="booking-lightbox-content"></div>
        </div>
    </div>

    <style>
        .booking-detail-grid { display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px; }
        .booking-detail-grid > div { padding:10px;border:1px solid var(--border);border-radius:8px; }
        @media (max-width:640px) { .booking-detail-grid { grid-template-columns:1fr; } }
    </style>

    <script>
        function openBookingLightbox(event, id) {
            event.preventDefault();
            const source = document.getElementById('booking-details-' + id);
            if (! source) return;
            document.getElementById('booking-lightbox-content').innerHTML = source.innerHTML;
            document.getElementById('booking-lightbox').style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
        function closeBookingLightbox() {
            document.getElementById('booking-lightbox').style.display = 'none';
            document.body.style.overflow = '';
        }
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape') closeBookingLightbox();
        });

        (() => {
            const toggleBtn = document.getElementById('toggle-manual-booking');
            const cancelBtn = document.getElementById('cancel-manual-booking');
            const panel = document.getElementById('manual-booking-panel');
            const lotSelect = document.getElementById('manual-lot-id');
            const checkInInput = document.getElementById('manual-check-in');
            const checkOutInput = document.getElementById('manual-check-out');
            const guestsInput = document.getElementById('manual-guests');
            const depositInput = document.getElementById('manual-deposit');
            const paymentStatusSelect = document.getElementById('manual-payment-status');
            const estimateEl = document.getElementById('manual-booking-estimate');
            const siteDepositMode = @json($campsite->depositMode());
            let depositManuallyEdited = @json(old('deposit') !== null && old('deposit') !== '');

            if (toggleBtn && panel) {
                const setPanelOpen = (open) => {
                    panel.hidden = !open;
                    toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
                };
                toggleBtn.addEventListener('click', () => setPanelOpen(panel.hidden));
                cancelBtn?.addEventListener('click', () => setPanelOpen(false));
            }

            const estimateLabel = @json(__('owner.estimated_total'));
            const nightsLabel = @json(__('booking.nights'));
            const depositLabel = @json(__('booking.deposit'));
            const balanceLabel = @json(__('booking.balance_due'));

            function defaultDeposit(price, fixedDeposit, nights) {
                const subtotal = nights * price;
                if (siteDepositMode === 'half') return Math.round(subtotal * 0.5 * 100) / 100;
                if (siteDepositMode === 'none') return 0;
                return fixedDeposit;
            }

            function updateEstimate(syncDeposit = false) {
                if (!lotSelect || !checkInInput || !checkOutInput || !estimateEl) return;
                const option = lotSelect.options[lotSelect.selectedIndex];
                if (!option) return;

                const price = parseFloat(option.dataset.price || '0');
                const fixedDeposit = parseFloat(option.dataset.deposit || '0');
                const capacity = parseInt(option.dataset.capacity || '1', 10);
                if (guestsInput) guestsInput.max = capacity;

                const start = checkInInput.value ? new Date(checkInInput.value) : null;
                const end = checkOutInput.value ? new Date(checkOutInput.value) : null;
                const nights = start && end ? Math.max(0, Math.round((end - start) / 86400000)) : 0;

                if (depositInput && (syncDeposit || !depositManuallyEdited)) {
                    depositInput.value = defaultDeposit(price, fixedDeposit, Math.max(1, nights)).toFixed(2);
                }

                if (nights < 1) {
                    estimateEl.textContent = '';
                    return;
                }

                const subtotal = nights * price;
                const deposit = depositInput && depositInput.value !== '' ? Math.max(0, parseFloat(depositInput.value) || 0) : defaultDeposit(price, fixedDeposit, nights);
                const total = siteDepositMode === 'half' ? subtotal : subtotal + deposit;
                const payStatus = paymentStatusSelect?.value || 'paid';
                const balance = payStatus === 'deposit_paid' ? Math.max(0, total - Math.min(total, deposit)) : 0;

                estimateEl.innerHTML = `${estimateLabel}: <strong>RM${total.toFixed(2)}</strong> (${nights} ${nightsLabel}${deposit > 0 ? ` · ${depositLabel}: RM${deposit.toFixed(2)}` : ''}${balance > 0 ? ` · ${balanceLabel}: RM${balance.toFixed(2)}` : ''})`;
            }

            depositInput?.addEventListener('input', () => {
                depositManuallyEdited = depositInput.value !== '';
                updateEstimate(false);
            });
            lotSelect?.addEventListener('change', () => {
                depositManuallyEdited = false;
                updateEstimate(true);
            });
            checkInInput?.addEventListener('change', () => updateEstimate(false));
            checkOutInput?.addEventListener('change', () => updateEstimate(false));
            paymentStatusSelect?.addEventListener('change', () => updateEstimate(false));
            updateEstimate(!depositManuallyEdited);
        })();
    </script>
@endsection
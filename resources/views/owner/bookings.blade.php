@extends('layouts.dashboard')
@section('title', __('nav.bookings'))

@section('content')
    <div class="card">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>{{ __('admin.reference') }}</th><th>{{ __('nav.camp_lots') }}</th><th>{{ __('auth.name') }}</th><th>{{ __('booking.check_in') }}</th><th>{{ __('booking.total') }}</th><th>{{ __('booking.payment_status.unpaid') }}</th><th>{{ __('common.actions') }}</th></tr></thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <td><strong>{{ $booking->reference }}</strong><div class="text-muted" style="font-size:12px;">{{ $booking->guests }} {{ __('booking.guests') }}</div></td>
                            <td>{{ $booking->lot->code }}</td>
                            <td>{{ $booking->guest_name }}<div class="text-muted" style="font-size:12px;">{{ $booking->guest_email }}</div></td>
                            <td>{{ $booking->check_in->format('d M Y') }}<div class="text-muted" style="font-size:12px;">→ {{ $booking->check_out->format('d M Y') }}</div></td>
                            <td>RM{{ number_format($booking->total, 2) }}</td>
                            <td><span class="badge {{ $booking->isPaid() ? 'badge-success' : 'badge-warning' }}">{{ $booking->paymentStatusLabel() }}</span><div class="mt-1"><span class="badge badge-gold">{{ $booking->statusLabel() }}</span></div></td>
                            <td>
                                <form method="POST" action="{{ route('owner.bookings.status', $booking) }}" class="flex wrap">
                                    @csrf
                                    <select name="status" class="input" style="width:130px;">
                                        @foreach (['confirmed','checked_in','completed','cancelled','refunded'] as $status)
                                            <option value="{{ $status }}" {{ $booking->status === $status ? 'selected' : '' }}>{{ __('booking.status.'.$status) }}</option>
                                        @endforeach
                                    </select>
                                    <button class="btn btn-ghost btn-sm">{{ __('common.save') }}</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted">{{ __('common.no_records') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

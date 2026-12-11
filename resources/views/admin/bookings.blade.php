@extends('layouts.dashboard')
@section('title', __('nav.bookings'))

@section('content')
    <div class="card">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>{{ __('admin.reference') }}</th><th>{{ __('admin.campsite') }}</th><th>{{ __('auth.name') }}</th><th>{{ __('booking.check_in') }}</th><th>{{ __('common.status') }}</th><th>{{ __('booking.total') }}</th></tr></thead>
                <tbody>
                    @forelse ($bookings as $booking)
                        <tr>
                            <td><a href="{{ route('bookings.show', $booking) }}"><strong>{{ $booking->reference }}</strong></a></td>
                            <td>{{ $booking->campsite->name }}<div class="text-muted" style="font-size:12px;">{{ $booking->lot->code }}</div></td>
                            <td>{{ $booking->guest_name }}</td>
                            <td>{{ $booking->check_in->format('d M Y') }}</td>
                            <td><span class="badge {{ $booking->isPaid() ? 'badge-success' : 'badge-warning' }}">{{ $booking->paymentStatusLabel() }}</span><br><span class="badge badge-gold" style="margin-top:4px;">{{ $booking->statusLabel() }}</span></td>
                            <td>
                                RM{{ number_format($booking->total, 2) }}
                                @if ($booking->isPaid())
                                    <div class="mt-1"><a href="{{ route('bookings.receipt', $booking) }}" class="btn btn-ghost btn-sm">↓ {{ __('payment.download_receipt') }}</a></div>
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
@endsection

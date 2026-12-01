@extends('layouts.dashboard')
@section('title', __('nav.overview'))

@section('content')
    <div class="grid grid-4">
        <div class="card stat"><div class="stat-icon">◉</div><div class="stat-label">{{ __('nav.owners') }}</div><div class="stat-value">{{ $owners }}</div></div>
        <div class="card stat"><div class="stat-icon">⌂</div><div class="stat-label">{{ __('admin.campsites') }}</div><div class="stat-value">{{ $campsites }} <small style="font-size:13px;color:var(--muted);font-weight:600;">/ {{ $published }} {{ __('common.active') }}</small></div></div>
        <div class="card stat"><div class="stat-icon">▤</div><div class="stat-label">{{ __('nav.bookings') }}</div><div class="stat-value">{{ $bookings }} <small style="font-size:13px;color:var(--muted);font-weight:600;">/ {{ $paidBookings }} {{ __('booking.payment_status.paid') }}</small></div></div>
        <div class="card stat"><div class="stat-icon">RM</div><div class="stat-label">{{ __('admin.revenue') }}</div><div class="stat-value">RM{{ number_format($revenue, 2) }}</div></div>
    </div>

    <div class="grid grid-2 mt-3">
        <div class="card card-pad">
            <div class="flex-between"><h3>{{ __('admin.recent_bookings') }}</h3><a href="{{ route('admin.bookings.index') }}" class="badge">{{ __('common.view') }} →</a></div>
            <div class="table-wrap mt-2">
                <table class="data">
                    <thead><tr><th>{{ __('admin.reference') }}</th><th>{{ __('admin.campsite') }}</th><th>{{ __('common.status') }}</th><th>{{ __('booking.total') }}</th></tr></thead>
                    <tbody>
                        @forelse ($recentBookings as $booking)
                            <tr>
                                <td><a href="{{ route('bookings.show', $booking) }}"><strong>{{ $booking->reference }}</strong></a></td>
                                <td>{{ $booking->campsite->name }}</td>
                                <td><span class="badge {{ $booking->isPaid() ? 'badge-success' : 'badge-warning' }}">{{ $booking->paymentStatusLabel() }}</span></td>
                                <td>RM{{ number_format($booking->total, 2) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-muted">{{ __('common.no_records') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card card-pad">
            <div class="flex-between"><h3>{{ __('admin.recent_campsites') }}</h3><a href="{{ route('admin.owners.index') }}" class="badge">{{ __('common.view') }} →</a></div>
            <div class="table-wrap mt-2">
                <table class="data">
                    <thead><tr><th>{{ __('admin.campsite') }}</th><th>{{ __('nav.owners') }}</th><th>{{ __('common.status') }}</th></tr></thead>
                    <tbody>
                        @forelse ($recentCampsites as $item)
                            <tr>
                                <td><strong>{{ $item->name }}</strong></td>
                                <td>{{ $item->owner->name }}</td>
                                <td><span class="badge {{ $item->status === 'published' ? 'badge-success' : 'badge-warning' }}">{{ $item->status }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-muted">{{ __('common.no_records') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="flash flash-warning mt-2" style="background:#fff4e2;color:#8a6416;border-color:#f6dfae;">
                {{ $revoked }} {{ __('admin.revoked_access_count') }}
            </div>
        </div>
    </div>
@endsection

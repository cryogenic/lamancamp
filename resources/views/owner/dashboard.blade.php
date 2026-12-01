@extends('layouts.dashboard')
@section('title', __('nav.overview'))

@section('content')
    @php $campsite = view()->shared('currentCampsite'); @endphp
    <div class="flex-between wrap mb-0">
        <div>
            <div class="eyebrow">{{ $campsite->status }}</div>
            <h2 class="mb-0">{{ $campsite->name }}</h2>
            <p class="text-muted">{{ $campsite->tagline }}</p>
        </div>
        @if ($campsite->status !== 'published')
            <a href="{{ route('owner.campsite.edit') }}" class="btn btn-gold">{{ __('owner.publish_cta') }}</a>
        @endif
    </div>

    <div class="grid grid-4 mt-2">
        <div class="card stat"><div class="stat-icon">◇</div><div class="stat-label">{{ __('nav.camp_lots') }}</div><div class="stat-value">{{ $lotsCount }}</div></div>
        <div class="card stat"><div class="stat-icon">✓</div><div class="stat-label">{{ __('common.active') }}</div><div class="stat-value">{{ $activeLots }}</div></div>
        <div class="card stat"><div class="stat-icon">▤</div><div class="stat-label">{{ __('nav.bookings') }}</div><div class="stat-value">{{ $bookingsCount }}</div></div>
        <div class="card stat"><div class="stat-icon">RM</div><div class="stat-label">{{ __('admin.revenue') }}</div><div class="stat-value">{{ number_format($revenue, 0) }}</div></div>
    </div>

    <div class="grid grid-2 mt-3">
        <div class="card card-pad">
            <h3>{{ __('map.title') }}</h3>
            <div class="mt-2">@include('partials.map-view', ['campsite' => $campsite, 'lots' => $campsite->lots()->with('category')->get(), 'interactive' => false])</div>
            <a href="{{ route('owner.map.edit') }}" class="btn btn-ghost btn-sm mt-2">{{ __('owner.edit_map') }} →</a>
        </div>
        <div class="card card-pad">
            <div class="flex-between"><h3>{{ __('admin.recent_bookings') }}</h3><a href="{{ route('owner.bookings.index') }}" class="badge">{{ __('common.view') }} →</a></div>
            <div class="table-wrap mt-2">
                <table class="data">
                    <thead><tr><th>{{ __('admin.reference') }}</th><th>{{ __('nav.camp_lots') }}</th><th>{{ __('common.status') }}</th></tr></thead>
                    <tbody>
                        @forelse ($bookings as $booking)
                            <tr><td><strong>{{ $booking->reference }}</strong></td><td>{{ $booking->lot->code }}</td><td><span class="badge {{ $booking->isPaid() ? 'badge-success' : 'badge-warning' }}">{{ $booking->paymentStatusLabel() }}</span></td></tr>
                        @empty
                            <tr><td colspan="3" class="text-muted">{{ __('common.no_records') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection

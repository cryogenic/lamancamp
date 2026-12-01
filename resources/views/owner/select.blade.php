@extends('layouts.dashboard')
@section('title', __('owner.select_title'))

@section('content')
    <div class="container-narrow" style="margin-inline:0;">
        <div class="eyebrow">{{ __('nav.owner_panel') }}</div>
        <h2>{{ __('owner.select_title') }}</h2>
        <p class="lead">{{ __('owner.select_desc') }}</p>
        <div class="grid grid-2 mt-3">
            @forelse ($campsites as $campsite)
                <a class="card card-pad" href="{{ route('owner.dashboard', ['campsite' => $campsite->slug]) }}">
                    <h3>{{ $campsite->name }}</h3>
                    <div class="meta mt-1">{{ $campsite->slug }}</div>
                    <span class="badge {{ $campsite->status === 'published' ? 'badge-success' : 'badge-warning' }} mt-2">{{ $campsite->status }}</span>
                </a>
            @empty
                <div class="card card-pad">{{ __('common.no_records') }}</div>
            @endforelse
        </div>
    </div>
@endsection

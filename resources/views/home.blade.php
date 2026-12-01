@extends('layouts.app')

@use('Illuminate\Support\Str')

@section('title', __('home.title'))
@section('description', __('meta.description'))

@section('content')
    <section class="hero">
        <div class="container flex" style="align-items:center;justify-content:space-between;gap:40px;">
            <div>
                <div class="eyebrow">{{ __('home.eyebrow') }}</div>
                <h1>{{ __('home.heading') }}</h1>
                <p>{{ __('home.subheading') }}</p>
                <div class="hero-actions">
                    <a href="#explore" class="btn btn-gold">{{ __('home.explore_button') }}</a>
                    <a href="{{ route('register.owner') }}" class="btn btn-ghost" style="background:rgba(255,255,255,.1);color:#fff;border-color:rgba(255,255,255,.3);">{{ __('nav.list_site') }}</a>
                </div>
                <div class="flex wrap mt-3" style="color:rgba(255,255,255,.7);font-size:13px;">
                    <span class="chip" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;"><span class="chip-dot"></span>{{ $campsites->count() }} {{ __('home.sites_live') }}</span>
                    <span class="chip" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;"><span class="chip-dot"></span>{{ $totalLots }} {{ __('home.lots_available') }}</span>
                    <span class="chip" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;"><span class="chip-dot"></span>{{ $totalOwners }} {{ __('home.owners') }}</span>
                </div>
            </div>
            <img class="hero-glow" src="{{ asset('assets/brand/logo.jfif') }}" alt="{{ config('app.name') }}">
        </div>
    </section>

    <section class="section" id="explore">
        <div class="container">
            <div class="section-head">
                <div>
                    <div class="eyebrow">{{ __('home.explore_eyebrow') }}</div>
                    <h2>{{ __('home.explore_heading') }}</h2>
                    <p class="lead">{{ __('home.explore_subheading') }}</p>
                </div>
            </div>

            @if ($campsites->isEmpty())
                <div class="card card-pad text-center">
                    <h3>{{ __('home.empty_title') }}</h3>
                    <p class="text-muted mb-0">{{ __('home.empty_desc') }}</p>
                </div>
            @else
                <div class="grid grid-3">
                    @foreach ($campsites as $campsite)
                        <a class="card campsite-card" href="{{ route('campsites.show', $campsite) }}">
                            <div class="campsite-card-cover">
                                @if ($campsite->images->isNotEmpty())
                                    <img src="{{ $campsite->images->first()->url() }}" alt="{{ $campsite->images->first()->alt ?: $campsite->name }}">
                                @elseif ($campsite->plan_path)
                                    <img src="{{ asset('storage/'.ltrim($campsite->plan_path, '/')) }}" alt="{{ $campsite->name }}">
                                @else
                                    <div style="width:100%;height:100%;display:grid;place-items:center;font-size:52px;font-weight:800;color:rgba(255,255,255,.16);letter-spacing:-.05em;">{{ strtoupper(substr($campsite->name, 0, 2)) }}</div>
                                @endif
                                <span class="badge badge-gold" style="position:absolute;right:14px;top:14px;background:#fff;">{{ $campsite->publishedLots->count() }} {{ __('home.lots_short') }}</span>
                            </div>
                            <div class="campsite-card-body">
                                <h3>{{ $campsite->name }}</h3>
                                <div class="meta">{{ __('home.by') }} {{ $campsite->owner->name }}</div>
                                <p class="text-muted" style="margin:12px 0 0;font-size:14px;">{{ Str::limit($campsite->tagline ?: $campsite->description ?: __('home.no_tagline'), 100) }}</p>
                                <div class="flex wrap mt-2" style="font-size:12px;color:var(--muted);">
                                    @if ($campsite->district || $campsite->state)
                                        <span>⌖ {{ $campsite->district }}{{ $campsite->district && $campsite->state ? ', ' : '' }}{{ $campsite->state }}</span>
                                    @endif
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="section" id="how" style="background:#fff;">
        <div class="container">
            <div class="section-head">
                <div>
                    <div class="eyebrow">{{ __('home.how_eyebrow') }}</div>
                    <h2>{{ __('home.how_heading') }}</h2>
                </div>
            </div>
            <div class="grid grid-3">
                @foreach (['one', 'two', 'three'] as $step)
                    <div class="card card-pad">
                        <div class="stat-icon">{{ $loop->iteration }}</div>
                        <h3 class="mt-2">{{ __('home.step_'.$step.'_title') }}</h3>
                        <p class="text-muted mb-0">{{ __('home.step_'.$step.'_desc') }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection

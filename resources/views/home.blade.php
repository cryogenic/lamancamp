@extends('layouts.app')

@use('Illuminate\Support\Str')

@section('title', __('home.title'))
@section('description', __('meta.description'))

@section('content')
    <section class="hero">
        <div class="container hero-inner">
            <div class="hero-copy">
                <div class="eyebrow">{{ __('home.eyebrow') }}</div>
                <h1>{{ __('home.heading') }}</h1>
                <p>{{ __('home.subheading') }}</p>
                <div class="hero-actions">
                    <a href="#explore" class="btn btn-gold">{{ __('home.explore_button') }}</a>
                    <a href="{{ route('register.owner') }}" class="btn btn-on-dark">{{ __('nav.list_site') }}</a>
                </div>
            </div>

            <div class="hero-visual">
                <div class="hero-card glass">
                    <div class="hero-card-head">{{ __('home.eyebrow') }}</div>
                    <div class="hero-metrics">
                        <div><strong>{{ $campsites->count() }}</strong><span>{{ __('home.sites_live') }}</span></div>
                        <div><strong>{{ $totalLots }}</strong><span>{{ __('home.lots_available') }}</span></div>
                        <div><strong>{{ $totalOwners }}</strong><span>{{ __('home.owners') }}</span></div>
                    </div>
                    <div class="hero-plan" aria-hidden="true">
                        @foreach ([['#c09030', 'A01'], ['#2f7d6d', 'A02'], ['#3c6e9f', 'A03'], ['#a8553a', 'B01'], ['#7a5c9e', 'B02'], ['#c06a2e', 'C01'], ['rgba(255,255,255,.13)', ''], ['rgba(255,255,255,.13)', '']] as $tile)
                            <span style="background:{{ $tile[0] }};">{{ $tile[1] }}</span>
                        @endforeach
                    </div>
                    <a href="#explore" class="hero-card-link">{{ __('home.explore_button') }} <span aria-hidden="true">→</span></a>
                </div>
            </div>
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
                <div class="grid campsite-grid">
                    @foreach ($campsites as $campsite)
                        <a class="card campsite-card" href="{{ route('campsites.show', $campsite) }}">
                            <div class="campsite-card-cover">
                                @php $coverImage = $campsite->mainImage(); @endphp
                                @if ($coverImage)
                                    <img src="{{ $coverImage->url() }}" alt="{{ $coverImage->alt ?: $campsite->name }}">
                                @elseif ($campsite->plan_path)
                                    <img src="{{ asset('storage/'.ltrim($campsite->plan_path, '/')) }}" alt="{{ $campsite->name }}">
                                @else
                                    <div style="width:100%;height:100%;display:grid;place-items:center;font-size:52px;font-weight:800;color:rgba(255,255,255,.16);letter-spacing:-.05em;">{{ strtoupper(substr($campsite->name, 0, 2)) }}</div>
                                @endif
                                <span class="badge badge-gold" style="position:absolute;right:14px;top:14px;background:#fff;">{{ $campsite->publishedLots->count() }} {{ __('home.lots_short') }}</span>
                            </div>
                            <div class="campsite-card-body">
                                <h3>{{ $campsite->name }}</h3>
                                <p class="text-muted" style="margin:2px 0 0;font-size:13.5px;">{{ Str::limit($campsite->tagline ?: $campsite->description ?: __('home.no_tagline'), 96) }}</p>
                                @if ($campsite->district || $campsite->state)
                                    <div class="meta" style="margin-top:auto;padding-top:8px;">
                                        <span>⌖ {{ $campsite->district }}{{ $campsite->district && $campsite->state ? ', ' : '' }}{{ $campsite->state }}</span>
                                    </div>
                                @endif
                            </div>
                            <div class="campsite-card-foot">
                                <span>{{ __('home.by') }} {{ $campsite->owner->name }}</span>
                                <span class="card-cta">{{ __('common.view') }} →</span>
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

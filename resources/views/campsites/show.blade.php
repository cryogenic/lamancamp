@extends('layouts.app')

@use('Illuminate\Support\Str')

@section('title', $campsite->name)
@section('description', $campsite->tagline ?: $campsite->description)

@section('content')
    <section class="hero" style="padding:74px 0 96px;border-radius:0 0 var(--radius-lg) var(--radius-lg);">
        @if ($campsite->images->isNotEmpty())
            <div class="hero-cover" aria-hidden="true">
                <img src="{{ $campsite->images->first()->url() }}" alt="">
            </div>
        @endif
        <div class="container">
            <a href="{{ route('home') }}" class="badge" style="background:rgba(255,255,255,.12);color:#fff;">← {{ __('common.back') }}</a>
            <div class="eyebrow mt-2">{{ $campsite->district ?: __('home.sites_live') }}</div>
            <h1>{{ $campsite->name }}</h1>
            @if ($campsite->tagline)
                <p style="font-size:20px;color:var(--gold-300);">{{ $campsite->tagline }}</p>
            @endif
            <div class="flex wrap mt-2" style="color:rgba(255,255,255,.75);font-size:14px;">
                @if ($campsite->state)<span class="chip" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;">⌖ {{ $campsite->state }}</span>@endif
                @if ($campsite->phone)<span class="chip" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;">☎ {{ $campsite->phone }}</span>@endif
                <span class="chip" style="background:rgba(255,255,255,.1);border-color:rgba(255,255,255,.2);color:#fff;">◇ {{ $lots->where('status','active')->count() }} {{ __('home.lots_short') }}</span>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            @if ($campsite->description)
                <div class="card card-pad mb-0" style="max-width:840px;">
                    <h2 style="font-size:24px;">{{ __('campsite.about') }}</h2>
                    <p class="text-muted mb-0" style="white-space:pre-line;">{{ $campsite->description }}</p>
                </div>
            @endif

            @if ($campsite->images->isNotEmpty())
                <div class="section-head mt-3">
                    <div>
                        <div class="eyebrow">{{ __('campsite.gallery_eyebrow') }}</div>
                        <h2>{{ __('campsite.gallery_title') }}</h2>
                    </div>
                </div>
                <div class="gallery-grid gallery-public">
                    @foreach ($campsite->images as $image)
                        <button type="button" class="gallery-item gallery-zoom" data-src="{{ $image->url() }}" data-caption="{{ $image->caption ?: $campsite->name }}">
                            <img src="{{ $image->url() }}" alt="{{ $image->alt ?: $campsite->name }}" loading="lazy">
                            @if ($image->caption)<span class="gallery-caption">{{ $image->caption }}</span>@endif
                        </button>
                    @endforeach
                </div>
            @endif

            <div class="section-head mt-3">
                <div>
                    <div class="eyebrow">{{ __('map.eyebrow') }}</div>
                    <h2>{{ __('map.title') }}</h2>
                    <p class="lead">{{ __('map.subtitle') }}</p>
                </div>
                @if ($campsite->plan_version > 1)
                    <span class="badge badge-gold">v{{ $campsite->plan_version }}</span>
                @endif
            </div>

            @include('partials.map-view', ['campsite' => $campsite, 'lots' => $lots, 'interactive' => true])

            <div class="section-head mt-3">
                <div>
                    <div class="eyebrow">{{ __('campsite.lots_eyebrow') }}</div>
                    <h2>{{ __('campsite.lots_title') }}</h2>
                </div>
                <div class="flex wrap">
                    @foreach ($categories as $category)
                        <span class="chip"><span class="chip-dot"></span>{{ $category->name }}</span>
                    @endforeach
                </div>
            </div>

            <div class="grid grid-3">
                @forelse ($lots as $lot)
                    <div class="card lot-card" id="lot-{{ $lot->id }}">
                        <img src="{{ $lot->photoUrl() }}" alt="{{ $lot->name }}" style="width:100%;height:160px;object-fit:cover;border-radius:10px;margin-bottom:12px;" loading="lazy">
                        <div class="flex-between wrap">
                            <span class="badge badge-gold">{{ $lot->category?->name ?: __('campsite.uncategorized') }}</span>
                            <span class="badge {{ $lot->status === 'active' ? 'badge-success' : 'badge-danger' }}">{{ $lot->status === 'active' ? __('common.active') : __('campsite.maintenance') }}</span>
                        </div>
                        <h3 class="mt-2">{{ $lot->name }}</h3>
                        <div class="meta">{{ $lot->code }} · {{ $lot->capacity }} {{ __('campsite.guests') }}@if ($lot->size_sqm) · {{ $lot->size_sqm }}@endif</div>
                        @if ($depositLabel = $campsite->depositSummaryLabel($lot))
                            <div class="text-muted" style="font-size:12.5px;margin-top:4px;font-weight:600;color:#8a6416;">{{ $depositLabel }}</div>
                        @endif
                        @if ($lot->description)<p class="text-muted" style="font-size:13px;margin:10px 0;">{{ Str::limit($lot->description, 130) }}</p>@endif
                        <div class="flex wrap" style="margin:12px 0;">
                            @foreach ($lot->facilities as $facility)
                                <span class="chip" style="font-size:11px;">@include('partials.facility-icon', ['icon' => $facility->icon]) {{ $facility->name }}</span>
                            @endforeach
                        </div>
                        <div class="flex-between" style="border-top:1px solid var(--border);padding-top:14px;">
                            <div class="lot-price">RM{{ number_format($lot->price_per_night, 2) }} <small>/ {{ __('campsite.night') }}</small></div>
                            @if ($lot->status === 'active')
                                <a class="btn btn-gold btn-sm" href="{{ route('bookings.create', [$campsite, $lot, 'check_in' => request('check_in', now()->addDay()->toDateString()), 'check_out' => request('check_out', now()->addDays(2)->toDateString())]) }}">{{ __('booking.book_now') }}</a>
                                @auth
                                    <form method="POST" action="{{ route('cart.add') }}" style="display:inline;">
                                        @csrf
                                        <input type="hidden" name="campsite_id" value="{{ $campsite->id }}">
                                        <input type="hidden" name="lot_id" value="{{ $lot->id }}">
                                        <input type="hidden" name="check_in" value="{{ request('check_in', now()->addDay()->toDateString()) }}">
                                        <input type="hidden" name="check_out" value="{{ request('check_out', now()->addDays(2)->toDateString()) }}">
                                        <input type="hidden" name="guests" value="2">
                                        <button class="btn btn-ghost btn-sm">{{ __('cart.add') ?? 'Add to cart' }}</button>
                                    </form>
                                @endauth
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="card card-pad">{{ __('common.no_records') }}</div>
                @endforelse
            </div>

            @if ($campsite->policies)
                <div class="card card-pad mt-3">
                    <h3>{{ __('campsite.policies') }}</h3>
                    <p class="text-muted mb-0" style="white-space:pre-line;">{{ $campsite->policies }}</p>
                </div>
            @endif
        </div>
    </section>

    <div class="lightbox" id="gallery-lightbox" aria-hidden="true">
        <button type="button" class="lightbox-close" aria-label="{{ __('common.cancel') }}">×</button>
        <img alt="">
        <div class="lightbox-caption"></div>
    </div>
@endsection

@push('scripts')
<script>
    window.lamanLotClick = function (id) {
        const el = document.getElementById('lot-' + id);
        if (el) el.scrollIntoView({ behavior: 'smooth', block: 'center' });
    };

    (() => {
        const box = document.getElementById('gallery-lightbox');
        if (!box) return;
        const image = box.querySelector('img');
        const caption = box.querySelector('.lightbox-caption');

        document.querySelectorAll('.gallery-zoom').forEach((button) => {
            button.addEventListener('click', () => {
                image.src = button.dataset.src;
                image.alt = button.dataset.caption;
                caption.textContent = button.dataset.caption;
                box.classList.add('open');
                box.setAttribute('aria-hidden', 'false');
            });
        });

        const close = () => {
            box.classList.remove('open');
            box.setAttribute('aria-hidden', 'true');
            image.removeAttribute('src');
        };

        box.querySelector('.lightbox-close').addEventListener('click', close);
        box.addEventListener('click', (event) => { if (event.target === box) close(); });
        document.addEventListener('keydown', (event) => { if (event.key === 'Escape') close(); });
    })();
</script>
@endpush

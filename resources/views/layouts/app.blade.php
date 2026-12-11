<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="@yield('description', __('meta.description'))">
    <title>@yield('title', config('app.name')) — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('assets/brand/logo.jfif') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v={{ filemtime(public_path('assets/css/app.css')) }}">
    @stack('styles')
</head>
<body>
    <nav class="site-nav">
        <div class="container site-nav-inner">
            <a href="{{ route('home') }}" class="brand">
                <img src="{{ asset('assets/brand/logo.jfif') }}" alt="{{ config('app.name') }}">
                <span class="brand-text">
                    <span class="brand-name">{{ config('app.name') }}</span>
                    <span class="brand-tag">{{ __('brand.tagline') }}</span>
                </span>
            </a>

            <div class="nav-links">
                <a href="{{ route('home') }}">{{ __('nav.explore') }}</a>
                <a href="{{ route('home') }}#how">{{ __('nav.how') }}</a>
                @auth
                    @if (auth()->user()->isOwner())
                        <a href="{{ route('owner.dashboard') }}">{{ __('nav.owner_dashboard') }}</a>
                    @endif
                    @if (auth()->user()->isSuperAdmin())
                        <a href="{{ route('admin.dashboard') }}">{{ __('nav.admin') }}</a>
                    @endif
                @endauth
            </div>

            <div class="nav-actions">
                <a href="{{ route('cart.index') }}" class="nav-cart" aria-label="Cart" style="position:relative;display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border-radius:999px;">
                    <span style="width:20px;height:20px;display:inline-flex;">@include('partials.icon', ['name' => 'cart'])</span>
                    @php $cartCount = count(session('cart', [])); @endphp
                    @if ($cartCount > 0)
                        <span style="position:absolute;top:2px;right:2px;min-width:16px;height:16px;padding:0 4px;border-radius:999px;background:var(--gold-500,#c09030);color:#fff;font-size:10px;font-weight:700;display:inline-flex;align-items:center;justify-content:center;">{{ $cartCount }}</span>
                    @endif
                </a>
                @include('partials.lang-switch')
                @auth
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-ghost btn-sm">{{ __('nav.logout') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">{{ __('nav.login') }}</a>
                    <a href="{{ route('register.owner') }}" class="btn btn-gold btn-sm">{{ __('nav.list_site') }}</a>
                @endauth
            </div>
        </div>
    </nav>

    @include('partials.flash')

    <main>
        @yield('content')
    </main>

    <footer style="background:var(--navy-900);color:rgba(255,255,255,.7);padding:44px 0;margin-top:60px;">
        <div class="container flex-between wrap">
            <div class="brand">
                <img src="{{ asset('assets/brand/logo.jfif') }}" alt="{{ config('app.name') }}">
                <span class="brand-text">
                    <span class="brand-name" style="color:#fff">{{ config('app.name') }}</span>
                    <span class="brand-tag">{{ __('brand.tagline') }}</span>
                </span>
            </div>
            <div style="font-size:13px;">© {{ date('Y') }} {{ config('app.name') }}. {{ __('footer.rights') }}</div>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>

<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('assets/brand/logo.jfif') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v={{ filemtime(public_path('assets/css/app.css')) }}">
</head>
<body>
    <div class="auth-wrap">
        <aside class="auth-aside">
            <a href="{{ route('home') }}" class="brand">
                <img src="{{ asset('assets/brand/logo.jfif') }}" alt="{{ config('app.name') }}">
                <span class="brand-text">
                    <span class="brand-name" style="color:#fff">{{ config('app.name') }}</span>
                    <span class="brand-tag">{{ __('brand.tagline') }}</span>
                </span>
            </a>
            <div style="margin-top:60px;max-width:420px;">
                <div class="eyebrow">{{ __('brand.tagline') }}</div>
                <h1>{{ __('auth.welcome') }}</h1>
                <p>{{ __('meta.description') }}</p>
            </div>
        </aside>
        <main class="auth-panel">
            <div class="auth-card">
                @include('partials.flash')
                @yield('content')
            </div>
        </main>
    </div>
    @stack('scripts')
</body>
</html>

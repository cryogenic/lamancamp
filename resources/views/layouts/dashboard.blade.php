<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', __('nav.dashboard')) — {{ config('app.name') }}</title>
    <link rel="icon" href="{{ asset('assets/brand/logo.jfif') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/app.css') }}?v={{ filemtime(public_path('assets/css/app.css')) }}">
    @stack('styles')
</head>
<body>
    <div class="dash-shell">
        <aside class="sidebar">
            <a href="{{ route('home') }}" class="brand">
                <img src="{{ asset('assets/brand/logo.jfif') }}" alt="{{ config('app.name') }}">
                <span class="brand-text">
                    <span class="brand-name">{{ config('app.name') }}</span>
                    <span class="brand-tag">{{ __('brand.tagline') }}</span>
                </span>
            </a>

            @if (auth()->user()->isSuperAdmin())
                <nav class="side-nav">
                    <div class="side-label">{{ __('nav.admin_panel') }}</div>
                    <a class="side-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><span class="side-icon">@include('partials.icon', ['name' => 'grid'])</span><span>{{ __('nav.overview') }}</span></a>
                    <a class="side-link {{ request()->routeIs('admin.owners*') ? 'active' : '' }}" href="{{ route('admin.owners.index') }}"><span class="side-icon">@include('partials.icon', ['name' => 'users'])</span><span>{{ __('nav.owners') }}</span></a>
                    <a class="side-link {{ request()->routeIs('admin.memberships*') ? 'active' : '' }}" href="{{ route('admin.memberships.index') }}"><span class="side-icon">@include('partials.icon', ['name' => 'shield'])</span><span>{{ __('nav.access_control') }}</span></a>
                    <a class="side-link {{ request()->routeIs('admin.bookings*') ? 'active' : '' }}" href="{{ route('admin.bookings.index') }}"><span class="side-icon">@include('partials.icon', ['name' => 'calendar'])</span><span>{{ __('nav.bookings') }}</span></a>
                    <a class="side-link {{ request()->routeIs('admin.facilities*') ? 'active' : '' }}" href="{{ route('admin.facilities.index') }}"><span class="side-icon">@include('partials.icon', ['name' => 'star'])</span><span>{{ __('nav.facilities') }}</span></a>
                    <a class="side-link {{ request()->routeIs('admin.audits*') ? 'active' : '' }}" href="{{ route('admin.audits.index') }}"><span class="side-icon">@include('partials.icon', ['name' => 'file'])</span><span>{{ __('nav.audit_log') }}</span></a>
                    <a class="side-link {{ request()->routeIs('admin.settings*') ? 'active' : '' }}" href="{{ route('admin.settings.index') }}"><span class="side-icon">@include('partials.icon', ['name' => 'settings'])</span><span>{{ __('nav.settings') }}</span></a>
                </nav>
            @else
                <nav class="side-nav">
                    <div class="side-label">{{ __('nav.owner_panel') }}</div>
                    <a class="side-link {{ request()->routeIs('owner.dashboard') ? 'active' : '' }}" href="{{ route('owner.dashboard') }}"><span class="side-icon">@include('partials.icon', ['name' => 'grid'])</span><span>{{ __('nav.overview') }}</span></a>
                    <a class="side-link {{ request()->routeIs('owner.campsite.edit') ? 'active' : '' }}" href="{{ route('owner.campsite.edit') }}"><span class="side-icon">@include('partials.icon', ['name' => 'home'])</span><span>{{ __('nav.campsite_profile') }}</span></a>
                    <a class="side-link {{ request()->routeIs('owner.gallery*') || request()->routeIs('owner.campsite.images*') ? 'active' : '' }}" href="{{ route('owner.gallery') }}"><span class="side-icon">@include('partials.icon', ['name' => 'image'])</span><span>{{ __('nav.camp_gallery') }}</span></a>
                    <a class="side-link {{ request()->routeIs('owner.map*') ? 'active' : '' }}" href="{{ route('owner.map.edit') }}"><span class="side-icon">@include('partials.icon', ['name' => 'map'])</span><span>{{ __('nav.site_map') }}</span></a>
                    <a class="side-link {{ request()->routeIs('owner.lots*') ? 'active' : '' }}" href="{{ route('owner.lots.index') }}"><span class="side-icon">@include('partials.icon', ['name' => 'tag'])</span><span>{{ __('nav.camp_lots') }}</span></a>
                    <a class="side-link {{ request()->routeIs('owner.categories*') ? 'active' : '' }}" href="{{ route('owner.categories.index') }}"><span class="side-icon">@include('partials.icon', ['name' => 'layers'])</span><span>{{ __('nav.categories') }}</span></a>
                    <a class="side-link {{ request()->routeIs('owner.facilities*') ? 'active' : '' }}" href="{{ route('owner.facilities.index') }}"><span class="side-icon">@include('partials.icon', ['name' => 'star'])</span><span>{{ __('nav.facilities') }}</span></a>
                    <a class="side-link {{ request()->routeIs('owner.bookings*') ? 'active' : '' }}" href="{{ route('owner.bookings.index') }}"><span class="side-icon">@include('partials.icon', ['name' => 'calendar'])</span><span>{{ __('nav.bookings') }}</span></a>
                </nav>
            @endif

            <div class="sidebar-foot">{{ config('app.name') }} · {{ __('brand.tagline') }}</div>
        </aside>

        <div class="dash-main">
            @if (view()->shared('impersonating', false))
                <div class="impersonation-banner">
                    <span>⚠ {{ __('auth.impersonation_banner', ['name' => \App\Models\User::find(session('impersonated_owner_id'))?->name]) }}</span>
                    <form method="POST" action="{{ route('admin.impersonation.stop') }}">
                        @csrf
                        <button class="btn btn-sm btn-gold">{{ __('auth.exit_impersonation') }}</button>
                    </form>
                </div>
            @endif

            <header class="topbar">
                <div class="flex wrap">
                    <span class="topbar-title">@yield('title')</span>
                    @if (view()->shared('currentCampsite'))
                        <span class="badge badge-gold">{{ view()->shared('currentCampsite')->name }}</span>
                    @endif
                </div>
                <div class="topbar-actions">
                    @include('partials.lang-switch')
                    <div class="user-pill" title="{{ auth()->user()->name }}"><span class="avatar">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span><span class="user-name">{{ auth()->user()->name }}</span></div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-ghost btn-sm">{{ __('nav.logout') }}</button>
                    </form>
                </div>
            </header>

            <div class="dash-content">
                @include('partials.flash')
                @yield('content')
            </div>
        </div>
    </div>
    @stack('scripts')
</body>
</html>

@extends('layouts.auth')

@section('title', __('auth.login_button'))

@section('content')
    <div class="eyebrow">{{ __('nav.login') }}</div>
    <h2 class="mb-0">{{ __('auth.login_title') }}</h2>
    <p class="text-muted mt-1">{{ __('auth.login_desc') }}</p>

    <form method="POST" action="{{ route('login') }}" class="card card-pad mt-3">
        @csrf
        <div class="field">
            <label class="label">{{ __('auth.email') }}</label>
            <input type="email" name="email" class="input" value="{{ old('email') }}" required autofocus>
        </div>
        <div class="field">
            <label class="label">{{ __('auth.password') }}</label>
            <input type="password" name="password" class="input" required>
        </div>
        <label class="checkbox-item" style="display:inline-flex;margin-bottom:20px;">
            <input type="checkbox" name="remember" value="1"> {{ __('auth.remember_me') }}
        </label>
        <button class="btn btn-primary btn-block">{{ __('auth.login_button') }}</button>

        <div class="divider"></div>
        <div class="text-center" style="font-size:14px;">
            {{ __('auth.no_account') }}
            <a href="{{ route('register') }}" style="font-weight:700;">{{ __('auth.register_customer_link') }}</a>
            ·
            <a href="{{ route('register.owner') }}" style="font-weight:700;">{{ __('auth.register_owner_link') }}</a>
        </div>
    </form>

    @if (app()->environment('local'))
        <div class="card card-pad mt-3" style="box-shadow:none;background:var(--paper);">
            <div class="eyebrow">Demo</div>
            <p class="text-muted mb-0" style="font-size:13px;">{{ __('auth.demo_hint') }}</p>
            <div style="font-size:12px;line-height:1.9;margin-top:8px;">
                <code>admin@lamancamp.test</code> · {{ __('nav.admin') }}<br>
                <code>owner@lamancamp.test</code> · {{ __('nav.owner_dashboard') }}<br>
                <code>guest@lamancamp.test</code> · {{ __('auth.register_customer_link') }}<br>
                {{ __('auth.password') }}: <code>password</code>
            </div>
        </div>
    @endif
@endsection

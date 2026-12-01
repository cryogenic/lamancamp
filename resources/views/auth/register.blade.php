@extends('layouts.auth')

@section('title', $type === 'owner' ? __('auth.owner_register_title') : __('auth.register_button'))

@section('content')
    <div class="eyebrow">{{ $type === 'owner' ? __('nav.owner_panel') : __('nav.login') }}</div>
    <h2 class="mb-0">{{ $type === 'owner' ? __('auth.owner_register_title') : __('auth.register_title') }}</h2>
    <p class="text-muted mt-1">{{ $type === 'owner' ? __('auth.owner_register_desc') : __('auth.register_desc') }}</p>

    <form method="POST" action="{{ $type === 'owner' ? route('register.owner') : route('register') }}" class="card card-pad mt-3">
        @csrf
        <div class="field">
            <label class="label">{{ __('auth.name') }}</label>
            <input name="name" class="input" value="{{ old('name') }}" required>
        </div>
        <div class="field">
            <label class="label">{{ __('auth.email') }}</label>
            <input type="email" name="email" class="input" value="{{ old('email') }}" required>
        </div>
        <div class="field">
            <label class="label">{{ __('auth.phone') }}</label>
            <input name="phone" class="input" value="{{ old('phone') }}">
        </div>
        @if ($type === 'owner')
            <div class="field">
                <label class="label">{{ __('auth.site_name') }}</label>
                <input name="site_name" class="input" value="{{ old('site_name') }}" required>
            </div>
            <div class="field">
                <label class="label">{{ __('auth.site_slug') }}</label>
                <input name="site_slug" class="input" value="{{ old('site_slug') }}" placeholder="my-campsite" required>
                <div class="error">{{ __('auth.slug_hint') }}</div>
            </div>
        @endif
        <div class="field">
            <label class="label">{{ __('auth.password') }}</label>
            <input type="password" name="password" class="input" required>
        </div>
        <div class="field">
            <label class="label">{{ __('auth.confirm_password') }}</label>
            <input type="password" name="password_confirmation" class="input" required>
        </div>
        <button class="btn btn-gold btn-block">{{ __('auth.register_button') }}</button>

        <div class="divider"></div>
        <div class="text-center" style="font-size:14px;">
            {{ __('auth.have_account') }} <a href="{{ route('login') }}" style="font-weight:700;">{{ __('auth.login_button') }}</a>
        </div>
    </form>
@endsection

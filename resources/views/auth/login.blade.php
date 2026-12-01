@extends('layouts.auth')

@section('title', __('auth.login_button'))

@section('content')
    <div class="eyebrow">{{ __('nav.login') }}</div>
    <h2 class="mb-0">{{ __('auth.login_title') }}</h2>
    <p class="text-muted mt-1">{{ __('auth.login_desc') }}</p>

    <form method="POST" action="{{ route('login') }}" class="card card-pad mt-3" id="login-form">
        @csrf
        <div class="field">
            <label class="label" for="login-email">{{ __('auth.email') }}</label>
            <input id="login-email" type="email" name="email" class="input" value="{{ old('email') }}" required autofocus>
        </div>
        <div class="field">
            <label class="label" for="login-password">{{ __('auth.password') }}</label>
            <input id="login-password" type="password" name="password" class="input" required>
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
        @php
            $demoAccounts = [
                ['email' => 'admin@lamancamp.test', 'role' => __('auth.demo_role_admin')],
                ['email' => 'owner@lamancamp.test', 'role' => __('auth.demo_role_owner')],
                ['email' => 'owner2@lamancamp.test', 'role' => __('auth.demo_role_owner2')],
                ['email' => 'guest@lamancamp.test', 'role' => __('auth.demo_role_guest')],
            ];
        @endphp
        <div class="card card-pad mt-3" style="box-shadow:none;background:var(--paper);">
            <div class="eyebrow">Demo</div>
            <p class="text-muted mb-0" style="font-size:13px;">{{ __('auth.demo_hint') }}</p>
            <div class="demo-accounts">
                @foreach ($demoAccounts as $account)
                    <button type="button" class="demo-account" data-email="{{ $account['email'] }}" data-password="password" title="{{ __('auth.demo_use') }}: {{ $account['email'] }}">
                        <span class="demo-account-email">{{ $account['email'] }}</span>
                        <span class="demo-account-role">{{ $account['role'] }}</span>
                        <span class="demo-account-use">{{ __('auth.demo_use') }} →</span>
                    </button>
                @endforeach
            </div>
            <p class="text-muted mb-0 mt-2" style="font-size:12px;">{{ __('auth.password') }}: <code>password</code></p>
        </div>
    @endif
@endsection

@push('scripts')
<script>
    document.querySelectorAll('.demo-account').forEach((button) => {
        button.addEventListener('click', () => {
            const form = document.getElementById('login-form');
            form.querySelector('[name="email"]').value = button.dataset.email;
            form.querySelector('[name="password"]').value = button.dataset.password;
            form.requestSubmit();
        });
    });
</script>
@endpush

@extends('layouts.dashboard')
@section('title', __('nav.campsite_profile'))

@section('content')
    <form method="POST" action="{{ route('owner.campsite.update') }}" class="card card-pad" style="max-width:900px;">
        @csrf
        <div class="grid grid-2">
            <div class="field"><label class="label">{{ __('auth.site_name') }} (EN)</label><input name="name_en" class="input" value="{{ old('name_en', $campsite->name_en) }}" required></div>
            <div class="field"><label class="label">{{ __('auth.site_name') }} (MS)</label><input name="name_ms" class="input" value="{{ old('name_ms', $campsite->name_ms) }}"></div>
        </div>
        <div class="field">
            <label class="label">{{ __('auth.site_slug') }}</label>
            @if (auth()->user()->isSuperAdmin())
                <input name="slug" class="input" value="{{ old('slug', $campsite->slug) }}" required>
            @else
                <input class="input" value="{{ $campsite->slug }}" disabled style="background:var(--paper);color:var(--muted);cursor:not-allowed;">
                <div class="text-muted mt-1" style="font-size:12px;">{{ __('owner.slug_admin_only') }}</div>
            @endif
            <div class="error">{{ url('/campsites/'.$campsite->slug) }}</div>
        </div>
        <div class="grid grid-2">
            <div class="field"><label class="label">{{ __('owner.tagline_en') }}</label><input name="tagline_en" class="input" value="{{ old('tagline_en', $campsite->tagline_en) }}"></div>
            <div class="field"><label class="label">{{ __('owner.tagline_ms') }}</label><input name="tagline_ms" class="input" value="{{ old('tagline_ms', $campsite->tagline_ms) }}"></div>
        </div>
        <div class="grid grid-2">
            <div class="field"><label class="label">{{ __('common.description') }} (EN)</label><textarea name="description_en" class="input">{{ old('description_en', $campsite->description_en) }}</textarea></div>
            <div class="field"><label class="label">{{ __('common.description') }} (MS)</label><textarea name="description_ms" class="input">{{ old('description_ms', $campsite->description_ms) }}</textarea></div>
        </div>
        <div class="grid grid-2">
            <div class="field"><label class="label">{{ __('owner.address') }}</label><input name="address" class="input" value="{{ old('address', $campsite->address) }}"></div>
            <div class="field"><label class="label">{{ __('owner.district') }}</label><input name="district" class="input" value="{{ old('district', $campsite->district) }}"></div>
        </div>
        <div class="grid grid-3">
            <div class="field"><label class="label">{{ __('owner.state') }}</label><input name="state" class="input" value="{{ old('state', $campsite->state) }}"></div>
            <div class="field"><label class="label">{{ __('owner.postcode') }}</label><input name="postcode" class="input" value="{{ old('postcode', $campsite->postcode) }}"></div>
            <div class="field"><label class="label">{{ __('auth.phone') }}</label><input name="phone" class="input" value="{{ old('phone', $campsite->phone) }}"></div>
        </div>
        <div class="grid grid-2">
            <div class="field"><label class="label">{{ __('auth.email') }}</label><input type="email" name="email" class="input" value="{{ old('email', $campsite->email) }}"></div>
            <div class="field"><label class="label">{{ __('owner.website') }}</label><input name="website" class="input" value="{{ old('website', $campsite->website) }}"></div>
        </div>
        <div class="grid grid-2">
            <div class="field"><label class="label">{{ __('campsite.policies') }} (EN)</label><textarea name="policies_en" class="input">{{ old('policies_en', $campsite->policies_en) }}</textarea></div>
            <div class="field"><label class="label">{{ __('campsite.policies') }} (MS)</label><textarea name="policies_ms" class="input">{{ old('policies_ms', $campsite->policies_ms) }}</textarea></div>
        </div>
        <div class="grid grid-2">
            <div class="field">
                <label class="label">{{ __('common.status') }}</label>
                <select name="status" class="input">
                    <option value="draft" {{ $campsite->status === 'draft' ? 'selected' : '' }}>Draft</option>
                    <option value="published" {{ $campsite->status === 'published' ? 'selected' : '' }}>Published</option>
                    <option value="suspended" {{ $campsite->status === 'suspended' ? 'selected' : '' }}>Suspended</option>
                </select>
            </div>
            <div class="field">
                <label class="label">{{ __('owner.deposit_mode') }}</label>
                <select name="deposit_mode" class="input">
                    <option value="fixed" {{ old('deposit_mode', $campsite->depositMode()) === 'fixed' ? 'selected' : '' }}>{{ __('owner.deposit_mode_fixed') }}</option>
                    <option value="half" {{ old('deposit_mode', $campsite->depositMode()) === 'half' ? 'selected' : '' }}>{{ __('owner.deposit_mode_half') }}</option>
                    <option value="none" {{ old('deposit_mode', $campsite->depositMode()) === 'none' ? 'selected' : '' }}>{{ __('owner.deposit_mode_none') }}</option>
                </select>
                <div class="text-muted mt-1" style="font-size:12px;">{{ __('owner.deposit_mode_hint') }}</div>
            </div>
        </div>
        <label class="checkbox-item" style="display:inline-flex;margin-bottom:20px;">
            <input type="checkbox" name="allow_deposit_payment" value="1" {{ old('allow_deposit_payment', $campsite->allow_deposit_payment ?? true) ? 'checked' : '' }}>
            {{ __('owner.allow_deposit_payment') }}
        </label>
        <div class="flex wrap" style="gap:10px;">
            <button class="btn btn-gold">{{ __('common.save') }}</button>
            @if ($campsite->status === 'published')
                <a href="{{ route('campsites.show', $campsite) }}" target="_blank" class="btn btn-ghost">{{ __('owner.view_public') }} ↗</a>
            @endif
        </div>
    </form>
@endsection

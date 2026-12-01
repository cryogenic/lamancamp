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
            <input name="slug" class="input" value="{{ old('slug', $campsite->slug) }}" required>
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
        <div class="field">
            <label class="label">{{ __('common.status') }}</label>
            <select name="status" class="input">
                <option value="draft" {{ $campsite->status === 'draft' ? 'selected' : '' }}>Draft</option>
                <option value="published" {{ $campsite->status === 'published' ? 'selected' : '' }}>Published</option>
                <option value="suspended" {{ $campsite->status === 'suspended' ? 'selected' : '' }}>Suspended</option>
            </select>
        </div>
        <button class="btn btn-gold">{{ __('common.save') }}</button>
        @if ($campsite->status === 'published')
            <a href="{{ route('campsites.show', $campsite) }}" target="_blank" class="btn btn-ghost">{{ __('owner.view_public') }} ↗</a>
        @endif
    </form>

    <div class="card card-pad mt-3" style="max-width:900px;">
        <div class="flex-between wrap">
            <div>
                <div class="eyebrow">{{ __('owner.gallery_eyebrow') }}</div>
                <h3 class="mb-0">{{ __('owner.gallery_title') }}</h3>
                <p class="text-muted mb-0" style="font-size:13px;">{{ __('owner.gallery_hint') }}</p>
            </div>
            <span class="badge badge-gold">{{ $campsite->images->count() }} / 20</span>
        </div>

        <form method="POST" action="{{ route('owner.campsite.images.store') }}" enctype="multipart/form-data" class="mt-3">
            @csrf
            <div class="flex wrap">
                <div class="field mb-0" style="flex:1;min-width:240px;">
                    <label class="label">{{ __('owner.gallery_upload') }}</label>
                    <input type="file" name="images[]" class="input" accept="image/jpeg,image/png,image/webp" multiple required>
                    <div class="error">{{ __('owner.gallery_upload_hint') }}</div>
                </div>
                <div class="field mb-0" style="flex:1;min-width:180px;">
                    <label class="label">{{ __('owner.gallery_caption') }}</label>
                    <input name="caption" class="input" maxlength="120" placeholder="{{ __('owner.gallery_caption_hint') }}">
                </div>
                <button class="btn btn-gold" style="align-self:end;">{{ __('owner.gallery_upload_button') }}</button>
            </div>
        </form>

        @if ($campsite->images->isNotEmpty())
            <div class="gallery-grid mt-3">
                @foreach ($campsite->images as $image)
                    <div class="gallery-item">
                        <img src="{{ $image->url() }}" alt="{{ $image->alt ?: $campsite->name }}" loading="lazy">
                        <div class="gallery-caption">{{ $image->caption ?: $image->alt }}</div>
                        <form method="POST" action="{{ route('owner.campsite.images.destroy', $image) }}" onsubmit="return confirm('{{ __('common.confirm_delete') }}')" class="gallery-remove">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm" title="{{ __('common.delete') }}">×</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @else
            <div class="map-empty mt-3" style="border-radius:var(--radius-sm);">
                <div style="font-size:32px;">▧</div>
                <p class="mb-0">{{ __('owner.gallery_empty') }}</p>
            </div>
        @endif
    </div>
@endsection

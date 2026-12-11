@extends('layouts.dashboard')
@section('title', $lot->exists ? __('common.edit') : __('owner.add_lot'))

@section('content')
    <form method="POST" action="{{ $lot->exists ? route('owner.lots.update', $lot) : route('owner.lots.store') }}" class="card card-pad" style="max-width:1000px;" enctype="multipart/form-data">
        @csrf
        @if ($lot->exists) @method('PUT') @endif
        <div class="grid grid-3">
            <div class="field"><label class="label">{{ __('owner.lot_code') }}</label><input name="code" class="input" value="{{ old('code', $lot->code) }}" placeholder="A01" required></div>
            <div class="field"><label class="label">{{ __('common.name') }} (EN)</label><input name="name_en" class="input" value="{{ old('name_en', $lot->name_en) }}" required></div>
            <div class="field"><label class="label">{{ __('common.name') }} (MS)</label><input name="name_ms" class="input" value="{{ old('name_ms', $lot->name_ms) }}"></div>
        </div>
        <div class="grid grid-3">
            <div class="field"><label class="label">{{ __('nav.categories') }}</label><select name="category_id" class="input"><option value="">—</option>@foreach ($categories as $category)<option value="{{ $category->id }}" {{ old('category_id', $lot->category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>@endforeach</select></div>
            <div class="field"><label class="label">{{ __('booking.guests') }}</label><input type="number" name="capacity" class="input" min="1" value="{{ old('capacity', $lot->capacity ?: 2) }}" required></div>
            <div class="field"><label class="label">{{ __('owner.size') }}</label><input name="size_sqm" class="input" value="{{ old('size_sqm', $lot->size_sqm) }}" placeholder="6m x 8m"></div>
        </div>
        <div class="grid grid-3">
            <div class="field"><label class="label">{{ __('booking.rate_per_night') }} (RM)</label><input type="number" step="0.01" name="price_per_night" class="input" value="{{ old('price_per_night', $lot->price_per_night ?: 0) }}" required></div>
            <div class="field">
                <label class="label">{{ __('booking.deposit') }} (RM)</label>
                <input type="number" step="0.01" name="deposit_amount" class="input" value="{{ old('deposit_amount', $lot->deposit_amount ?: 0) }}">
                @php $siteDepositMode = view()->shared('currentCampsite')->depositMode(); @endphp
                @if ($siteDepositMode !== 'fixed')
                    <div class="text-muted mt-1" style="font-size:12px;">{{ __('owner.lot_deposit_override_note', ['mode' => __('owner.deposit_mode_'.$siteDepositMode)]) }}</div>
                @endif
            </div>
            <div class="field"><label class="label">{{ __('owner.shape') }}</label><select name="shape" class="input"><option value="rect" {{ old('shape', $lot->shape) === 'rect' ? 'selected' : '' }}>Rectangle</option><option value="polygon" {{ old('shape', $lot->shape) === 'polygon' ? 'selected' : '' }}>Polygon</option></select></div>
        </div>
        <div class="grid grid-2">
            <div class="field"><label class="label">{{ __('common.description') }} (EN)</label><textarea name="description_en" class="input">{{ old('description_en', $lot->description_en) }}</textarea></div>
            <div class="field"><label class="label">{{ __('common.description') }} (MS)</label><textarea name="description_ms" class="input">{{ old('description_ms', $lot->description_ms) }}</textarea></div>
        </div>
        <div class="field">
            <div class="field-head">
                <label class="label" style="margin:0;">{{ __('nav.facilities') }}</label>
                <a class="link-quiet" href="{{ route('owner.facilities.index') }}">{{ __('owner.manage_facilities') }}</a>
            </div>
            @if ($facilities->isEmpty())
                <p class="hint">{{ __('owner.no_facilities') }} <a class="link-quiet" href="{{ route('owner.facilities.index') }}">{{ __('owner.add_facility') }}</a></p>
            @else
                <div class="facility-grid">
                    @php $selected = old('facilities', $lot->exists ? $lot->facilities->pluck('id')->all() : []); @endphp
                    @foreach ($facilities as $facility)
                        <label class="facility-choice">
                            <input type="checkbox" name="facilities[]" value="{{ $facility->id }}" {{ in_array($facility->id, $selected) ? 'checked' : '' }}>
                            <span class="facility-choice-icon">@include('partials.facility-icon', ['icon' => $facility->icon])</span>
                            <span class="facility-choice-name">{{ $facility->name }}</span>
                        </label>
                    @endforeach
                </div>
                <p class="hint">{{ __('owner.lot_facilities_hint') }}</p>
            @endif
            @error('facilities')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label class="label">{{ __('owner.lot_photo') }}</label>
            @if ($lot->photo_path)
                <img src="{{ $lot->photoUrl() }}" alt="" style="width:160px;height:100px;object-fit:cover;border-radius:10px;margin-bottom:8px;display:block;">
            @endif
            <input type="file" name="photo" class="input" accept="image/*">
            <p class="hint">{{ __('owner.lot_photo_hint') }}</p>
            @error('photo')<p class="error">{{ $message }}</p>@enderror
        </div>
        <div class="grid grid-2">
            <div class="field"><label class="label">{{ __('common.status') }}</label><select name="status" class="input"><option value="active" {{ old('status', $lot->status) === 'active' ? 'selected' : '' }}>Active</option><option value="maintenance" {{ old('status', $lot->status) === 'maintenance' ? 'selected' : '' }}>Maintenance</option></select></div>
        </div>
        <button class="btn btn-gold">{{ __('common.save') }}</button>
        <a href="{{ route('owner.lots.index') }}" class="btn btn-ghost">{{ __('common.back') }}</a>
    </form>

    @if ($lot->exists)
        <div class="card card-pad mt-2" id="availability">
            <div class="flex-between wrap">
                <div>
                    <div class="eyebrow">{{ __('owner.availability') }}</div>
                    <h3 style="margin:4px 0 0;">{{ __('owner.availability_title') }}</h3>
                    <p class="text-muted" style="font-size:13px;margin:4px 0 0;">{{ __('owner.availability_hint') }}</p>
                </div>
                <form method="POST" action="{{ route('owner.lots.toggle', $lot) }}">
                    @csrf
                    <button class="btn {{ $lot->status === 'active' ? 'btn-danger' : 'btn-gold' }} btn-sm">{{ $lot->status === 'active' ? __('owner.disable_lot') : __('owner.enable_lot') }}</button>
                </form>
            </div>

            <div class="mt-2">
                <div class="flex-between" style="margin-bottom:8px;">
                    <strong>{{ __('owner.blocked_dates') }}</strong>
                    <span class="badge {{ $lot->blocks->count() ? 'badge-gold' : 'badge-success' }}">{{ $lot->blocks->count() }} {{ __('owner.blocked_count_short') }}</span>
                </div>
                @forelse ($lot->blocks as $block)
                    <div class="flex-between" style="border-bottom:1px solid var(--border);padding:10px 0;">
                        <div>
                            <strong>{{ $block->start_date->format('d M Y') }} → {{ $block->end_date->format('d M Y') }}</strong>
                            @if ($block->reason)
                                <div class="text-muted" style="font-size:12px;">{{ $block->reason }}</div>
                            @endif
                        </div>
                        <form method="POST" action="{{ route('owner.lots.blocks.destroy', [$lot, $block]) }}" onsubmit="return confirm('{{ __('common.confirm_delete') }}')">
                            @csrf @method('DELETE')
                            <button class="btn btn-danger btn-sm">{{ __('common.delete') }}</button>
                        </form>
                    </div>
                @empty
                    <p class="text-muted" style="font-size:13px;">{{ __('owner.no_blocks') }}</p>
                @endforelse
            </div>

            <div class="mt-2" style="border-top:1px solid var(--border);padding-top:14px;">
                <strong style="display:block;margin-bottom:8px;">{{ __('owner.block_dates') }}</strong>
                <p class="hint" style="margin-bottom:10px;">{{ __('owner.block_hint') }}</p>
                <form method="POST" action="{{ route('owner.lots.blocks.store', $lot) }}" class="grid grid-3">
                    @csrf
                    <div class="field"><label class="label">{{ __('owner.block_start') }}</label><input type="date" name="start_date" class="input" min="{{ now()->toDateString() }}" required></div>
                    <div class="field"><label class="label">{{ __('owner.block_end') }}</label><input type="date" name="end_date" class="input" min="{{ now()->toDateString() }}" required></div>
                    <div class="field"><label class="label">{{ __('owner.block_reason') }}</label><input name="reason" class="input" placeholder="{{ __('owner.block_reason_hint') }}"></div>
                    <div style="grid-column:1/-1;"><button class="btn btn-gold">{{ __('owner.block_dates') }}</button></div>
                </form>
            </div>
        </div>
    @else
        <div class="card card-pad mt-2" id="availability">
            <div class="eyebrow">{{ __('owner.availability') }}</div>
            <h3 style="margin:4px 0 8px;">{{ __('owner.availability_title') }}</h3>
            <p class="text-muted" style="font-size:13px;margin:0;">{{ __('owner.save_lot_first') }}</p>
        </div>
    @endif
@endsection

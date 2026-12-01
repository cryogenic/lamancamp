@extends('layouts.dashboard')
@section('title', $lot->exists ? __('common.edit') : __('owner.add_lot'))

@section('content')
    <form method="POST" action="{{ $lot->exists ? route('owner.lots.update', $lot) : route('owner.lots.store') }}" class="card card-pad" style="max-width:1000px;">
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
            <div class="field"><label class="label">{{ __('booking.deposit') }} (RM)</label><input type="number" step="0.01" name="deposit_amount" class="input" value="{{ old('deposit_amount', $lot->deposit_amount ?: 0) }}"></div>
            <div class="field"><label class="label">{{ __('owner.shape') }}</label><select name="shape" class="input"><option value="rect" {{ old('shape', $lot->shape) === 'rect' ? 'selected' : '' }}>Rectangle</option><option value="polygon" {{ old('shape', $lot->shape) === 'polygon' ? 'selected' : '' }}>Polygon</option></select></div>
        </div>
        <div class="grid grid-2">
            <div class="field"><label class="label">{{ __('common.description') }} (EN)</label><textarea name="description_en" class="input">{{ old('description_en', $lot->description_en) }}</textarea></div>
            <div class="field"><label class="label">{{ __('common.description') }} (MS)</label><textarea name="description_ms" class="input">{{ old('description_ms', $lot->description_ms) }}</textarea></div>
        </div>
        <div class="field">
            <label class="label">{{ __('nav.facilities') }}</label>
            <div class="checkbox-list">
                @php $selected = old('facilities', $lot->exists ? $lot->facilities->pluck('id')->all() : []); @endphp
                @foreach ($facilities as $facility)
                    <label class="checkbox-item"><input type="checkbox" name="facilities[]" value="{{ $facility->id }}" {{ in_array($facility->id, $selected) ? 'checked' : '' }}>{{ $facility->icon }} {{ $facility->name }}</label>
                @endforeach
            </div>
        </div>
        <div class="grid grid-2">
            <div class="field"><label class="label">{{ __('common.status') }}</label><select name="status" class="input"><option value="active" {{ old('status', $lot->status) === 'active' ? 'selected' : '' }}>Active</option><option value="maintenance" {{ old('status', $lot->status) === 'maintenance' ? 'selected' : '' }}>Maintenance</option></select></div>
            <div class="field"><label class="label">{{ __('admin.sort_order') }}</label><input type="number" name="sort_order" class="input" value="{{ old('sort_order', $lot->sort_order ?: 0) }}"></div>
        </div>
        <button class="btn btn-gold">{{ __('common.save') }}</button>
        <a href="{{ route('owner.lots.index') }}" class="btn btn-ghost">{{ __('common.back') }}</a>
    </form>
@endsection

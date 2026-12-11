@extends('layouts.dashboard')
@section('title', __('common.edit'))

@section('content')
    <form method="POST" action="{{ route('owner.facilities.update', $facility) }}" class="card card-pad" style="max-width:760px;">
        @csrf @method('PUT')
        <div class="grid grid-2">
            <div class="field"><label class="label">{{ __('admin.name_en') }}</label><input name="name_en" class="input" value="{{ old('name_en', $facility->name_en) }}" required></div>
            <div class="field"><label class="label">{{ __('admin.name_ms') }}</label><input name="name_ms" class="input" value="{{ old('name_ms', $facility->name_ms) }}"></div>
        </div>
        <div class="field">
            <label class="label">{{ __('owner.pick_icon') }}</label>
            @include('partials.icon-picker', ['selected' => old('icon', $facility->icon)])
            @error('icon')<p class="error">{{ $message }}</p>@enderror
        </div>
        <button class="btn btn-gold">{{ __('common.save') }}</button>
        <a href="{{ route('owner.facilities.index') }}" class="btn btn-ghost">{{ __('common.back') }}</a>
    </form>
@endsection

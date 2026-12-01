@extends('layouts.dashboard')
@section('title', __('common.edit'))

@section('content')
    <form method="POST" action="{{ route('owner.categories.update', $category) }}" class="card card-pad" style="max-width:720px;">
        @csrf @method('PUT')
        <div class="grid grid-2">
            <div class="field"><label class="label">{{ __('common.name') }} (EN)</label><input name="name_en" class="input" value="{{ $category->name_en }}" required></div>
            <div class="field"><label class="label">{{ __('common.name') }} (MS)</label><input name="name_ms" class="input" value="{{ $category->name_ms }}"></div>
        </div>
        <div class="grid grid-2">
            <div class="field"><label class="label">{{ __('common.description') }} (EN)</label><textarea name="description_en" class="input">{{ $category->description_en }}</textarea></div>
            <div class="field"><label class="label">{{ __('common.description') }} (MS)</label><textarea name="description_ms" class="input">{{ $category->description_ms }}</textarea></div>
        </div>
        <div class="field"><label class="label">{{ __('admin.sort_order') }}</label><input type="number" name="sort_order" class="input" value="{{ $category->sort_order }}"></div>
        <button class="btn btn-gold">{{ __('common.save') }}</button>
        <a href="{{ route('owner.categories.index') }}" class="btn btn-ghost">{{ __('common.back') }}</a>
    </form>
@endsection

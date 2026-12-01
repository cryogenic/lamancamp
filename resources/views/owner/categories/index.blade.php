@extends('layouts.dashboard')
@section('title', __('nav.categories'))

@section('content')
    <div class="grid grid-2">
        <div class="card card-pad">
            <h3>{{ __('owner.add_category') }}</h3>
            <form method="POST" action="{{ route('owner.categories.store') }}" class="mt-2">
                @csrf
                <div class="field"><label class="label">{{ __('common.name') }} (EN)</label><input name="name_en" class="input" required></div>
                <div class="field"><label class="label">{{ __('common.name') }} (MS)</label><input name="name_ms" class="input"></div>
                <div class="field"><label class="label">{{ __('common.description') }} (EN)</label><textarea name="description_en" class="input"></textarea></div>
                <div class="field"><label class="label">{{ __('admin.sort_order') }}</label><input type="number" name="sort_order" class="input" value="0"></div>
                <button class="btn btn-gold">{{ __('common.create') }}</button>
            </form>
        </div>
        <div class="card card-pad">
            <h3>{{ __('nav.categories') }}</h3>
            <div class="mt-2">
                @forelse ($categories as $category)
                    <div class="flex-between" style="border-bottom:1px solid var(--border);padding:10px 0;">
                        <div><strong>{{ $category->name }}</strong><div class="text-muted" style="font-size:12px;">{{ $category->lots->count() }} {{ __('nav.camp_lots') }}</div></div>
                        <div class="row-actions">
                            <a href="{{ route('owner.categories.edit', $category) }}" class="btn btn-ghost btn-sm">{{ __('common.edit') }}</a>
                            <form method="POST" action="{{ route('owner.categories.destroy', $category) }}" onsubmit="return confirm('{{ __('common.confirm_delete') }}')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm">{{ __('common.delete') }}</button>
                            </form>
                        </div>
                    </div>
                @empty
                    <p class="text-muted">{{ __('common.no_records') }}</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection

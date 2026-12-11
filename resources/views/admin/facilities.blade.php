@extends('layouts.dashboard')
@section('title', __('nav.facilities'))

@section('content')
    <div class="grid grid-2">
        <div class="card card-pad">
            <h3>{{ __('admin.add_facility') }}</h3>
            <p class="hint">{{ __('admin.facility_hint') }}</p>
            <form method="POST" action="{{ route('admin.facilities.store') }}" class="mt-2">
                @csrf
                <div class="field"><label class="label">{{ __('admin.name_en') }}</label><input name="name_en" class="input" required></div>
                <div class="field"><label class="label">{{ __('admin.name_ms') }}</label><input name="name_ms" class="input"></div>
                <div class="field">
                    <label class="label">{{ __('owner.pick_icon') }}</label>
                    @include('partials.icon-picker', ['selected' => old('icon', 'toilet')])
                    @error('icon')<p class="error">{{ $message }}</p>@enderror
                </div>
                <button class="btn btn-gold">{{ __('common.create') }}</button>
            </form>
        </div>
        <div class="card card-pad">
            <h3>{{ __('nav.facilities') }}</h3>
            <p class="hint">{{ __('admin.facility_list_hint') }}</p>
            <div class="mt-2">
                @forelse ($facilities as $facility)
                    <div class="facility-row">
                        <span class="facility-row-icon">@include('partials.facility-icon', ['icon' => $facility->icon])</span>
                        <div class="facility-row-body">
                            <strong>{{ $facility->name }}</strong>
                            <div class="text-muted" style="font-size:12px;">{{ $facility->lots()->count() }} {{ __('nav.camp_lots') }}</div>
                        </div>
                    </div>
                @empty
                    <p class="text-muted">{{ __('common.no_records') }}</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection

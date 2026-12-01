@extends('layouts.dashboard')
@section('title', __('nav.facilities'))

@section('content')
    <div class="grid grid-2">
        <div class="card card-pad">
            <h3>{{ __('admin.add_facility') }}</h3>
            <form method="POST" action="{{ route('admin.facilities.store') }}" class="mt-2">
                @csrf
                <div class="field"><label class="label">{{ __('admin.name_en') }}</label><input name="name_en" class="input" required></div>
                <div class="field"><label class="label">{{ __('admin.name_ms') }}</label><input name="name_ms" class="input"></div>
                <div class="field"><label class="label">{{ __('admin.icon') }}</label><input name="icon" class="input" placeholder="⛺"></div>
                <div class="field"><label class="label">{{ __('admin.sort_order') }}</label><input type="number" name="sort_order" class="input" value="0"></div>
                <button class="btn btn-gold">{{ __('common.create') }}</button>
            </form>
        </div>
        <div class="card card-pad">
            <h3>{{ __('nav.facilities') }}</h3>
            <div class="flex wrap mt-2">
                @forelse ($facilities as $facility)
                    <span class="chip">{{ $facility->icon }} {{ $facility->name }}</span>
                @empty
                    <p class="text-muted">{{ __('common.no_records') }}</p>
                @endforelse
            </div>
        </div>
    </div>
@endsection

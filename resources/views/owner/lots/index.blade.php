@extends('layouts.dashboard')
@section('title', __('nav.camp_lots'))

@section('content')
    <div class="flex-between wrap mb-0">
        <p class="text-muted">{{ __('owner.lots_note') }}</p>
        <a href="{{ route('owner.lots.create') }}" class="btn btn-gold">+ {{ __('owner.add_lot') }}</a>
    </div>
    <div class="card mt-2">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>{{ __('owner.lot_code') }}</th><th>{{ __('common.name') }}</th><th>{{ __('nav.categories') }}</th><th>{{ __('booking.rate_per_night') }}</th><th>{{ __('common.status') }}</th><th>{{ __('common.actions') }}</th></tr></thead>
                <tbody>
                    @forelse ($lots as $lot)
                        <tr>
                            <td><strong>{{ $lot->code }}</strong></td>
                            <td>{{ $lot->name }}<div class="text-muted" style="font-size:12px;">{{ $lot->facilities->count() }} {{ __('nav.facilities') }}</div></td>
                            <td>{{ $lot->category?->name ?: '—' }}</td>
                            <td>RM{{ number_format($lot->price_per_night, 2) }}</td>
                            <td><span class="badge {{ $lot->status === 'active' ? 'badge-success' : 'badge-warning' }}">{{ $lot->status }}</span></td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('owner.lots.edit', $lot) }}" class="btn btn-ghost btn-sm">{{ __('common.edit') }}</a>
                                    <form method="POST" action="{{ route('owner.lots.destroy', $lot) }}" onsubmit="return confirm('{{ __('common.confirm_delete') }}')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm">{{ __('common.delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-muted">{{ __('common.no_records') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

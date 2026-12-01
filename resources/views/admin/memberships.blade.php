@extends('layouts.dashboard')
@section('title', __('nav.access_control'))

@section('content')
    <p class="text-muted">{{ __('admin.access_note') }}</p>
    <div class="card">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>{{ __('auth.name') }}</th><th>{{ __('admin.campsite') }}</th><th>{{ __('common.status') }}</th><th>{{ __('admin.revoked_at') }}</th><th>{{ __('common.actions') }}</th></tr></thead>
                <tbody>
                    @forelse ($memberships as $membership)
                        <tr>
                            <td><strong>{{ $membership->user->name }}</strong><div class="text-muted" style="font-size:12px;">{{ $membership->user->email }}</div></td>
                            <td>{{ $membership->campsite->name }}</td>
                            <td><span class="badge {{ $membership->isActive() ? 'badge-success' : 'badge-danger' }}">{{ $membership->status }}</span></td>
                            <td>
                                {{ $membership->revoked_at?->format('d M Y H:i') ?? '—' }}
                                @if ($membership->reason)<div class="text-muted" style="font-size:12px;">{{ $membership->reason }}</div>@endif
                                @if ($membership->revokedBy)<div class="text-muted" style="font-size:11px;">{{ __('admin.by') }} {{ $membership->revokedBy->name }}</div>@endif
                            </td>
                            <td>
                                @if ($membership->isActive())
                                    <form method="POST" action="{{ route('admin.memberships.revoke', $membership) }}" class="flex wrap">
                                        @csrf
                                        <input name="reason" class="input" style="width:180px;" placeholder="{{ __('admin.reason') }}">
                                        <button class="btn btn-danger btn-sm">{{ __('admin.revoke') }}</button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('admin.memberships.reactivate', $membership) }}">
                                        @csrf
                                        <button class="btn btn-ghost btn-sm">{{ __('admin.reactivate') }}</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">{{ __('common.no_records') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

@extends('layouts.dashboard')
@section('title', __('nav.audit_log'))

@section('content')
    <div class="card">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>{{ __('admin.time') }}</th><th>{{ __('admin.actor') }}</th><th>{{ __('admin.action') }}</th><th>{{ __('common.description') }}</th><th>{{ __('admin.ip') }}</th></tr></thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td style="white-space:nowrap;">{{ $log->created_at->format('d M Y H:i') }}</td>
                            <td>{{ $log->actor?->name ?? '—' }}</td>
                            <td><span class="badge badge-gold">{{ $log->action }}</span></td>
                            <td>{{ $log->description }}</td>
                            <td class="text-muted" style="font-size:12px;">{{ $log->ip }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">{{ __('common.no_records') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

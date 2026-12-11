@extends('layouts.dashboard')
@section('title', __('nav.owners'))

@section('content')
    <div class="card">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>{{ __('auth.name') }}</th><th>{{ __('auth.email') }}</th><th>{{ __('admin.campsites') }}</th><th>{{ __('common.status') }}</th><th>{{ __('common.actions') }}</th></tr></thead>
                <tbody>
                    @forelse ($owners as $owner)
                        <tr>
                            <td>
                                <div class="flex"><span class="avatar">{{ strtoupper(substr($owner->name,0,1)) }}</span><strong>{{ $owner->name }}</strong></div>
                                <div class="text-muted" style="font-size:12px;">{{ $owner->phone }}</div>
                            </td>
                            <td>{{ $owner->email }}</td>
                            <td>
                                @foreach ($owner->campsites as $campsite)
                                    <div style="padding:6px 0;border-bottom:1px solid var(--border-soft, rgba(0,0,0,.06));">
                                        <div class="flex wrap" style="justify-content:space-between;gap:8px;">
                                            <span>{{ $campsite->name }} <span class="badge {{ $campsite->status === 'published' ? 'badge-success' : 'badge-warning' }}">{{ $campsite->status }}</span></span>
                                            <form method="POST" action="{{ route('admin.impersonate', $campsite) }}">
                                                @csrf
                                                <button class="btn btn-ghost btn-sm">{{ __('admin.access_dashboard') }}</button>
                                                <label style="font-size:11px;color:var(--muted);"><input type="checkbox" name="readonly" value="1"> {{ __('admin.readonly') }}</label>
                                            </form>
                                        </div>
                                        <form method="POST" action="{{ route('admin.campsites.slug', $campsite) }}" class="flex wrap mt-1" style="gap:6px;align-items:center;">
                                            @csrf
                                            <input name="slug" class="input" value="{{ $campsite->slug }}" pattern="[a-z0-9-]+" required style="width:180px;padding:4px 8px;font-size:12px;" aria-label="{{ __('auth.site_slug') }}">
                                            <button class="btn btn-ghost btn-sm">{{ __('admin.save_slug') }}</button>
                                        </form>
                                    </div>
                                @endforeach
                            </td>
                            <td>
                                <span class="badge {{ $owner->is_active ? 'badge-success' : 'badge-danger' }}">{{ $owner->is_active ? __('common.active') : __('common.inactive') }}</span>
                            </td>
                            <td>
                                <form method="POST" action="{{ route('admin.owners.toggle', $owner) }}">
                                    @csrf
                                    <button class="btn btn-sm {{ $owner->is_active ? 'btn-danger' : 'btn-ghost' }}">{{ $owner->is_active ? __('admin.deactivate') : __('admin.activate') }}</button>
                                </form>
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

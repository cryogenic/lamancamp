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
                <thead><tr><th>{{ __('owner.lot_code') }}</th><th>{{ __('common.name') }}</th><th>{{ __('nav.categories') }}</th><th>{{ __('booking.rate_per_night') }}</th><th>{{ __('common.status') }}</th><th>{{ __('owner.availability') }}</th><th>{{ __('common.actions') }}</th></tr></thead>
                <tbody data-reorder-list="lots" data-reorder-url="{{ route('owner.lots.reorder') }}">
                    @forelse ($lots as $lot)
                        <tr draggable="true" data-id="{{ $lot->id }}" style="cursor:grab;">
                            <td><span class="drag-handle" style="cursor:grab;color:var(--text-muted);margin-right:6px;">⋮⋮</span><strong>{{ $lot->code }}</strong></td>
                            <td>{{ $lot->name }}<div class="text-muted" style="font-size:12px;">{{ $lot->facilities->count() }} {{ __('nav.facilities') }}</div></td>
                            <td>{{ $lot->category?->name ?: '—' }}</td>
                            <td>RM{{ number_format($lot->price_per_night, 2) }}</td>
                            <td><span class="badge {{ $lot->status === 'active' ? 'badge-success' : 'badge-warning' }}">{{ $lot->status }}</span></td>
                            <td>
                                <div class="flex wrap" style="gap:6px;align-items:center;">
                                    <span class="badge {{ $lot->status === 'active' ? 'badge-success' : 'badge-warning' }}">{{ $lot->status === 'active' ? __('owner.enabled') : __('owner.disabled') }}</span>
                                    @if ($lot->blocks_count ?? 0)
                                        <span class="badge badge-gold" title="{{ $lot->blocks_count }} {{ __('owner.blocked_count_label') }}">{{ $lot->blocks_count }} {{ __('owner.blocked_count_short') }}</span>
                                    @endif
                                    <form method="POST" action="{{ route('owner.lots.toggle', $lot) }}">
                                        @csrf
                                        <button class="btn btn-ghost btn-sm">{{ $lot->status === 'active' ? __('owner.disable_lot') : __('owner.enable_lot') }}</button>
                                    </form>
                                </div>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <a href="{{ route('owner.lots.edit', $lot) }}#availability" class="btn btn-ghost btn-sm">{{ __('common.edit') }}</a>
                                    <form method="POST" action="{{ route('owner.lots.destroy', $lot) }}" onsubmit="return confirm('{{ __('common.confirm_delete') }}')">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-danger btn-sm">{{ __('common.delete') }}</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-muted">{{ __('common.no_records') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
            <script>
            (function(){
              const tbody = document.querySelector('[data-reorder-list="lots"]');
              if(!tbody) return;
              const url = tbody.dataset.reorderUrl;
              let dragging = null;
              tbody.addEventListener('dragstart', e => { dragging = e.target.closest('tr[data-id]'); if(dragging){ dragging.classList.add('dragging'); e.dataTransfer.effectAllowed='move'; } });
              tbody.addEventListener('dragover', e => { e.preventDefault(); if(!dragging) return; const rows = [...tbody.querySelectorAll('tr[data-id]:not(.dragging)')]; const after = rows.reduce((closest, row) => { const box = row.getBoundingClientRect(); const offset = e.clientY - box.top - box.height/2; return (offset < 0 && offset > closest.offset) ? {offset, element: row} : closest; }, {offset: Number.NEGATIVE_INFINITY}).element; if(after==null) tbody.appendChild(dragging); else tbody.insertBefore(dragging, after); });
              tbody.addEventListener('drop', e => { e.preventDefault(); save(); });
              tbody.addEventListener('dragend', () => { if(dragging){ dragging.classList.remove('dragging'); dragging=null; } });
              function save(){ const ids = [...tbody.querySelectorAll('tr[data-id]')].map(el=>el.dataset.id); fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:JSON.stringify({ids})}); }
            })();
            </script>
        </div>
    </div>
@endsection

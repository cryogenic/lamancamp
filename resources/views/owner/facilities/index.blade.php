@extends('layouts.dashboard')
@section('title', __('nav.facilities'))

@section('content')
    <div class="grid grid-2">
        <div class="card card-pad">
            <h3>{{ __('owner.add_facility') }}</h3>
            <p class="hint">{{ __('owner.facility_hint') }}</p>
            <form method="POST" action="{{ route('owner.facilities.store') }}" class="mt-2">
                @csrf
                <div class="grid grid-2">
                    <div class="field"><label class="label">{{ __('admin.name_en') }}</label><input name="name_en" class="input" value="{{ old('name_en') }}" required></div>
                    <div class="field"><label class="label">{{ __('admin.name_ms') }}</label><input name="name_ms" class="input" value="{{ old('name_ms') }}"></div>
                </div>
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
            <p class="hint">{{ __('owner.facility_list_hint') }}</p>
            <div class="mt-2" data-reorder-list="facilities" data-reorder-url="{{ route('owner.facilities.reorder') }}">
                @forelse ($facilities as $facility)
                    <div class="facility-row" draggable="{{ $facility->campsite_id === null ? 'false' : 'true' }}" data-id="{{ $facility->id }}" data-owned="{{ $facility->campsite_id === null ? '0' : '1' }}" style="cursor:{{ $facility->campsite_id === null ? 'default' : 'grab' }};">
                        <span class="drag-handle" style="cursor:grab;color:var(--text-muted);margin-right:6px;">⋮⋮</span>
                        <span class="facility-row-icon">@include('partials.facility-icon', ['icon' => $facility->icon])</span>
                        <div class="facility-row-body">
                            <strong>{{ $facility->name }}</strong>
                            <div class="text-muted" style="font-size:12px;">{{ $facility->lots_count }} {{ __('nav.camp_lots') }}</div>
                        </div>
                        @if ($facility->campsite_id === null)
                            <span class="badge" title="{{ __('owner.shared_facility_hint') }}">{{ __('owner.shared_facility') }}</span>
                        @else
                            <div class="row-actions">
                                <a href="{{ route('owner.facilities.edit', $facility) }}" class="btn btn-ghost btn-sm">{{ __('common.edit') }}</a>
                                <form method="POST" action="{{ route('owner.facilities.destroy', $facility) }}" onsubmit="return confirm('{{ __('common.confirm_delete') }}')">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-danger btn-sm">{{ __('common.delete') }}</button>
                                </form>
                            </div>
                        @endif
                    </div>
                @empty
                    <p class="text-muted">{{ __('common.no_records') }}</p>
                @endforelse
            </div>
            <script>
            (function(){
              const list = document.querySelector('[data-reorder-list="facilities"]');
              if(!list) return;
              const url = list.dataset.reorderUrl;
              let dragging = null;
              list.addEventListener('dragstart', e => { const t = e.target.closest('[data-id]'); if(!t || t.dataset.owned==='0') { e.preventDefault(); return; } dragging = t; dragging.classList.add('dragging'); e.dataTransfer.effectAllowed='move'; });
              list.addEventListener('dragover', e => { e.preventDefault(); if(!dragging) return; const after = [...list.querySelectorAll('[data-id]:not(.dragging)')].reduce((closest, child) => { const box = child.getBoundingClientRect(); const offset = e.clientY - box.top - box.height/2; return (offset < 0 && offset > closest.offset) ? {offset, element: child} : closest; }, {offset: Number.NEGATIVE_INFINITY}).element; if(after==null) list.appendChild(dragging); else list.insertBefore(dragging, after); });
              list.addEventListener('drop', e => { e.preventDefault(); save(); });
              list.addEventListener('dragend', () => { if(dragging){ dragging.classList.remove('dragging'); dragging=null; } });
              function save(){ const ids = [...list.querySelectorAll('[data-id][data-owned="1"]')].map(el=>el.dataset.id); fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:JSON.stringify({ids})}); }
            })();
            </script>
        </div>
    </div>
@endsection

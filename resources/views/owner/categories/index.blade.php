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
                <button class="btn btn-gold">{{ __('common.create') }}</button>
            </form>
        </div>
        <div class="card card-pad">
            <h3>{{ __('nav.categories') }}</h3>
            <div class="mt-2" data-reorder-list="categories" data-reorder-url="{{ route('owner.categories.reorder') }}">
                @forelse ($categories as $category)
                    <div class="flex-between reorder-row" draggable="true" data-id="{{ $category->id }}" style="border-bottom:1px solid var(--border);padding:10px 0;cursor:grab;">
                        <div class="flex" style="gap:8px;align-items:center;">
                            <span class="drag-handle" title="Drag to reorder" style="cursor:grab;color:var(--text-muted);">⋮⋮</span>
                            <div><strong>{{ $category->name }}</strong><div class="text-muted" style="font-size:12px;">{{ $category->lots->count() }} {{ __('nav.camp_lots') }}</div></div>
                        </div>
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
            <script>
            (function(){
              const list = document.querySelector('[data-reorder-list="categories"]');
              if(!list) return;
              const url = list.dataset.reorderUrl;
              let dragging = null;
              list.addEventListener('dragstart', e => { dragging = e.target.closest('[data-id]'); if(dragging){ dragging.classList.add('dragging'); e.dataTransfer.effectAllowed='move'; } });
              list.addEventListener('dragover', e => { e.preventDefault(); if(!dragging) return; const after = [...list.querySelectorAll('[data-id]:not(.dragging)')].reduce((closest, child) => { const box = child.getBoundingClientRect(); const offset = e.clientY - box.top - box.height/2; return (offset < 0 && offset > closest.offset) ? {offset, element: child} : closest; }, {offset: Number.NEGATIVE_INFINITY}).element; if(after==null) list.appendChild(dragging); else list.insertBefore(dragging, after); });
              list.addEventListener('drop', e => { e.preventDefault(); save(); });
              list.addEventListener('dragend', () => { if(dragging){ dragging.classList.remove('dragging'); dragging=null; } });
              function save(){ const ids = [...list.querySelectorAll('[data-id]')].map(el=>el.dataset.id); fetch(url,{method:'POST',headers:{'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}'},body:JSON.stringify({ids})}); }
            })();
            </script>
        </div>
    </div>
@endsection

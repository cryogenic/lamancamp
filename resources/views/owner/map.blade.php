@extends('layouts.dashboard')
@section('title', __('nav.site_map'))

@section('content')
    <div class="grid grid-2" style="grid-template-columns:minmax(0,1.6fr) minmax(280px,1fr);">
        <div>
            <form method="POST" action="{{ route('owner.map.plan') }}" enctype="multipart/form-data" class="card card-pad mb-0">
                @csrf
                <div class="flex wrap">
                    <div class="field mb-0" style="flex:1;min-width:220px;">
                        <label class="label">{{ __('map.upload_plan') }}</label>
                        <input type="file" name="plan" class="input" accept="image/*" required>
                        <div class="error">{{ __('map.upload_hint') }}</div>
                    </div>
                    <button class="btn btn-gold" style="align-self:end;">{{ __('map.upload') }}</button>
                </div>
            </form>

            @if ($planUrl)
                <div class="map-frame mt-2" id="editor-frame">
                    <img class="plan" src="{{ $planUrl }}" alt="{{ __('map.plan_alt') }}" id="plan-image">
                    <div class="map-overlay" id="map-overlay"></div>
                </div>
            @else
                <div class="map-frame mt-2">@include('partials.map-view', ['campsite' => $campsite, 'lots' => collect(), 'interactive' => false])</div>
            @endif
        </div>

        <div>
            <form method="POST" action="{{ route('owner.map.lots') }}" id="map-form" class="card card-pad">
                @csrf
                <input type="hidden" name="lots" id="lots-json" value="">
                <div class="eyebrow">{{ __('map.editor') }}</div>
                <h3>{{ __('map.draw_lots') }}</h3>
                <p class="text-muted" style="font-size:13px;">{{ __('map.editor_hint') }}</p>

                <div class="field">
                    <label class="label">{{ __('nav.camp_lots') }}</label>
                    <select id="lot-select" class="input">
                        <option value="">— {{ __('map.select_lot') }} —</option>
                        @foreach ($lots as $lot)
                            <option value="{{ $lot->id }}" data-shape="{{ $lot->shape }}">{{ $lot->code }} — {{ $lot->name }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label class="label">{{ __('map.tool') }}</label>
                    <div class="flex wrap">
                        <button type="button" class="btn btn-ghost btn-sm tool active" data-tool="rect">▭ {{ __('map.rectangle') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm tool" data-tool="polygon">⬡ {{ __('map.polygon') }}</button>
                        <button type="button" class="btn btn-danger btn-sm" id="clear-shape">{{ __('map.clear') }}</button>
                    </div>
                </div>

                <div class="flash flash-success" id="draw-status" style="display:none;"></div>
                <button class="btn btn-gold btn-block mt-2" id="save-map">{{ __('map.save_overlays') }}</button>
                <p class="text-muted mt-1" style="font-size:11px;">{{ __('map.version', ['v' => $campsite->plan_version]) }}</p>
            </form>

            @if ($lots->isEmpty())
                <div class="card card-pad mt-2">
                    <h3>{{ __('owner.add_lot') }}</h3>
                    <p class="text-muted" style="font-size:13px;">{{ __('map.need_lots') }}</p>
                    <a href="{{ route('owner.lots.create') }}" class="btn btn-ghost btn-sm">+ {{ __('owner.add_lot') }}</a>
                </div>
            @endif
        </div>
    </div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const overlay = document.getElementById('map-overlay');
        const select = document.getElementById('lot-select');
        const status = document.getElementById('draw-status');
        const json = document.getElementById('lots-json');
        if (!overlay || !select) return;

        const state = @json($lots->mapWithKeys(fn ($lot) => [$lot->id => ['id' => $lot->id, 'shape' => $lot->shape, 'coordinates' => $lot->coordinates ?: []]]));
        let tool = 'rect';
        let start = null;
        let temp = null;
        let points = [];

        const flash = (msg) => { status.textContent = msg; status.style.display = 'block'; };
        const pos = (e) => {
            const r = overlay.getBoundingClientRect();
            return { x: Math.max(0, Math.min(100, ((e.clientX - r.left) / r.width) * 100)), y: Math.max(0, Math.min(100, ((e.clientY - r.top) / r.height) * 100)) };
        };

        function render() {
            overlay.innerHTML = '';
            Object.values(state).forEach((item) => {
                const c = item.coordinates || {};
                if (item.shape === 'polygon' && (c.points || []).length > 2) {
                    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    svg.setAttribute('viewBox', '0 0 100 100');
                    svg.setAttribute('preserveAspectRatio', 'none');
                    svg.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;pointer-events:none;';
                    const poly = document.createElementNS('http://www.w3.org/2000/svg', 'polygon');
                    poly.setAttribute('points', c.points.map(p => p.x + ',' + p.y).join(' '));
                    poly.setAttribute('fill', 'rgba(192,144,48,.26)');
                    poly.setAttribute('stroke', '#c09030');
                    poly.setAttribute('stroke-width', '0.4');
                    poly.style.pointerEvents = 'auto';
                    poly.style.cursor = 'pointer';
                    poly.onclick = () => selectLot(item.id);
                    svg.appendChild(poly);
                    overlay.appendChild(svg);
                } else if (c.x !== undefined) {
                    const div = document.createElement('div');
                    div.className = 'map-lot';
                    div.textContent = (document.querySelector(`option[value="${item.id}"]`)?.textContent || '').split(' — ')[0];
                    div.style.cssText = `left:${c.x}%;top:${c.y}%;width:${c.w}%;height:${c.h}%;`;
                    div.onclick = () => selectLot(item.id);
                    overlay.appendChild(div);
                }
            });
        }

        function selectLot(id) {
            if (!id) return;
            select.value = id;
            const item = state[id];
            if (item) {
                document.querySelectorAll('.tool').forEach(b => b.classList.toggle('active', b.dataset.tool === item.shape));
                tool = item.shape;
                flash('{{ __('map.lot_selected') }}');
            }
        }

        overlay.addEventListener('mousedown', (e) => {
            if (tool !== 'rect' || !select.value || e.target.closest('.map-lot, polygon')) return;
            start = pos(e);
            temp = document.createElement('div');
            temp.className = 'map-lot';
            temp.style.borderStyle = 'dashed';
            overlay.appendChild(temp);
        });

        overlay.addEventListener('mousemove', (e) => {
            if (!start || !temp) return;
            const p = pos(e);
            temp.style.left = Math.min(start.x, p.x) + '%';
            temp.style.top = Math.min(start.y, p.y) + '%';
            temp.style.width = Math.abs(p.x - start.x) + '%';
            temp.style.height = Math.abs(p.y - start.y) + '%';
        });

        overlay.addEventListener('mouseup', (e) => {
            if (!start || !temp) return;
            const p = pos(e);
            const w = Math.abs(p.x - start.x), h = Math.abs(p.y - start.y);
            temp.remove();
            if (w > 1 && h > 1) {
                state[select.value] = { id: Number(select.value), shape: 'rect', coordinates: { x: Math.min(start.x,p.x), y: Math.min(start.y,p.y), w, h } };
                flash('{{ __('map.shape_saved') }}');
                render();
            }
            start = null; temp = null;
        });

        overlay.addEventListener('click', (e) => {
            if (tool !== 'polygon' || !select.value) return;
            if (e.target.closest('.map-lot, polygon')) return;
            points.push(pos(e));
            flash('{{ __('map.point_added') }} ' + points.length);
            renderTempPolygon();
        });

        overlay.addEventListener('dblclick', (e) => {
            if (tool !== 'polygon' || points.length < 3) return;
            state[select.value] = { id: Number(select.value), shape: 'polygon', coordinates: { points } };
            points = [];
            flash('{{ __('map.shape_saved') }}');
            render();
        });

        function renderTempPolygon() {
            overlay.querySelectorAll('.temp-poly').forEach(n => n.remove());
            if (!points.length) return;
            const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
            svg.setAttribute('viewBox', '0 0 100 100');
            svg.setAttribute('preserveAspectRatio', 'none');
            svg.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;pointer-events:none;';
            svg.classList.add('temp-poly');
            const poly = document.createElementNS('http://www.w3.org/2000/svg', 'polygon');
            poly.setAttribute('points', points.map(p => p.x + ',' + p.y).join(' '));
            poly.setAttribute('fill', 'rgba(192,144,48,.16)');
            poly.setAttribute('stroke', '#c09030');
            poly.setAttribute('stroke-width', '0.4');
            svg.appendChild(poly);
            overlay.appendChild(svg);
        }

        document.querySelectorAll('.tool').forEach(btn => btn.addEventListener('click', () => {
            tool = btn.dataset.tool;
            points = [];
            overlay.querySelectorAll('.temp-poly').forEach(n => n.remove());
            document.querySelectorAll('.tool').forEach(b => b.classList.toggle('active', b === btn));
        }));

        document.getElementById('clear-shape').addEventListener('click', () => {
            if (!select.value) return;
            delete state[select.value];
            points = [];
            render();
            flash('{{ __('map.cleared') }}');
        });

        document.getElementById('save-map').addEventListener('click', (event) => {
            event.preventDefault();
            json.value = JSON.stringify(Object.values(state));
            document.getElementById('map-form').submit();
        });

        select.addEventListener('change', () => selectLot(select.value));
        render();
    });
</script>
@endpush

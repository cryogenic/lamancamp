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
                        <div class="hint">{{ __('map.upload_hint') }}</div>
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

        <div class="map-editor-panel">
            <form method="POST" action="{{ route('owner.map.lots') }}" id="map-form" class="card card-pad">
                @csrf
                <input type="hidden" name="lots" id="lots-json" value="">
                <div class="eyebrow">{{ __('map.editor') }}</div>
                <h3>{{ __('map.draw_lots') }}</h3>
                <p class="text-muted" style="font-size:13px;">{{ __('map.editor_hint') }}</p>
                <p class="text-muted" style="font-size:13px;">{{ __('map.move_hint') }}</p>

                <div class="field">
                    <label class="label">{{ __('nav.camp_lots') }}</label>
                    <div class="lot-picker" id="lot-picker">
                        @foreach ($lots as $lot)
                            @php
                                $lotColor = $lot->color ?: '#C09030';
                                $placed = ! empty($lot->coordinates);
                            @endphp
                            <button type="button" class="lot-pill {{ $placed ? 'placed' : '' }}" data-lot-id="{{ $lot->id }}" data-color="{{ $lotColor }}">
                                <span class="lot-pill-dot" style="background:{{ $lotColor }};"></span>
                                <span class="lot-pill-text">
                                    <span class="lot-pill-code">{{ $lot->code }}</span>
                                    <span class="lot-pill-name">{{ $lot->name }}</span>
                                </span>
                                <span class="lot-pill-state">{{ $placed ? __('map.placed') : __('map.not_placed') }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <div class="field">
                    <label class="label" for="lot-color">{{ __('map.lot_color') }}</label>
                    <div class="color-row">
                        <input type="color" id="lot-color" class="color-input" value="#C09030">
                        @foreach (['#C09030', '#2F7D6D', '#3C6E9F', '#A8553A', '#7A5C9E', '#C06A2E'] as $preset)
                            <button type="button" class="color-swatch" data-color="{{ $preset }}" style="background:{{ $preset }};" aria-label="{{ $preset }}"></button>
                        @endforeach
                    </div>
                    <div class="hint">{{ __('map.color_hint') }}</div>
                </div>

                <div class="field">
                    <label class="label">{{ __('map.tool') }}</label>
                    <div class="flex wrap">
                        <button type="button" class="btn btn-ghost btn-sm tool active" data-tool="rect">▭ {{ __('map.rectangle') }}</button>
                        <button type="button" class="btn btn-ghost btn-sm tool" data-tool="circle">◯ {{ __('map.circle') }}</button>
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

@php
    $mapState = $lots->mapWithKeys(fn ($lot) => [$lot->id => [
        'id' => $lot->id,
        'shape' => $lot->shape,
        'color' => $lot->color ?: '#C09030',
        'coordinates' => $lot->coordinates ?: [],
    ]]);
@endphp

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', () => {
        const overlay = document.getElementById('map-overlay');
        const picker = document.getElementById('lot-picker');
        const colorInput = document.getElementById('lot-color');
        const status = document.getElementById('draw-status');
        const json = document.getElementById('lots-json');
        if (!overlay || !picker || !colorInput) return;

        const state = @json($mapState);
        let selectedLot = null;
        let tool = 'rect';
        let start = null;
        let temp = null;
        let points = [];
        let dragging = null;
        let suppressClick = false;

        const flash = (msg) => { status.textContent = msg; status.style.display = 'block'; };
        const pillFor = (id) => picker.querySelector(`.lot-pill[data-lot-id="${id}"]`);
        const labelFor = (id) => pillFor(id)?.querySelector('.lot-pill-code')?.textContent || '';
        const textColor = (hex) => {
            const clean = (hex || '#C09030').replace('#', '');
            if (clean.length !== 6) return '#ffffff';
            const r = parseInt(clean.slice(0, 2), 16);
            const g = parseInt(clean.slice(2, 4), 16);
            const b = parseInt(clean.slice(4, 6), 16);
            return (0.299 * r + 0.587 * g + 0.114 * b) / 255 > 0.62 ? '#12283f' : '#ffffff';
        };
        const isPlaced = (item) => !!item && ((item.coordinates?.points || []).length > 2 || item.coordinates?.x !== undefined);
        const syncPill = (item) => {
            const pill = pillFor(item.id);
            if (!pill) return;
            const color = item.color || '#C09030';
            pill.dataset.color = color;
            pill.querySelector('.lot-pill-dot').style.background = color;
            pill.querySelector('.lot-pill-state').textContent = isPlaced(item) ? @json(__('map.placed')) : @json(__('map.not_placed'));
            pill.classList.toggle('placed', isPlaced(item));
        };
        const pos = (e) => {
            const r = overlay.getBoundingClientRect();
            return { x: Math.max(0, Math.min(100, ((e.clientX - r.left) / r.width) * 100)), y: Math.max(0, Math.min(100, ((e.clientY - r.top) / r.height) * 100)) };
        };

        function render() {
            overlay.innerHTML = '';
            Object.values(state).forEach((item) => {
                syncPill(item);
                const c = item.coordinates || {};
                const color = item.color || '#C09030';
                if (item.shape === 'polygon' && (c.points || []).length > 2) {
                    const svg = document.createElementNS('http://www.w3.org/2000/svg', 'svg');
                    svg.setAttribute('viewBox', '0 0 100 100');
                    svg.setAttribute('preserveAspectRatio', 'none');
                    svg.style.cssText = 'position:absolute;inset:0;width:100%;height:100%;pointer-events:none;';
                    const poly = document.createElementNS('http://www.w3.org/2000/svg', 'polygon');
                    poly.setAttribute('points', c.points.map(p => p.x + ',' + p.y).join(' '));
                    poly.setAttribute('fill', color);
                    poly.setAttribute('stroke', selectedLot === item.id ? '#ffffff' : 'rgba(0,0,0,.32)');
                    poly.setAttribute('stroke-width', selectedLot === item.id ? '0.8' : '0.4');
                    poly.style.pointerEvents = 'auto';
                    poly.style.cursor = dragging && dragging.id === item.id ? 'grabbing' : 'grab';
                    poly.dataset.lotId = item.id;
                    poly.onclick = () => selectLot(item.id);
                    poly.addEventListener('mousedown', (event) => beginDrag(event, item.id));
                    svg.appendChild(poly);
                    overlay.appendChild(svg);
                } else if (c.x !== undefined) {
                    const div = document.createElement('div');
                    div.className = 'map-lot'
                        + (dragging && dragging.id === item.id ? ' dragging' : '')
                        + (selectedLot === item.id ? ' selected' : '');
                    div.dataset.lotId = item.id;
                    div.textContent = labelFor(item.id);
                    div.style.cssText = `left:${c.x}%;top:${c.y}%;width:${c.w}%;height:${c.h}%;background:${color};border-color:rgba(0,0,0,.32);color:${textColor(color)};`;
                    if (item.shape === 'circle') div.style.borderRadius = '50%';
                    div.onclick = () => selectLot(item.id);
                    div.addEventListener('mousedown', (event) => beginDrag(event, item.id));
                    overlay.appendChild(div);
                }
            });
        }

        function selectLot(id, options = {}) {
            const numeric = Number(id);
            const item = state[numeric];
            if (!item) return;

            selectedLot = numeric;
            picker.querySelectorAll('.lot-pill').forEach((pill) => {
                pill.classList.toggle('active', Number(pill.dataset.lotId) === selectedLot);
            });
            document.querySelectorAll('.tool').forEach(b => b.classList.toggle('active', b.dataset.tool === item.shape));
            tool = item.shape;
            colorInput.value = item.color || '#C09030';
            colorInput.disabled = false;
            document.querySelectorAll('.color-swatch').forEach((button) => { button.disabled = false; });

            if (!options.silent) flash('{{ __('map.lot_selected') }}');
            render();
        }

        function beginDrag(event, id) {
            if (event.button !== 0) return;
            const item = state[id];
            if (!item) return;
            if (item.shape === 'polygon' && (item.coordinates?.points || []).length < 3) return;
            if (item.shape !== 'polygon' && item.coordinates?.x === undefined) return;

            event.preventDefault();
            event.stopPropagation();

            dragging = {
                id,
                start: pos(event),
                moved: false,
                original: item.shape === 'polygon'
                    ? { points: item.coordinates.points.map((point) => ({ ...point })) }
                    : { ...item.coordinates },
            };
            document.body.style.userSelect = 'none';
            selectLot(id, { silent: true });
        }

        document.addEventListener('mousemove', (event) => {
            if (!dragging) return;
            const item = state[dragging.id];
            if (!item) return;

            const p = pos(event);
            let dx = p.x - dragging.start.x;
            let dy = p.y - dragging.start.y;

            if (!dragging.moved && Math.abs(dx) < 0.15 && Math.abs(dy) < 0.15) return;
            dragging.moved = true;

            if (item.shape === 'polygon') {
                const pts = dragging.original.points;
                const xs = pts.map((point) => point.x);
                const ys = pts.map((point) => point.y);
                dx = Math.max(-Math.min(...xs), Math.min(100 - Math.max(...xs), dx));
                dy = Math.max(-Math.min(...ys), Math.min(100 - Math.max(...ys), dy));
                item.coordinates = {
                    points: pts.map((point) => ({ x: point.x + dx, y: point.y + dy })),
                };
            } else {
                const original = dragging.original;
                dx = Math.max(-original.x, Math.min(100 - original.x - original.w, dx));
                dy = Math.max(-original.y, Math.min(100 - original.y - original.h, dy));
                item.coordinates = { x: original.x + dx, y: original.y + dy, w: original.w, h: original.h };
            }

            render();
        });

        document.addEventListener('mouseup', () => {
            if (!dragging) return;

            const moved = dragging.moved;
            dragging = null;
            document.body.style.userSelect = '';

            if (moved) {
                suppressClick = true;
                window.setTimeout(() => { suppressClick = false; }, 0);
                flash('{{ __('map.shape_moved') }}');
            }

            render();
        });

        overlay.addEventListener('mousedown', (e) => {
            if (!['rect', 'circle'].includes(tool) || !selectedLot || e.target.closest('.map-lot, polygon')) return;
            start = pos(e);
            temp = document.createElement('div');
            temp.className = 'map-lot';
            temp.style.borderStyle = 'dashed';
            if (tool === 'circle') temp.style.borderRadius = '50%';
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
                const id = Number(selectedLot);
                state[id] = {
                    id,
                    shape: tool === 'circle' ? 'circle' : 'rect',
                    color: state[id]?.color || colorInput.value || '#C09030',
                    coordinates: { x: Math.min(start.x, p.x), y: Math.min(start.y, p.y), w, h },
                };
                syncPill(state[id]);
                flash('{{ __('map.shape_saved') }}');
                render();
            }
            start = null; temp = null;
        });

        overlay.addEventListener('click', (e) => {
            if (suppressClick) { suppressClick = false; return; }
            if (tool !== 'polygon' || !selectedLot) return;
            if (e.target.closest('.map-lot, polygon')) return;
            points.push(pos(e));
            flash('{{ __('map.point_added') }} ' + points.length);
            renderTempPolygon();
        });

        overlay.addEventListener('dblclick', (e) => {
            if (tool !== 'polygon' || points.length < 3 || !selectedLot) return;
            const id = Number(selectedLot);
            state[id] = {
                id,
                shape: 'polygon',
                color: state[id]?.color || colorInput.value || '#C09030',
                coordinates: { points },
            };
            points = [];
            syncPill(state[id]);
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
            if (!selectedLot) return;
            const pill = pillFor(selectedLot);
            delete state[selectedLot];
            if (pill) {
                pill.classList.remove('placed');
                pill.querySelector('.lot-pill-state').textContent = @json(__('map.not_placed'));
            }
            points = [];
            render();
            flash('{{ __('map.cleared') }}');
        });

        document.getElementById('save-map').addEventListener('click', (event) => {
            event.preventDefault();
            json.value = JSON.stringify(Object.values(state));
            document.getElementById('map-form').submit();
        });

        picker.addEventListener('click', (event) => {
            const pill = event.target.closest('.lot-pill');
            if (pill) selectLot(pill.dataset.lotId);
        });

        const applyColor = (color) => {
            if (!selectedLot || !state[selectedLot]) {
                flash('{{ __('map.select_lot_first') }}');
                return;
            }
            state[selectedLot].color = color.toUpperCase();
            colorInput.value = color.toUpperCase();
            syncPill(state[selectedLot]);
            render();
        };

        colorInput.addEventListener('input', () => applyColor(colorInput.value));
        document.querySelectorAll('.color-swatch').forEach((button) => {
            button.addEventListener('click', () => {
                colorInput.value = button.dataset.color;
                applyColor(button.dataset.color);
            });
        });

        render();
    });
</script>
@endpush

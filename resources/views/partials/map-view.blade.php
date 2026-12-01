@php
    $planUrl = $campsite->plan_path ? asset('storage/'.ltrim($campsite->plan_path, '/')) : null;
    $mapLots = $lots ?? $campsite->lots;
    $interactive = $interactive ?? false;
@endphp

<div class="map-frame" id="site-map">
    @if ($planUrl)
        <img class="plan" src="{{ $planUrl }}" alt="{{ __('map.plan_alt') }}" style="width:100%;">
        <div class="map-overlay">
            @foreach ($mapLots as $lot)
                @php
                    $coords = is_array($lot->coordinates) ? $lot->coordinates : [];
                    $shape = $lot->shape ?? 'rect';
                    $disabled = $lot->status !== 'active' || in_array($lot->id, $unavailable ?? []);
                    $label = $lot->code;
                @endphp

                @if ($shape === 'polygon' && ! empty($coords['points']))
                    <svg viewBox="0 0 100 100" preserveAspectRatio="none" style="position:absolute;inset:0;width:100%;height:100%;pointer-events:none;">
                        <polygon points="{{ collect($coords['points'])->map(fn ($p) => ($p['x'] ?? 0).','.($p['y'] ?? 0))->implode(' ') }}"
                                 fill="{{ $disabled ? 'rgba(201,79,79,.22)' : 'rgba(192,144,48,.24)' }}"
                                 stroke="{{ $disabled ? '#c94f4f' : '#c09030' }}" stroke-width="0.4"
                                 style="pointer-events:auto;cursor:{{ $interactive ? 'pointer' : 'default' }}"
                                 onclick="window.lamanLotClick && lamanLotClick({{ $lot->id }})" />
                    </svg>
                @elseif (isset($coords['x'], $coords['y'], $coords['w'], $coords['h']))
                    <div class="map-lot {{ $disabled ? 'booked' : '' }}"
                         style="left:{{ $coords['x'] }}%;top:{{ $coords['y'] }}%;width:{{ $coords['w'] }}%;height:{{ $coords['h'] }}%;"
                         onclick="window.lamanLotClick && lamanLotClick({{ $lot->id }})">
                        {{ $label }}
                    </div>
                @endif
            @endforeach
        </div>
    @else
        <div class="map-empty">
            <div style="font-size:38px;">▦</div>
            <h3 class="mt-2">{{ __('map.no_plan') }}</h3>
            <p class="mb-0">{{ __('map.no_plan_desc') }}</p>
        </div>
    @endif
</div>

@php
    $planUrl = $campsite->plan_path ? asset('storage/'.ltrim($campsite->plan_path, '/')) : null;
    $mapLots = $lots ?? $campsite->lots;
    $interactive = $interactive ?? false;
    $labelColor = function (string $hex): string {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return '#ffffff';
        }
        $r = hexdec(substr($hex, 0, 2));
        $g = hexdec(substr($hex, 2, 2));
        $b = hexdec(substr($hex, 4, 2));
        return (0.299 * $r + 0.587 * $g + 0.114 * $b) / 255 > 0.62 ? '#12283f' : '#ffffff';
    };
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
                    $fill = $disabled ? '#c94f4f' : ($lot->color ?: '#c09030');
                    $textColor = $labelColor($fill);
                    $label = $lot->code;
                @endphp

                @if ($shape === 'polygon' && ! empty($coords['points']))
                    <svg viewBox="0 0 100 100" preserveAspectRatio="none" style="position:absolute;inset:0;width:100%;height:100%;pointer-events:none;">
                        <polygon points="{{ collect($coords['points'])->map(fn ($p) => ($p['x'] ?? 0).','.($p['y'] ?? 0))->implode(' ') }}"
                                 fill="{{ $fill }}"
                                 stroke="rgba(0,0,0,.32)" stroke-width="0.4"
                                 style="pointer-events:auto;cursor:{{ $interactive ? 'pointer' : 'default' }}"
                                 onclick="window.lamanLotClick && lamanLotClick({{ $lot->id }})" />
                    </svg>
                @elseif (isset($coords['x'], $coords['y'], $coords['w'], $coords['h']))
                    <div class="map-lot {{ $disabled ? 'booked' : '' }}"
                         style="left:{{ $coords['x'] }}%;top:{{ $coords['y'] }}%;width:{{ $coords['w'] }}%;height:{{ $coords['h'] }}%;background:{{ $fill }};border-color:rgba(0,0,0,.32);color:{{ $textColor }};{{ $shape === 'circle' ? 'border-radius:50%;' : '' }}"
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

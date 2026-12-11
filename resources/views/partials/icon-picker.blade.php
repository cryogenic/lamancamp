{{-- Radio-based icon picker. Usage: @include('partials.icon-picker', ['name' => 'icon', 'selected' => $facility->icon]) --}}
@php
    $pickerName = $name ?? 'icon';
    $pickerSelected = $selected ?? null;
@endphp
<div class="icon-picker">
    @foreach (\App\Support\FacilityIcons::keys() as $iconKey)
        <label class="icon-option">
            <input type="radio" name="{{ $pickerName }}" value="{{ $iconKey }}" @checked($pickerSelected === $iconKey)>
            <span class="icon-option-glyph">@include('partials.facility-icon', ['icon' => $iconKey])</span>
            <span class="icon-option-label">{{ \App\Support\FacilityIcons::label($iconKey) }}</span>
        </label>
    @endforeach
</div>

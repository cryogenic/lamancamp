@php
    $icon = $icon ?? null;
    $iconLabel = \App\Support\FacilityIcons::label($icon);
@endphp
@if ($iconLabel)
    <svg class="facility-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
        @switch($icon)
            @case('toilet')
                <path d="M5 10h9v1.8A4.7 4.7 0 0 1 9.3 16.5h-.1A4.7 4.7 0 0 1 4.5 11.8z" />
                <path d="M14 11h2.5v2.2" />
                <path d="M7 10V6.6A1.6 1.6 0 0 1 8.6 5H12" />
                @break
            @case('shower')
                <path d="M13 3.5v4" />
                <path d="M4 12h12.5a4.5 4.5 0 0 0-4.5-4.5h-.5" />
                <path d="M7 15.5v.01" /><path d="M11 15.5v.01" /><path d="M15 15.5v.01" />
                <path d="M9 19.5v.01" /><path d="M13 19.5v.01" />
                @break
            @case('water')
                <path d="M12 3.5c3 4 5 6.5 5 9.3a5 5 0 0 1-10 0C7 10 9 7.5 12 3.5z" />
                <path d="M10 13.2a2.2 2.2 0 0 0 2 2.1" />
                @break
            @case('power')
                <path d="M9 3.5v4.8" /><path d="M15 3.5v4.8" />
                <path d="M6.2 8.3h11.6v3.2a5.8 5.8 0 0 1-11.6 0z" />
                <path d="M12 17.3V20.5" />
                @break
            @case('wifi')
                <path d="M3.8 9.2a12.5 12.5 0 0 1 16.4 0" />
                <path d="M6.9 12.6a8.2 8.2 0 0 1 10.2 0" />
                <path d="M10 16a4 4 0 0 1 4 0" />
                <circle cx="12" cy="19.4" r="1" fill="currentColor" stroke="none" />
                @break
            @case('fire')
                <path d="M12 3.2c3.1 3.9 5.2 5.6 5.2 9a5.2 5.2 0 0 1-10.4 0c0-1.9.9-3.1 2-4.1.2 1.4.9 2.1 1.9 2.1.6-2.4 0-5 1.3-7z" />
                <path d="M12 12.4c1.2 1.4 1.9 2 1.9 3.2a1.9 1.9 0 1 1-3.8 0c0-.9.5-1.5 1.1-2" />
                @break
            @case('bbq')
                <path d="M4 9.5h16l-2.2 5.2H6.2z" />
                <path d="M8.2 14.7 6.6 20.5" /><path d="M15.8 14.7l1.6 5.8" />
                <path d="M12 3.3v3.4" />
                @break
            @case('kitchen')
                <path d="M7 3.5v6a2 2 0 0 1-4 0v-6" /><path d="M5 11.7v8.8" />
                <path d="M15.5 3.5c-1.9 0-3.2 2.1-3.2 5s1.2 4.2 3.2 4.2v7.8" />
                @break
            @case('fridge')
                <rect x="6" y="3" width="12" height="18" rx="2.2" />
                <path d="M6 10.2h12" />
                <path d="M9 6.2v2.2" /><path d="M9 13.2v2.2" />
                @break
            @case('picnic')
                <path d="M2.8 10.2h18.4" />
                <path d="M5.4 10.2 3.6 20.4" /><path d="M18.6 10.2l1.8 10.2" />
                <path d="M6.6 14.6h10.8" />
                <path d="M6 14.6l-1.2 5.8" /><path d="M18 14.6l1.2 5.8" />
                @break
            @case('tent')
                <path d="M12 3.6 3 20.4h18z" />
                <path d="M12 3.6v16.8" />
                <path d="M8.7 20.4 12 13l3.3 7.4" />
                @break
            @case('parking')
                <path d="M5 16.4h14" />
                <path d="M6.4 16.4v-5l2-4.4h7.2l2 4.4v5" />
                <path d="M6.4 11.4h11.2" />
                <circle cx="8.6" cy="17.9" r="1.5" /><circle cx="15.4" cy="17.9" r="1.5" />
                @break
            @case('lake')
                <path d="M2.8 8.4c1.9-1.9 3.9-1.9 5.8 0s3.9 1.9 5.8 0 3.9-1.9 5.8 0" />
                <path d="M2.8 13c1.9-1.9 3.9-1.9 5.8 0s3.9 1.9 5.8 0 3.9-1.9 5.8 0" />
                <path d="M2.8 17.6c1.9-1.9 3.9-1.9 5.8 0s3.9 1.9 5.8 0 3.9-1.9 5.8 0" />
                @break
            @case('boat')
                <path d="M2.8 15.4h18.4l-3 5H5.8z" />
                <path d="M6.2 15.4V8.2h6.6l4.4 7.2" />
                <path d="M8.6 4.4v3.8" />
                @break
            @case('playground')
                <path d="M3 17.5h18" />
                <path d="M12 17.5V8" /><circle cx="12" cy="5.6" r="2.1" />
                <path d="M5.6 17.5 4.4 14" /><path d="M18.4 17.5 19.6 14" />
                @break
            @case('pet')
                <circle cx="7.4" cy="9.4" r="1.9" /><circle cx="16.6" cy="9.4" r="1.9" />
                <circle cx="10.6" cy="5.9" r="1.7" /><circle cx="13.4" cy="5.9" r="1.7" />
                <path d="M12 12.2c2.5 0 4.4 1.9 4.4 4.1 0 1.6-1.3 2.7-2.9 2.3-.5-.1-.9-.1-1.5-.1s-1 0-1.5.1c-1.6.4-2.9-.7-2.9-2.3 0-2.2 1.9-4.1 4.4-4.1z" />
                @break
            @case('accessible')
                <circle cx="10.6" cy="16" r="4.9" />
                <path d="M10.6 11.1V6.2a1.9 1.9 0 1 1 3.8 0" />
                <path d="M10.6 11.1h3.9l1.1 3.2" />
                @break
            @case('trash')
                <path d="M3.8 6.6h16.4" />
                <path d="M9 6.6V4.4h6v2.2" />
                <path d="M6 6.6 7.2 20.4h9.6L18 6.6" />
                <path d="M10.2 10.6v6" /><path d="M13.8 10.6v6" />
                @break
            @case('washer')
                <rect x="4.2" y="3" width="15.6" height="18" rx="2.2" />
                <circle cx="12" cy="14.2" r="4.1" />
                <circle cx="8.2" cy="6.4" r=".9" fill="currentColor" stroke="none" />
                <circle cx="11.4" cy="6.4" r=".9" fill="currentColor" stroke="none" />
                @break
            @case('security')
                <path d="M12 3.2 19.2 5.8v6c0 4.1-3 7.2-7.2 8.6-4.2-1.4-7.2-4.5-7.2-8.6v-6z" />
                <path d="m9.3 11.8 1.9 1.9 3.5-3.8" />
                @break
        @endswitch
    </svg>
@elseif ($icon)
    <span class="facility-emoji">{{ $icon }}</span>
@endif

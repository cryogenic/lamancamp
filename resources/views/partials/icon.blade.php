{{--
    Inline stroke icons for the dashboard sidebar.
    Usage: @include('partials.icon', ['name' => 'grid'])
--}}
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
    @switch($name)
        @case('grid')
            <rect x="3" y="3" width="7" height="7" rx="2" /><rect x="14" y="3" width="7" height="7" rx="2" />
            <rect x="3" y="14" width="7" height="7" rx="2" /><rect x="14" y="14" width="7" height="7" rx="2" />
            @break
        @case('home')
            <path d="M4 10.5 12 4l8 6.5" /><path d="M6 9.8V20h12V9.8" /><path d="M10 20v-5h4v5" />
            @break
        @case('image')
            <rect x="3" y="4" width="18" height="16" rx="2.5" /><circle cx="8.5" cy="9.5" r="1.5" />
            <path d="m21 15-4.5-4.5a1.5 1.5 0 0 0-2.1 0L6 19" />
            @break
        @case('map')
            <path d="M3 6.5 9 4l6 2.5L21 4v13.5L15 20l-6-2.5L3 20z" /><path d="M9 4v13.5" /><path d="M15 6.5V20" />
            @break
        @case('tag')
            <path d="M12.6 3.5H20v7.4l-8.8 8.8a2 2 0 0 1-2.8 0l-4.6-4.6a2 2 0 0 1 0-2.8z" /><circle cx="16.5" cy="7.5" r="1.2" />
            @break
        @case('layers')
            <path d="m12 3 8.5 4.5L12 12 3.5 7.5z" /><path d="m3.5 12.5 8.5 4.5 8.5-4.5" /><path d="m3.5 16.8 8.5 4.5 8.5-4.5" />
            @break
        @case('calendar')
            <rect x="3" y="5" width="18" height="16" rx="2.5" /><path d="M3 10h18" /><path d="M8 3v4" /><path d="M16 3v4" />
            <path d="M8 14h3" /><path d="M8 17.5h6" />
            @break
        @case('users')
            <circle cx="9" cy="8" r="3.2" /><path d="M3.5 20a5.5 5.5 0 0 1 11 0" /><path d="M16.5 5.2a3 3 0 0 1 0 5.6" /><path d="M18 14.4a5 5 0 0 1 3 4.6" />
            @break
        @case('shield')
            <path d="M12 3.5 19.5 6v6.2c0 4.2-3.1 7.4-7.5 8.8-4.4-1.4-7.5-4.6-7.5-8.8V6z" /><path d="m9.2 12.2 2 2 3.6-3.9" />
            @break
        @case('star')
            <path d="m12 3.5 2.6 5.6 6 .8-4.4 4.2 1.1 6-5.3-3-5.3 3 1.1-6L3.4 9.9l6-.8z" />
            @break
        @case('file')
            <path d="M13.5 3.5H7a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V9z" /><path d="M13.5 3.5V9H19" />
            <path d="M8.5 13h7" /><path d="M8.5 16.5h4.5" />
            @break
        @case('settings')
            <circle cx="12" cy="12" r="3.1" />
            <path d="M19.4 14.4a1.6 1.6 0 0 0 .3 1.8l.1.1a2 2 0 1 1-2.8 2.8l-.1-.1a1.6 1.6 0 0 0-1.8-.3 1.6 1.6 0 0 0-1 1.5V21a2 2 0 1 1-4 0v-.2a1.6 1.6 0 0 0-1-1.5 1.6 1.6 0 0 0-1.8.3l-.1.1a2 2 0 1 1-2.8-2.8l.1-.1a1.6 1.6 0 0 0 .3-1.8 1.6 1.6 0 0 0-1.5-1H3a2 2 0 1 1 0-4h.2a1.6 1.6 0 0 0 1.5-1 1.6 1.6 0 0 0-.3-1.8l-.1-.1a2 2 0 1 1 2.8-2.8l.1.1a1.6 1.6 0 0 0 1.8.3H9a1.6 1.6 0 0 0 1-1.5V3a2 2 0 1 1 4 0v.2a1.6 1.6 0 0 0 1 1.5 1.6 1.6 0 0 0 1.8-.3l.1-.1a2 2 0 1 1 2.8 2.8l-.1.1a1.6 1.6 0 0 0-.3 1.8V9a1.6 1.6 0 0 0 1.5 1H21a2 2 0 1 1 0 4h-.2a1.6 1.6 0 0 0-1.4 1z" />
            @break
        @case('login')
            <path d="M14 4h4.5A2.5 2.5 0 0 1 21 6.5v11A2.5 2.5 0 0 1 18.5 20H14" /><path d="M10 8 6 12l4 4" /><path d="M6 12h9" />
            @break
        @case('logout')
            <path d="M10 4H5.5A2.5 2.5 0 0 0 3 6.5v11A2.5 2.5 0 0 0 5.5 20H10" /><path d="m14 8 4 4-4 4" /><path d="M18 12H9" />
            @break
        @case('cart')
            <circle cx="9" cy="20" r="1.6" /><circle cx="17" cy="20" r="1.6" />
            <path d="M3 4h2l2.2 9.2a1 1 0 0 0 1 .8h9.6a1 1 0 0 0 1-.8L21 7H7" />
            @break
        @default
            <circle cx="12" cy="12" r="8" />
    @endswitch
</svg>

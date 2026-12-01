@if (session('success'))
    <div class="container mt-2" style="padding-inline:0;">
        <div class="flash flash-success">{{ session('success') }}</div>
    </div>
@endif

@if (session('error'))
    <div class="container mt-2" style="padding-inline:0;">
        <div class="flash flash-error">{{ session('error') }}</div>
    </div>
@endif

@if ($errors->any())
    <div class="container mt-2" style="padding-inline:0;">
        <div class="flash flash-error">
            <strong>{{ __('validation.general') }}</strong>
            <ul style="margin:8px 0 0;padding-left:20px;">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

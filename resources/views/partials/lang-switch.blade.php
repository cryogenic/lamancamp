<form method="POST" action="{{ route('locale.update') }}" class="lang-switch">
    @csrf
    <input type="hidden" name="redirect" value="{{ request()->fullUrl() }}">
    <button type="submit" name="locale" value="en" class="{{ app()->getLocale() === 'en' ? 'active' : '' }}">EN</button>
    <button type="submit" name="locale" value="ms" class="{{ app()->getLocale() === 'ms' ? 'active' : '' }}">MS</button>
</form>

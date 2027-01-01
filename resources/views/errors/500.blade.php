@php
    // Standalone: no auth/DB. Locale from the app (SetLocale already ran for
    // in-app errors), else the session if it is available, else French.
    try {
        $sessionLocale = session('locale');
    } catch (Throwable) {
        $sessionLocale = null;
    }
    $locale = in_array(app()->getLocale(), ['fr', 'ar', 'en'], true) && app()->getLocale() !== 'fr'
        ? app()->getLocale()
        : (in_array($sessionLocale, ['fr', 'ar', 'en'], true) ? $sessionLocale : app()->getLocale());
    if (! in_array($locale, ['fr', 'ar', 'en'], true)) {
        $locale = 'fr';
    }
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $locale === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('app.error_500_title', [], $locale) }} — Khayati</title>
    <style>
        body { margin:0; min-height:100vh; display:grid; place-items:center; background:#FAF6EF; color:#1E2423; font-family:system-ui,sans-serif; }
        main { text-align:center; padding:2rem; max-width:32rem; }
        .code { font-size:4rem; font-weight:700; color:#0F3D3E; margin:0; }
        .stitch { height:2px; width:8rem; margin:1.25rem auto; background-image:linear-gradient(to right,#D99A2B 55%,transparent 45%); background-size:14px 2px; background-repeat:repeat-x; }
        a { display:inline-block; margin-top:1.5rem; padding:.65rem 1.4rem; border-radius:999px; background:#0F3D3E; color:#FAF6EF; text-decoration:none; font-weight:700; }
        a:hover { background:#D99A2B; color:#1E2423; }
    </style>
</head>
<body>
    <main>
        <p class="code">500</p>
        <div class="stitch" aria-hidden="true"></div>
        <h1>{{ __('app.error_500_title', [], $locale) }}</h1>
        <p>{{ __('app.error_500_text', [], $locale) }}</p>
        <a href="{{ url('/') }}">{{ __('app.error_home', [], $locale) }}</a>
    </main>
</body>
</html>

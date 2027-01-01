<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @auth <meta name="theme-url" content="{{ route('settings.theme') }}"> @endauth
    <meta name="description" content="@yield('meta_description', __('discovery.meta_home'))">
    <title>@hasSection('title')@yield('title') — @endif{{ config('app.name', 'Khayati') }} — {{ __('app.tagline') }}</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,500;9..144,600&family=Manrope:wght@400;500;600;700&family=IBM+Plex+Sans+Arabic:wght@400;500;600&display=swap" rel="stylesheet">
    <script>try{var t=@json(auth()->user()?->theme); if(t==='system'||!t) t=localStorage.getItem('khayati-theme');if(t==='dark'||(!t&&matchMedia('(prefers-color-scheme: dark)').matches))document.documentElement.classList.add('dark')}catch(e){}</script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-ivory text-ink antialiased dark:bg-ink dark:text-ivory min-h-screen flex flex-col">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded-full focus:bg-emerald-atelier focus:px-5 focus:py-2.5 focus:text-sm focus:font-bold focus:text-ivory">{{ __('app.skip_to_content') }}</a>
    <x-navbar />
    <main id="main-content" tabindex="-1" class="flex-1 outline-none">
        @if (session('status')) <div class="mx-auto max-w-6xl px-4 pt-5"><p class="rounded-2xl bg-emerald-atelier text-ivory px-5 py-3 text-sm font-semibold" role="status">{{ session('status') }}</p></div> @endif
        @yield('content')
    </main>
    <x-footer />
</body>
</html>

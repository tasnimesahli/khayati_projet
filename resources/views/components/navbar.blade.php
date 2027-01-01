<header class="border-b border-emerald-atelier/10 bg-ivory/90 dark:bg-ink/90 backdrop-blur sticky top-0 z-40">
    <nav class="mx-auto max-w-6xl px-4 py-3 flex items-center gap-4" aria-label="Khayati">
        <a href="{{ route('home') }}" class="flex items-center gap-3 shrink-0">
            <img src="{{ asset('images/khayati-mark.svg') }}" alt="Khayati" class="h-11 w-11 dark:hidden">
            <img src="{{ asset('images/khayati-mark-dark.svg') }}" alt="Khayati" class="h-11 w-11 hidden dark:block">
            <span class="leading-tight">
                <span class="font-display text-2xl font-semibold text-emerald-atelier dark:text-ivory block">{{ app()->getLocale() === 'ar' ? 'خياطي' : 'Khayati' }}</span>
                <span class="text-[10px] tracking-[0.3em] uppercase text-clay">{{ __('app.tagline') }}</span>
            </span>
        </a>
        <div class="ms-auto flex items-center gap-2 sm:gap-4 text-sm font-medium">
            <a href="{{ route('home') }}" class="hidden md:inline text-emerald-atelier dark:text-ivory hover:text-clay">{{ __('app.nav_home') }}</a>
            <a href="{{ route('tailors.index') }}" class="hidden md:inline text-emerald-atelier dark:text-ivory hover:text-clay">{{ __('app.nav_explore') }}</a>
            <a href="{{ route('tailors.search') }}" class="hidden lg:inline text-emerald-atelier dark:text-ivory hover:text-clay">{{ __('app.nav_search') }}</a>
            <a href="{{ route('tracking.show') }}" class="hidden md:inline text-emerald-atelier dark:text-ivory hover:text-clay">{{ __('app.nav_track') }}</a>
            @auth
                <a href="{{ route('requests.index') }}" class="hidden md:inline hover:text-clay">{{ __('marketplace.nav_requests') }}</a>
                @if (auth()->user()->isClient())
                    <a href="{{ route('client.orders.index') }}" class="hidden lg:inline hover:text-clay">{{ __('workshop.nav_my_orders') }}</a>
                    <a href="{{ route('client.profile') }}" class="hidden lg:inline hover:text-clay">{{ __('marketplace.nav_my_profile') }}</a>
                @else
                    <a href="{{ route('dashboard') }}" class="hidden lg:inline hover:text-clay">{{ __('workshop.nav_dashboard') }}</a>
                    <a href="{{ route('clients.index') }}" class="hidden xl:inline hover:text-clay">{{ __('workshop.nav_clients') }}</a>
                    <a href="{{ route('orders.index') }}" class="hidden xl:inline hover:text-clay">{{ __('workshop.nav_orders') }}</a>
                    <a href="{{ route('portfolio.index') }}" class="hidden lg:inline hover:text-clay">{{ __('marketplace.nav_portfolio') }}</a>
                @endif
                <a href="{{ route('notifications.index') }}" class="relative px-2 py-1" aria-label="{{ __('notifications.title') }}"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
                    @if (auth()->user()->unreadNotifications()->count()) <span class="absolute -top-1 -end-1 rounded-full bg-clay text-white text-[10px] font-bold px-1.5">{{ auth()->user()->unreadNotifications()->count() }}</span> @endif
                </a>
                <a href="{{ route('settings.index') }}" class="hidden sm:inline hover:text-clay">{{ auth()->user()->name }}</a>
                <form method="POST" action="{{ route('logout') }}">@csrf <button class="btn-ghost !px-3 !py-1 text-xs">{{ __('auth.logout') }}</button></form>
            @else
                <a href="{{ route('login') }}" class="hover:text-clay">{{ __('auth.login') }}</a>
                <a href="{{ route('register') }}" class="btn-primary !px-4 !py-1.5 text-xs">{{ __('auth.register') }}</a>
            @endauth
            <form method="POST" action="{{ route('locale.update') }}" class="flex items-center gap-1" aria-label="{{ __('app.language') }}">
                @csrf
                @foreach (['fr' => 'FR', 'ar' => 'عر', 'en' => 'EN'] as $code => $label)
                    <button type="submit" name="locale" value="{{ $code }}" @class(['px-2 py-1 rounded-full border text-xs font-semibold', 'bg-emerald-atelier text-ivory border-emerald-atelier' => app()->getLocale() === $code, 'border-emerald-atelier/30 hover:border-saffron' => app()->getLocale() !== $code])>{{ $label }}</button>
                @endforeach
            </form>
            <button type="button" data-theme-toggle aria-label="{{ __('app.theme') }}" class="px-2 py-1 rounded-full border border-emerald-atelier/30 text-xs font-semibold hover:border-saffron">◐</button>
        </div>
    </nav>
</header>

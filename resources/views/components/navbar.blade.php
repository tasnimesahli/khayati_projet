@php
    $user = auth()->user();
    $unread = $user ? $user->unreadNotifications()->count() : 0;
    $profileUrl = $user
        ? ($user->isTailor() && $user->tailorProfile ? route('tailors.show', $user->tailorProfile->slug) : route('client.profile'))
        : null;
@endphp
<header class="sticky top-0 z-40 border-b border-stone-200 bg-white/95 backdrop-blur dark:border-white/10 dark:bg-[#101716]/95">
    <nav class="mx-auto flex max-w-6xl items-center gap-3 px-4 py-2.5" aria-label="Khayati">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2">
            <img src="{{ asset('images/khayati-mark.svg') }}" alt="Khayati" class="h-9 w-9 dark:hidden">
            <img src="{{ asset('images/khayati-mark-dark.svg') }}" alt="Khayati" class="hidden h-9 w-9 dark:block">
            <span class="font-display text-xl font-bold text-emerald-atelier dark:text-white">{{ app()->getLocale() === 'ar' ? 'خياطي' : 'Khayati' }}</span>
        </a>
        <div class="ms-auto hidden items-center gap-5 md:flex">
            <a href="{{ route('tailors.index') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('tailors.*')])>{{ __('demo.discover_tailors') }}</a>
            @if (! $user || $user->isClient())
                <a href="{{ route('tracking.show') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('tracking.*')])>{{ __('app.nav_track') }}</a>
            @endif
            @auth
                @if ($user->isTailor())
                    <a href="{{ route('dashboard') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('dashboard', 'orders.*', 'clients.*')])>{{ __('demo.atelier') }}</a>
                    <a href="{{ route('requests.index') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('requests.*')])>{{ __('demo.dashboard_requests') }}</a>
                @else
                    <a href="{{ route('requests.index') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('requests.*')])>{{ __('demo.my_requests') }}</a>
                    <a href="{{ route('client.orders.index') }}" @class(['nav-link', 'nav-link-active' => request()->routeIs('client.orders.*')])>{{ __('demo.my_orders') }}</a>
                @endif
            @endauth
        </div>
        <div class="ms-auto flex items-center gap-1.5 md:ms-0">
            <form method="POST" action="{{ route('locale.update') }}" class="hidden items-center gap-1 sm:flex" aria-label="{{ __('app.language') }}">
                @csrf
                @foreach (['fr' => 'FR', 'ar' => 'عر', 'en' => 'EN'] as $code => $label)
                    <button type="submit" name="locale" value="{{ $code }}"
                            @class(['rounded-full px-2 py-1 text-xs font-semibold', 'bg-emerald-atelier text-white' => app()->getLocale() === $code, 'text-stone-500 hover:text-emerald-atelier dark:text-stone-400' => app()->getLocale() !== $code])>{{ $label }}</button>
                @endforeach
            </form>
            <button type="button" data-theme-toggle aria-label="{{ __('app.theme') }}"
                    class="rounded-full p-2 text-stone-500 transition hover:bg-stone-soft hover:text-emerald-atelier dark:text-stone-300 dark:hover:bg-white/10">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
            </button>
            @auth
                <a href="{{ route('notifications.index') }}" class="relative rounded-full p-2 text-stone-600 transition hover:bg-stone-soft hover:text-emerald-atelier dark:text-stone-200 dark:hover:bg-white/10" aria-label="{{ __('notifications.title') }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
                    @if ($unread)
                        <span class="absolute -end-0.5 -top-0.5 min-w-4 rounded-full bg-clay px-1 text-center text-[10px] font-bold leading-4 text-white">{{ $unread > 99 ? '99+' : $unread }}</span>
                    @endif
                </a>
                <a href="{{ route('settings.index') }}" class="rounded-full p-2 text-stone-600 transition hover:bg-stone-soft hover:text-emerald-atelier dark:text-stone-200 dark:hover:bg-white/10" aria-label="{{ __('demo.settings') }}">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1Z"/></svg>
                </a>
                <a href="{{ $profileUrl }}" aria-label="{{ __('demo.my_profile') }}" class="ms-1 shrink-0">
                    <x-user-avatar :user="$user" size="h-9 w-9 text-xs" :ring="true" />
                </a>
                <form method="POST" action="{{ route('logout') }}" class="hidden lg:block">
                    @csrf
                    <button class="nav-link px-2">{{ __('auth.logout') }}</button>
                </form>
            @else
                <a href="{{ route('login') }}" class="nav-link px-2">{{ __('auth.login') }}</a>
                <a href="{{ route('register') }}" class="btn-primary !px-4 !py-2">{{ __('auth.register') }}</a>
            @endauth
            <button type="button" data-mobile-nav-button aria-expanded="false" aria-label="{{ __('demo.menu') }}"
                    class="rounded-full p-2 text-stone-600 hover:bg-stone-soft dark:text-stone-200 dark:hover:bg-white/10 md:hidden">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </nav>
    <div data-mobile-nav class="hidden border-t border-stone-200 px-4 py-3 dark:border-white/10 md:hidden">
        <div class="flex flex-col gap-1">
            <a href="{{ route('tailors.index') }}" class="nav-link py-2">{{ __('demo.discover_tailors') }}</a>
            @if (! $user || $user->isClient())
                <a href="{{ route('tracking.show') }}" class="nav-link py-2">{{ __('app.nav_track') }}</a>
            @endif
            @auth
                @if ($user->isTailor())
                    <a href="{{ route('dashboard') }}" class="nav-link py-2">{{ __('demo.atelier') }}</a>
                    <a href="{{ route('requests.index') }}" class="nav-link py-2">{{ __('demo.dashboard_requests') }}</a>
                    <a href="{{ route('orders.index') }}" class="nav-link py-2">{{ __('demo.dashboard_orders') }}</a>
                    <a href="{{ route('clients.index') }}" class="nav-link py-2">{{ __('demo.dashboard_clients') }}</a>
                @else
                    <a href="{{ route('requests.index') }}" class="nav-link py-2">{{ __('demo.my_requests') }}</a>
                    <a href="{{ route('client.orders.index') }}" class="nav-link py-2">{{ __('demo.my_orders') }}</a>
                @endif
                <a href="{{ $profileUrl }}" class="nav-link py-2">{{ __('demo.my_profile') }}</a>
                <a href="{{ route('settings.index') }}" class="nav-link py-2">{{ __('demo.settings') }}</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-link py-2">{{ __('auth.logout') }}</button></form>
            @endauth
            <form method="POST" action="{{ route('locale.update') }}" class="flex gap-1 pt-2" aria-label="{{ __('app.language') }}">
                @csrf
                @foreach (['fr' => 'FR', 'ar' => 'عر', 'en' => 'EN'] as $code => $label)
                    <button type="submit" name="locale" value="{{ $code }}"
                            @class(['rounded-full px-3 py-1 text-xs font-semibold', 'bg-emerald-atelier text-white' => app()->getLocale() === $code, 'border border-stone-300 text-stone-600 dark:border-white/20 dark:text-stone-300' => app()->getLocale() !== $code])>{{ $label }}</button>
                @endforeach
            </form>
        </div>
    </div>
</header>

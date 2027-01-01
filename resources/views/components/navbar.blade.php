@php
    $user = auth()->user();
    $unread = $user ? $user->unreadNotifications()->count() : 0;
    $profileUrl = $user
        ? ($user->isTailor() && $user->tailorProfile ? route('tailors.show', $user->tailorProfile->slug) : route('client.profile'))
        : null;
@endphp
<header class="sticky top-0 z-40 border-b border-line bg-white dark:border-[#2E4A45] dark:bg-[#0E1B1A]">
    <nav class="mx-auto flex h-16 max-w-[1240px] items-center gap-4 px-4 sm:px-6" aria-label="Khayati">
        <a href="{{ route('home') }}" class="flex shrink-0 items-center gap-2.5">
            <span class="flex h-[34px] w-[34px] items-center justify-center rounded-[10px] bg-stone-soft dark:bg-[#1A2E2B]">
                <img src="{{ asset('images/khayati-mark.svg') }}" alt="" class="h-6 w-6 dark:hidden">
                <img src="{{ asset('images/khayati-mark-dark.svg') }}" alt="" class="hidden h-6 w-6 dark:block">
            </span>
            <span class="font-display text-[1.25rem] font-extrabold tracking-[-0.03em] text-emerald-atelier dark:text-white">{{ app()->getLocale() === 'ar' ? 'خياطي' : 'Khayati' }}</span>
        </a>
        <div class="mx-auto hidden items-center gap-[26px] lg:flex">
            <a href="{{ route('home') }}" @class(['nav-link py-1.5', 'nav-link-active' => request()->routeIs('home')])>{{ __('app.nav_home') }}</a>
            <a href="{{ route('tailors.index') }}" @class(['nav-link py-1.5', 'nav-link-active' => request()->routeIs('tailors.*')])>{{ __('demo.discover_tailors') }}</a>
            @if (! $user || $user->isClient())
                <a href="{{ route('tracking.show') }}" @class(['nav-link py-1.5', 'nav-link-active' => request()->routeIs('tracking.*')])>{{ __('app.nav_track') }}</a>
            @endif
            @auth
                @if ($user->isTailor())
                    <a href="{{ route('dashboard') }}" @class(['nav-link py-1.5', 'nav-link-active' => request()->routeIs('dashboard', 'orders.*', 'clients.*')])>{{ __('demo.atelier') }}</a>
                    <a href="{{ route('requests.index') }}" @class(['nav-link py-1.5', 'nav-link-active' => request()->routeIs('requests.*')])>{{ __('demo.dashboard_requests') }}</a>
                @else
                    <a href="{{ route('requests.index') }}" @class(['nav-link py-1.5', 'nav-link-active' => request()->routeIs('requests.*')])>{{ __('demo.my_requests') }}</a>
                    <a href="{{ route('client.orders.index') }}" @class(['nav-link py-1.5', 'nav-link-active' => request()->routeIs('client.orders.*')])>{{ __('demo.my_orders') }}</a>
                @endif
                <a href="{{ route('settings.index') }}" @class(['nav-link py-1.5', 'nav-link-active' => request()->routeIs('settings.*')])>{{ __('demo.settings') }}</a>
            @endauth
        </div>
        <div class="ms-auto flex items-center gap-2.5 lg:ms-0">
            <form method="POST" action="{{ route('locale.update') }}" class="hidden items-center rounded-full border border-line p-[3px] dark:border-[#2E4A45] md:flex" aria-label="{{ __('app.language') }}">
                @csrf
                @foreach (['fr' => 'FR', 'ar' => 'عر', 'en' => 'EN'] as $code => $label)
                    <button type="submit" name="locale" value="{{ $code }}"
                            @class(['rounded-full px-2.5 py-1 text-[0.78rem] font-semibold', 'bg-emerald-atelier text-white dark:bg-stone-100 dark:text-emerald-deep' => app()->getLocale() === $code, 'text-muted hover:text-emerald-atelier dark:text-stone-400' => app()->getLocale() !== $code])>{{ $label }}</button>
                @endforeach
            </form>
            <button type="button" data-theme-toggle aria-label="{{ __('app.theme') }}"
                    class="hidden h-[38px] w-[38px] items-center justify-center rounded-full border border-line text-stone-600 transition hover:border-emerald-atelier hover:text-emerald-atelier dark:border-[#2E4A45] dark:text-stone-200 md:flex">
                <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
            </button>
            @auth
                <a href="{{ route('notifications.index') }}" class="relative flex h-[38px] w-[38px] items-center justify-center rounded-full border border-line text-stone-600 transition hover:border-emerald-atelier hover:text-emerald-atelier dark:border-[#2E4A45] dark:text-stone-200" aria-label="{{ __('notifications.title') }}">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/></svg>
                    @if ($unread)
                        <span class="absolute -end-0.5 -top-0.5 min-w-4 rounded-full bg-saffron px-1 text-center text-[10px] font-bold leading-4 text-emerald-deep">{{ $unread > 99 ? '99+' : $unread }}</span>
                    @endif
                </a>
                <a href="{{ $profileUrl }}" aria-label="{{ __('demo.my_profile') }}" class="shrink-0">
                    <x-user-avatar :user="$user" size="h-9 w-9 text-xs" :ring="true" />
                </a>
            @else
                <a href="{{ route('login') }}" class="btn-ghost btn-sm hidden md:inline-flex">{{ __('auth.login') }}</a>
                <a href="{{ route('register') }}" class="btn-primary btn-sm !px-3.5 !py-2 !text-[0.83rem] md:!px-4 md:!py-[7px] md:!text-[0.85rem]">{{ __('auth.register') }}</a>
            @endauth
            <button type="button" data-mobile-nav-button aria-expanded="false" aria-label="{{ __('demo.menu') }}"
                    class="p-2 text-emerald-atelier dark:text-stone-100 lg:hidden">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
            </button>
        </div>
    </nav>
    <div data-mobile-nav class="hidden border-t border-line px-6 pb-[22px] pt-3.5 dark:border-[#2E4A45] lg:hidden">
        <div class="flex flex-col">
            <a href="{{ route('home') }}" class="nav-link py-3 !text-base">{{ __('app.nav_home') }}</a>
            <a href="{{ route('tailors.index') }}" class="nav-link py-3 !text-base">{{ __('demo.discover_tailors') }}</a>
            @if (! $user || $user->isClient())
                <a href="{{ route('tracking.show') }}" class="nav-link py-3 !text-base">{{ __('app.nav_track') }}</a>
            @endif
            @auth
                @if ($user->isTailor())
                    <a href="{{ route('dashboard') }}" class="nav-link py-3 !text-base">{{ __('demo.atelier') }}</a>
                    <a href="{{ route('requests.index') }}" class="nav-link py-3 !text-base">{{ __('demo.dashboard_requests') }}</a>
                    <a href="{{ route('orders.index') }}" class="nav-link py-3 !text-base">{{ __('demo.dashboard_orders') }}</a>
                    <a href="{{ route('clients.index') }}" class="nav-link py-3 !text-base">{{ __('demo.dashboard_clients') }}</a>
                @else
                    <a href="{{ route('requests.index') }}" class="nav-link py-3 !text-base">{{ __('demo.my_requests') }}</a>
                    <a href="{{ route('client.orders.index') }}" class="nav-link py-3 !text-base">{{ __('demo.my_orders') }}</a>
                @endif
                <a href="{{ $profileUrl }}" class="nav-link py-3 !text-base">{{ __('demo.my_profile') }}</a>
                <a href="{{ route('settings.index') }}" class="nav-link py-3 !text-base">{{ __('demo.settings') }}</a>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="nav-link py-3 !text-base">{{ __('auth.logout') }}</button></form>
            @else
                <a href="{{ route('login') }}" class="nav-link py-3 !text-base">{{ __('auth.login') }}</a>
            @endauth
            <div class="flex items-center gap-3 pt-3">
                <form method="POST" action="{{ route('locale.update') }}" class="flex items-center rounded-full border border-line p-[3px] dark:border-[#2E4A45]" aria-label="{{ __('app.language') }}">
                    @csrf
                    @foreach (['fr' => 'FR', 'ar' => 'عر', 'en' => 'EN'] as $code => $label)
                        <button type="submit" name="locale" value="{{ $code }}"
                                @class(['rounded-full px-2.5 py-1 text-[0.78rem] font-semibold', 'bg-emerald-atelier text-white dark:bg-stone-100 dark:text-emerald-deep' => app()->getLocale() === $code, 'text-muted dark:text-stone-400' => app()->getLocale() !== $code])>{{ $label }}</button>
                    @endforeach
                </form>
                <button type="button" data-theme-toggle aria-label="{{ __('app.theme') }}"
                        class="flex h-[38px] w-[38px] items-center justify-center rounded-full border border-line text-stone-600 dark:border-[#2E4A45] dark:text-stone-200">
                    <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/></svg>
                </button>
            </div>
        </div>
    </div>
</header>

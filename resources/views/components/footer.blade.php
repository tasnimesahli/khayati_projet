<footer class="mt-[88px] border-t border-line bg-white pb-7 pt-16 dark:border-[#24484A] dark:bg-[#0A1F20]">
    <div class="mx-auto max-w-6xl px-6">
        <div class="mb-11 flex flex-wrap gap-10">
            <div class="min-w-[220px] flex-1">
                <a href="{{ route('home') }}" class="mb-3.5 flex items-center gap-2.5">
                    <span class="flex h-[34px] w-[34px] items-center justify-center rounded-[10px] bg-stone-soft dark:bg-[#123334]">
                        <img src="{{ asset('images/khayati-mark.svg') }}" alt="" class="h-6 w-6 dark:hidden">
                        <img src="{{ asset('images/khayati-mark-dark.svg') }}" alt="" class="hidden h-6 w-6 dark:block">
                    </span>
                    <span class="font-display text-[1.2rem] font-extrabold tracking-[-0.03em] text-emerald-atelier dark:text-white">{{ app()->getLocale() === 'ar' ? 'خياطي' : 'Khayati' }}</span>
                </a>
                <p class="max-w-[260px] text-[0.9rem] text-muted dark:text-stone-400">{{ __('app.footer') }}</p>
            </div>
            <nav aria-label="{{ __('demo.discover_tailors') }}">
                <h3 class="mb-4 text-[0.92rem] font-bold text-emerald-atelier dark:text-white">{{ __('demo.discover_tailors') }}</h3>
                <a href="{{ route('tailors.index') }}" class="mb-1 block py-1 text-[0.9rem] text-muted hover:text-emerald-atelier dark:text-stone-400 dark:hover:text-white">{{ __('demo.discover_tailors') }}</a>
                @if (! auth()->check() || auth()->user()->isClient())
                    <a href="{{ route('tracking.show') }}" class="mb-1 block py-1 text-[0.9rem] text-muted hover:text-emerald-atelier dark:text-stone-400 dark:hover:text-white">{{ __('app.nav_track') }}</a>
                @endif
                <a href="{{ route('home') }}" class="mb-1 block py-1 text-[0.9rem] text-muted hover:text-emerald-atelier dark:text-stone-400 dark:hover:text-white">{{ __('app.nav_home') }}</a>
            </nav>
            <nav aria-label="{{ __('demo.settings') }}">
                <h3 class="mb-4 text-[0.92rem] font-bold text-emerald-atelier dark:text-white">{{ __('demo.settings') }}</h3>
                @auth
                    <a href="{{ auth()->user()->isTailor() && auth()->user()->tailorProfile ? route('tailors.show', auth()->user()->tailorProfile->slug) : route('client.profile') }}" class="mb-1 block py-1 text-[0.9rem] text-muted hover:text-emerald-atelier dark:text-stone-400 dark:hover:text-white">{{ __('demo.my_profile') }}</a>
                    <a href="{{ route('settings.index') }}" class="mb-1 block py-1 text-[0.9rem] text-muted hover:text-emerald-atelier dark:text-stone-400 dark:hover:text-white">{{ __('demo.settings') }}</a>
                @else
                    <a href="{{ route('login') }}" class="mb-1 block py-1 text-[0.9rem] text-muted hover:text-emerald-atelier dark:text-stone-400 dark:hover:text-white">{{ __('auth.login') }}</a>
                    <a href="{{ route('register') }}" class="mb-1 block py-1 text-[0.9rem] text-muted hover:text-emerald-atelier dark:text-stone-400 dark:hover:text-white">{{ __('auth.register') }}</a>
                @endauth
            </nav>
        </div>
        <p class="border-t border-line pt-6 text-center text-[0.84rem] text-muted dark:border-[#24484A] dark:text-stone-400">© {{ now()->year }} Khayati. {{ __('app.footer') }}</p>
    </div>
</footer>

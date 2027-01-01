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
            <span class="hidden md:inline text-emerald-atelier dark:text-ivory">{{ __('app.nav_home') }}</span>
            <span class="hidden md:inline opacity-60">{{ __('app.nav_explore') }}</span>
            <span class="hidden lg:inline opacity-60">{{ __('app.nav_track') }}</span>
            <form method="POST" action="{{ route('locale.update') }}" class="flex items-center gap-1" aria-label="Language">
                @csrf
                @foreach (['fr' => 'FR', 'ar' => 'عر', 'en' => 'EN'] as $code => $label)
                    <button type="submit" name="locale" value="{{ $code }}" @class(['px-2 py-1 rounded-full border text-xs font-semibold', 'bg-emerald-atelier text-ivory border-emerald-atelier' => app()->getLocale() === $code, 'border-emerald-atelier/30 hover:border-saffron' => app()->getLocale() !== $code])>{{ $label }}</button>
                @endforeach
            </form>
            <button type="button" data-theme-toggle aria-label="{{ __('app.theme') }}" class="px-2 py-1 rounded-full border border-emerald-atelier/30 text-xs font-semibold hover:border-saffron">◐</button>
        </div>
    </nav>
</header>

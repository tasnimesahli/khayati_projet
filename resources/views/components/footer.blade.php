<footer class="border-t border-stone-200 py-8 dark:border-white/10">
    <div class="mx-auto flex max-w-6xl flex-col items-center gap-3 px-4 text-sm text-stone-500 dark:text-stone-400 sm:flex-row">
        <img src="{{ asset('images/khayati-mark.svg') }}" alt="" class="h-8 w-8 dark:hidden">
        <img src="{{ asset('images/khayati-mark-dark.svg') }}" alt="" class="hidden h-8 w-8 dark:block">
        <p>{{ __('app.footer') }}</p>
        <nav class="flex gap-4 sm:ms-auto" aria-label="Khayati">
            <a href="{{ route('tailors.index') }}" class="hover:text-emerald-atelier dark:hover:text-white">{{ __('demo.discover_tailors') }}</a>
            @if (! auth()->check() || auth()->user()->isClient())
                <a href="{{ route('tracking.show') }}" class="hover:text-emerald-atelier dark:hover:text-white">{{ __('app.nav_track') }}</a>
            @endif
        </nav>
    </div>
</footer>

@props(['tailor'])
@php($profile = $tailor->tailorProfile)
@php($coverUrl = $tailor->coverPortfolioItem?->imageUrl() ?: $tailor->avatarUrl())
@php($avatarUrl = $tailor->avatarUrl())
@php($initials = collect(explode(' ', trim($profile->shop_name ?: $tailor->name)))->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode(''))
<article data-filter-card
         data-city="{{ $profile->city }}"
         data-specialty="{{ $profile->specialty }}"
         data-search="{{ mb_strtolower($tailor->name.' '.($profile->shop_name ?? '').' '.($profile->specialty ?? '').' '.$profile->city) }}"
         data-rating="{{ $profile->average_rating ?? 0 }}"
         data-reviews="{{ $profile->reviews_count }}"
         data-name="{{ mb_strtolower($profile->shop_name ?: $tailor->name) }}"
         class="overflow-hidden rounded-[14px] border border-line bg-white transition hover:border-emerald-atelier dark:border-[#2E4A45] dark:bg-[#162624] dark:hover:border-stone-100">
    <a href="{{ route('tailors.show', $profile->slug) }}" aria-label="{{ $profile->shop_name ?: $tailor->name }}" class="group relative block aspect-[4/5] overflow-hidden sm:aspect-[3/4] bg-gradient-to-br from-emerald-atelier to-[#1A5C4D]">
        <span aria-hidden="true" class="absolute inset-0 flex items-center justify-center text-5xl font-extrabold tracking-wide text-white/85">{{ $initials }}</span>
        @if ($coverUrl)
            <img data-card-cover src="{{ $coverUrl }}" alt="{{ $profile->shop_name ?: $tailor->name }}" loading="lazy"
                 @if ($avatarUrl && $avatarUrl !== $coverUrl) onerror="this.onerror=function(){this.remove()};this.src=@js($avatarUrl)" @else onerror="this.remove()" @endif
                 class="absolute inset-0 h-full w-full object-cover object-center transition duration-500 group-hover:scale-[1.04]">
        @endif
    </a>
    <div class="p-[18px]">
        <div class="mb-2.5 flex items-center gap-3">
            <a href="{{ route('tailors.show', $profile->slug) }}" aria-label="{{ $profile->shop_name ?: $tailor->name }}" class="shrink-0">
                <x-tailor-avatar :tailor="$tailor" size="h-11 w-11 text-base" />
            </a>
            <div class="min-w-0">
                <h3 class="mb-1 truncate text-[1.02rem] font-bold text-emerald-atelier dark:text-white">
                    <a class="hover:underline" href="{{ route('tailors.show', $profile->slug) }}">{{ $profile->shop_name ?: $tailor->name }}</a>
                </h3>
                <p class="flex items-center gap-1 truncate text-[0.85rem] text-muted dark:text-stone-400">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" class="shrink-0"><path d="M20 10c0 6-8 12-8 12S4 16 4 10a8 8 0 1 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                    <span class="truncate">@if ($tailor->show_city){{ \App\Support\Cities::label($profile->city) }}@endif @if ($tailor->username)· {{ '@'.$tailor->username }}@endif</span>
                </p>
            </div>
        </div>
        <div class="mb-2 flex items-center justify-between gap-2">
            @if ($profile->specialty)
                <span class="rounded-full bg-stone-soft px-[11px] py-[3px] text-[0.78rem] font-semibold text-emerald-atelier dark:bg-[#1A2E2B] dark:text-stone-100">{{ $profile->specialty }}</span>
            @else
                <span></span>
            @endif
            @if ($profile->average_rating !== null && $profile->reviews_count > 0)
                <span class="inline-flex items-baseline gap-1" aria-label="{{ __('discovery.rating_out_of', ['rating' => \App\Support\Format::rating($profile->average_rating)]) }}">
                    <span class="text-[0.85rem] text-saffron" aria-hidden="true">★</span>
                    <strong class="text-[0.92rem] font-bold text-emerald-atelier dark:text-white">{{ \App\Support\Format::rating($profile->average_rating) }}</strong>
                    <span class="text-[0.82rem] text-muted dark:text-stone-400">({{ trans_choice('discovery.reviews', $profile->reviews_count, ['count' => $profile->reviews_count]) }})</span>
                </span>
            @else
                <span class="text-[0.82rem] text-muted dark:text-stone-400">{{ __('discovery.no_reviews') }}</span>
            @endif
        </div>
        @if ($profile->bio)
            <p class="mb-3 line-clamp-2 text-[0.92rem] text-muted dark:text-stone-300">{{ $profile->bio }}</p>
        @endif
        <a href="{{ route('tailors.show', $profile->slug) }}" class="btn-ghost btn-sm w-full">{{ __('discovery.view_profile') }}</a>
    </div>
</article>

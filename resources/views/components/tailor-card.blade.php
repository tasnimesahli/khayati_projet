@props(['tailor'])
@php($profile = $tailor->tailorProfile)
<article data-filter-card
         data-city="{{ $profile->city }}"
         data-specialty="{{ $profile->specialty }}"
         data-search="{{ mb_strtolower($tailor->name.' '.($profile->shop_name ?? '').' '.($profile->specialty ?? '').' '.$profile->city) }}"
         data-rating="{{ $profile->average_rating ?? 0 }}"
         data-reviews="{{ $profile->reviews_count }}"
         data-name="{{ mb_strtolower($profile->shop_name ?: $tailor->name) }}"
         class="card !p-5 flex flex-col gap-3 transition hover:border-emerald-atelier/40">
    <div class="flex items-center gap-3">
        <a href="{{ route('tailors.show', $profile->slug) }}" aria-label="{{ $profile->shop_name ?: $tailor->name }}">
            <x-tailor-avatar :tailor="$tailor" size="h-14 w-14 text-lg" />
        </a>
        <div class="min-w-0">
            <h3 class="truncate font-bold text-emerald-atelier dark:text-white">
                <a class="hover:underline" href="{{ route('tailors.show', $profile->slug) }}">{{ $profile->shop_name ?: $tailor->name }}</a>
            </h3>
            <p class="truncate text-sm text-stone-500 dark:text-stone-400">
                @if ($tailor->username){{ '@'.$tailor->username }} · @endif
                @if ($tailor->show_city){{ \App\Support\Cities::label($profile->city) }}@endif
                @if ($profile->specialty) · {{ $profile->specialty }}@endif
            </p>
            <x-rating-stars :rating="$profile->average_rating" :count="$profile->reviews_count" />
        </div>
    </div>
    @if ($profile->bio)
        <p class="text-sm text-stone-600 dark:text-stone-300 line-clamp-2">{{ $profile->bio }}</p>
    @endif
    <a href="{{ route('tailors.show', $profile->slug) }}" class="btn-ghost mt-auto self-start !py-1.5">{{ __('discovery.view_profile') }}</a>
</article>

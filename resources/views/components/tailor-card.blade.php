@props(['tailor'])
@php($profile = $tailor->tailorProfile)
<article class="card flex flex-col gap-4 hover:border-saffron/60 transition">
    <div class="flex items-start gap-4">
        <x-tailor-avatar :tailor="$tailor" />
        <div class="min-w-0">
            <h3 class="font-display text-xl leading-snug text-emerald-atelier dark:text-ivory">
                <a class="hover:text-clay" href="{{ route('tailors.show', $profile->slug) }}">{{ $profile->shop_name ?: $tailor->name }}</a>
            </h3>
            <p class="text-sm opacity-75">{{ $tailor->name }}</p>
            <p class="mt-1 text-sm font-semibold text-clay">{{ \App\Support\Cities::label($profile->city) }}@if ($profile->specialty) · {{ $profile->specialty }}@endif</p>
        </div>
    </div>
    <x-rating-stars :rating="$profile->average_rating" :count="$profile->reviews_count" />
    @if ($profile->bio)
        <p class="text-sm opacity-80 line-clamp-3">{{ $profile->bio }}</p>
    @endif
    <a href="{{ route('tailors.show', $profile->slug) }}" class="btn-primary mt-auto self-start">{{ __('discovery.view_profile') }}</a>
</article>

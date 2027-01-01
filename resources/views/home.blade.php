@extends('layouts.app')
@section('title', __('app.nav_home'))
@section('meta_description', __('discovery.meta_home'))
@section('content')
<div data-live-filter>
<section class="mx-auto max-w-6xl px-6 pb-10 pt-[86px] lg:pt-[86px]">
    <div class="grid items-center gap-11 lg:grid-cols-[1.05fr_0.95fr] lg:gap-16">
        <div>
            <span class="chip !px-3.5 !py-[5px] !text-[0.78rem] !text-muted dark:!text-stone-300">
                <span class="h-1.5 w-1.5 rounded-full bg-saffron" aria-hidden="true"></span>
                {{ __('demo.hero_chip') }}
            </span>
            <h1 class="font-display mb-5 mt-[22px] text-[2.25rem] font-extrabold leading-[1.08] tracking-[-0.035em] text-emerald-atelier dark:text-white sm:text-[3.1rem]">{{ __('demo.hero_title') }}</h1>
            <p class="mb-8 max-w-[480px] text-[1.08rem] text-muted dark:text-stone-300">{{ __('demo.hero_text') }}</p>
        </div>
        <img src="{{ asset('images/hero-arch-garment.svg') }}" alt="" class="hero-float mx-auto w-full max-w-[380px] rounded-[18px] border border-line dark:border-[#24484A] lg:ms-auto lg:me-0 lg:max-w-[460px]">
    </div>

    <div class="mt-11 flex flex-wrap gap-2.5">
        <div class="min-w-[180px] flex-1">
            <x-dropdown name="city" filter="city"
                        :options="array_merge([['value' => '', 'label' => __('demo.all_cities')]], collect($cities)->map(fn ($c) => ['value' => $c, 'label' => \App\Support\Cities::label($c)])->all())"
                        selected="" />
        </div>
        <div class="min-w-[180px] flex-1">
            <x-dropdown name="specialty" filter="specialty"
                        :options="array_merge([['value' => '', 'label' => __('demo.all_specialties')]], collect($categories)->map(fn ($c) => ['value' => $c, 'label' => $c])->all())"
                        selected="" />
        </div>
    </div>
</section>

<section class="mx-auto max-w-6xl px-6 py-6" aria-labelledby="recommended-title">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-6 border-t border-line pt-7 dark:border-[#24484A]">
        <h2 id="recommended-title" class="section-title">{{ __('demo.recommended_title') }}</h2>
        <a href="{{ route('tailors.index') }}" class="btn-ghost btn-sm">{{ __('discovery.view_all') }}</a>
    </div>
    <p class="mb-5 min-h-9 text-[0.92rem] font-semibold text-muted dark:text-stone-400" role="status"
       data-filter-count data-template="{{ trans_choice('demo.results_count', 2, ['count' => ':count']) }}">{{ trans_choice('demo.results_count', $featuredTailors->count(), ['count' => $featuredTailors->count()]) }}</p>
    <div data-filter-grid class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($featuredTailors as $tailor)
            <x-tailor-card :tailor="$tailor" />
        @endforeach
    </div>
    <div data-filter-empty class="card hidden text-center">
        <p class="font-semibold">{{ __('demo.no_results') }}</p>
        <button type="button" data-filter-reset class="btn-ghost mt-4">{{ __('demo.reset_filters') }}</button>
    </div>
</section>

<section class="mx-auto max-w-6xl px-6 py-6" aria-labelledby="categories-title">
    <div class="mb-11 border-t border-line pt-7 dark:border-[#24484A]">
        <h2 id="categories-title" class="section-title">{{ __('demo.categories_title') }}</h2>
    </div>
    <div class="flex flex-wrap gap-3" aria-label="{{ __('demo.categories') }}">
        @foreach ($categories as $category)
            <button type="button" data-filter-category="{{ $category }}" aria-pressed="false"
                    class="min-w-[150px] flex-1 rounded-[14px] border border-stone-soft bg-stone-soft px-[18px] py-6 text-start transition hover:border-emerald-atelier hover:bg-white aria-pressed:border-emerald-atelier aria-pressed:bg-white dark:border-[#123334] dark:bg-[#123334] dark:hover:border-stone-100 dark:hover:bg-[#0F2B2C]">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="#8A5F14" stroke-width="1.8" aria-hidden="true" class="mb-3"><path d="M12 3v3M12 6 4 10l2 5 3-1v7h6v-7l3 1 2-5-8-4Z"/></svg>
                <strong class="block text-base font-bold text-emerald-atelier dark:text-white">{{ $category }}</strong>
                <span class="text-[0.84rem] text-muted dark:text-stone-400">{{ __('demo.cat_'.strtolower($category)) }}</span>
            </button>
        @endforeach
    </div>
</section>
</div>

<section class="mx-auto max-w-6xl px-6 py-6" aria-labelledby="how-title">
    <div class="mb-11 border-t border-line pt-7 dark:border-[#24484A]">
        <h2 id="how-title" class="section-title">{{ __('discovery.how_title') }}</h2>
    </div>
    <div class="grid gap-8 md:grid-cols-3 md:gap-10">
        @foreach ([1, 2, 3] as $step)
            <article class="border-t-2 border-emerald-atelier pt-[22px] dark:border-stone-100">
                <p class="mb-3.5 text-[0.85rem] font-extrabold tracking-[0.08em] text-[#8A5F14] dark:text-saffron">0{{ $step }}</p>
                <h3 class="mb-2 text-[1.12rem] font-bold text-emerald-atelier dark:text-white">{{ __('demo.how_'.$step.'_title') }}</h3>
                <p class="text-[0.92rem] text-muted dark:text-stone-300">{{ __('demo.how_'.$step.'_text') }}</p>
            </article>
        @endforeach
    </div>
</section>

<section class="mx-auto max-w-6xl px-6 py-6" aria-labelledby="tracking-title">
    <div class="grid items-center gap-8 lg:grid-cols-2 lg:gap-12">
        <div>
            <h2 id="tracking-title" class="section-title">{{ __('demo.tracking_heading') }}</h2>
            <p class="mt-2 max-w-[560px] text-[0.98rem] text-muted dark:text-stone-300">{{ __('demo.tracking_text') }}</p>
        </div>
        <form method="GET" action="{{ route('tracking.show') }}" class="flex flex-wrap gap-2.5" role="search">
            <label class="sr-only" for="home-tracking-code">{{ __('tracking.code') }}</label>
            <input id="home-tracking-code" name="code" required autocomplete="off" autocapitalize="characters" spellcheck="false"
                   placeholder="{{ __('tracking.code_placeholder') }}" class="field min-w-[200px] flex-1 uppercase tracking-[1.5px]" dir="ltr">
            <button type="submit" class="btn-primary shrink-0">{{ __('tracking.submit') }}</button>
        </form>
    </div>
</section>

@if ($latestReviews->isNotEmpty())
<section class="mx-auto max-w-6xl px-6 py-6" aria-labelledby="reviews-title">
    <div class="mb-11 border-t border-line pt-7 dark:border-[#24484A]">
        <h2 id="reviews-title" class="section-title">{{ __('demo.reviews_heading') }}</h2>
    </div>
    <div class="grid gap-6 md:grid-cols-3">
        @foreach ($latestReviews as $review)
            <article class="border-t-2 border-emerald-atelier pt-5 dark:border-stone-100">
                <p class="text-[0.85rem] tracking-[1px] text-saffron" aria-label="{{ __('discovery.rating_out_of', ['rating' => $review->stars]) }}">{{ str_repeat('★', $review->stars) }}{{ str_repeat('☆', 5 - $review->stars) }}</p>
                @if ($review->comment)<p class="mb-3.5 mt-2.5 text-[0.94rem] text-muted dark:text-stone-300">« {{ $review->comment }} »</p>@endif
                <p class="font-bold text-emerald-atelier dark:text-white">{{ $review->client?->name }}
                    @if ($review->is_verified)<span class="badge-saffron ms-2">{{ __('demo.verified_order') }}</span>@endif
                </p>
                @if ($review->tailor?->tailorProfile)
                    <a href="{{ route('tailors.show', $review->tailor->tailorProfile->slug) }}" class="mt-1 inline-block text-[0.9rem] font-semibold text-emerald-atelier hover:underline dark:text-saffron">{{ $review->tailor->tailorProfile->shop_name ?: $review->tailor->name }}</a>
                @endif
            </article>
        @endforeach
    </div>
</section>
@endif

<section class="mx-auto max-w-6xl px-6 pb-6 pt-6">
    <div class="flex flex-wrap items-center justify-between gap-8 rounded-[18px] bg-stone-soft px-[22px] py-8 dark:bg-[#123334] sm:p-12">
        <div>
            <h2 class="font-display max-w-[520px] text-[1.7rem] font-bold leading-[1.2] text-emerald-atelier dark:text-white">{{ __('demo.tailor_cta_title') }}</h2>
            <p class="mt-2 max-w-[520px] text-muted dark:text-stone-300">{{ __('demo.tailor_cta_text') }}</p>
        </div>
        <a href="{{ route('register') }}" class="btn-primary">{{ __('demo.tailor_cta_button') }}</a>
    </div>
</section>
@endsection

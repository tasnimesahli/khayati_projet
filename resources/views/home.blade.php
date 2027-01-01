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
                {{ __('site.hero_chip') }}
            </span>
            <h1 class="font-display mb-5 mt-[22px] text-[2.25rem] font-extrabold leading-[1.08] tracking-[-0.035em] text-emerald-atelier dark:text-white sm:text-[3.1rem]">{{ __('site.hero_title') }}</h1>
            <p class="mb-8 max-w-[480px] text-[1.08rem] text-muted dark:text-stone-300">{{ __('site.hero_text') }}</p>
        </div>
        <div class="relative mx-auto w-full max-w-[420px] lg:ms-auto lg:me-0 lg:max-w-[470px]">
            <div class="hero-float relative overflow-hidden rounded-t-[999px] rounded-b-[22px] border border-line shadow-[0_28px_60px_-28px_rgba(15,61,62,0.45)] dark:border-[#2E4A45]">
                <img data-hero-photo src="https://images.pexels.com/photos/33408992/pexels-photo-33408992.jpeg?auto=compress&cs=tinysrgb&w=1000&h=1250&fit=crop&crop=bottom"
                     alt="{{ __('site.hero_photo_alt') }}" fetchpriority="high"
                     class="aspect-[4/5] w-full object-cover object-[50%_82%] transition duration-700 hover:scale-[1.03]">
                <span class="absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-[#0F3D3E]/55 to-transparent" aria-hidden="true"></span>
                <span class="absolute bottom-5 start-5 inline-flex items-center gap-2 rounded-full bg-white/92 px-4 py-2 text-[0.82rem] font-bold text-emerald-atelier shadow-lg backdrop-blur dark:bg-[#162624]/92 dark:text-white">
                    <span class="h-1.5 w-1.5 rounded-full bg-saffron" aria-hidden="true"></span>
                    Caftan · Takchita · Djellaba
                </span>
            </div>
            <div class="absolute -bottom-7 -start-3 hidden w-[34%] overflow-hidden rounded-t-[999px] rounded-b-[16px] border-4 border-[#F5F3EF] shadow-[0_22px_45px_-20px_rgba(15,61,62,0.55)] dark:border-[#0E1B1A] sm:block">
                <img src="https://images.pexels.com/photos/38002053/pexels-photo-38002053.jpeg?auto=compress&cs=tinysrgb&w=500&h=650&fit=crop&crop=bottom"
                     alt="{{ __('site.hero_secondary_alt') }}" loading="lazy"
                     class="aspect-[3/4] w-full object-cover object-[50%_82%] transition duration-700 hover:scale-[1.05]">
            </div>
            <span class="absolute -end-2 top-10 hidden rotate-3 rounded-full border border-line bg-white px-4 py-2 text-[0.8rem] font-bold text-[#8A5F14] shadow-lg dark:border-[#2E4A45] dark:bg-[#162624] dark:text-saffron md:block" aria-hidden="true">✦ Khayati</span>
        </div>
    </div>

    <div class="mt-11 flex flex-wrap gap-2.5">
        <div class="min-w-[180px] flex-1">
            <x-dropdown name="city" filter="city"
                        :options="array_merge([['value' => '', 'label' => __('site.all_cities')]], collect($cities)->map(fn ($c) => ['value' => $c, 'label' => \App\Support\Cities::label($c)])->all())"
                        selected="" />
        </div>
        <div class="min-w-[180px] flex-1">
            <x-dropdown name="specialty" filter="specialty"
                        :options="array_merge([['value' => '', 'label' => __('site.all_specialties')]], collect($categories)->map(fn ($c) => ['value' => $c, 'label' => $c])->all())"
                        selected="" />
        </div>
    </div>
</section>

<section class="mx-auto max-w-6xl px-6 py-6" aria-labelledby="recommended-title">
    <div class="mb-5 flex flex-wrap items-end justify-between gap-6 border-t border-line pt-7 dark:border-[#2E4A45]">
        <h2 id="recommended-title" class="section-title">{{ __('site.recommended_title') }}</h2>
        <a href="{{ route('tailors.index') }}" class="btn-ghost btn-sm">{{ __('discovery.view_all') }}</a>
    </div>
    <p class="mb-5 min-h-9 text-[0.92rem] font-semibold text-muted dark:text-stone-400" role="status"
       data-filter-count data-template="{{ trans_choice('site.results_count', 2, ['count' => ':count']) }}">{{ trans_choice('site.results_count', $featuredTailors->count(), ['count' => $featuredTailors->count()]) }}</p>
    <div data-filter-grid class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($featuredTailors as $tailor)
            <x-tailor-card :tailor="$tailor" />
        @endforeach
    </div>
    <div data-filter-empty class="card hidden text-center">
        <p class="font-semibold">{{ __('site.no_results') }}</p>
        <button type="button" data-filter-reset class="btn-ghost mt-4">{{ __('site.reset_filters') }}</button>
    </div>
</section>

<section class="mx-auto max-w-6xl px-6 py-6" aria-labelledby="categories-title">
    <div class="mb-11 border-t border-line pt-7 dark:border-[#2E4A45]">
        <h2 id="categories-title" class="section-title">{{ __('site.categories_title') }}</h2>
    </div>
    @php
        $categoryPhotos = [
            'Caftan' => 33393744,
            'Takchita' => 24784124,
            'Djellaba' => 38002055,
            'Costume' => 15654407,
            'Retouches' => 20453561,
        ];
    @endphp
    <div class="flex flex-wrap gap-3" aria-label="{{ __('site.categories') }}">
        @foreach ($categories as $category)
            <button type="button" data-filter-category="{{ $category }}" aria-pressed="false"
                    class="group min-w-[150px] flex-1 overflow-hidden rounded-[14px] border border-stone-soft bg-stone-soft text-start transition hover:-translate-y-0.5 hover:border-emerald-atelier hover:bg-white hover:shadow-[0_18px_35px_-22px_rgba(15,61,62,0.5)] aria-pressed:border-emerald-atelier aria-pressed:bg-white aria-pressed:ring-2 aria-pressed:ring-saffron/60 dark:border-[#1A2E2B] dark:bg-[#1A2E2B] dark:hover:border-stone-100 dark:hover:bg-[#162624]">
                <span class="block overflow-hidden">
                    <img src="https://images.pexels.com/photos/{{ $categoryPhotos[$category] ?? 33393744 }}/pexels-photo-{{ $categoryPhotos[$category] ?? 33393744 }}.jpeg?auto=compress&cs=tinysrgb&w=600&h=520&fit=crop&crop=bottom"
                         alt="" loading="lazy" class="aspect-[10/7] w-full object-cover object-[50%_82%] transition duration-500 group-hover:scale-[1.06]">
                </span>
                <span class="block px-[18px] py-4">
                    <strong class="block text-base font-bold text-emerald-atelier dark:text-white">{{ $category }}</strong>
                    <span class="text-[0.84rem] text-muted dark:text-stone-400">{{ __('site.cat_'.strtolower($category)) }}</span>
                </span>
            </button>
        @endforeach
    </div>
</section>
</div>

<section class="mx-auto max-w-6xl px-6 py-6" aria-labelledby="how-title">
    <div class="mb-11 border-t border-line pt-7 dark:border-[#2E4A45]">
        <h2 id="how-title" class="section-title">{{ __('discovery.how_title') }}</h2>
    </div>
    <div class="grid gap-8 md:grid-cols-3 md:gap-10">
        @foreach ([1, 2, 3] as $step)
            <article class="border-t-2 border-emerald-atelier pt-[22px] dark:border-stone-100">
                <p class="mb-3.5 text-[0.85rem] font-extrabold tracking-[0.08em] text-[#8A5F14] dark:text-saffron">0{{ $step }}</p>
                <h3 class="mb-2 text-[1.12rem] font-bold text-emerald-atelier dark:text-white">{{ __('site.how_'.$step.'_title') }}</h3>
                <p class="text-[0.92rem] text-muted dark:text-stone-300">{{ __('site.how_'.$step.'_text') }}</p>
            </article>
        @endforeach
    </div>
</section>

<section class="mx-auto max-w-6xl px-6 py-6" aria-labelledby="tracking-title">
    <div class="grid items-center gap-8 lg:grid-cols-[0.72fr_1.28fr] lg:gap-12">
        <div class="hidden overflow-hidden rounded-t-[999px] rounded-b-[18px] border border-line dark:border-[#2E4A45] md:block">
            <img src="https://images.pexels.com/photos/37945325/pexels-photo-37945325.jpeg?auto=compress&cs=tinysrgb&w=700&h=850&fit=crop&crop=bottom"
                 alt="{{ __('site.tracking_photo_alt') }}" loading="lazy"
                 class="aspect-[7/8] w-full object-cover object-[50%_82%] transition duration-700 hover:scale-[1.04]">
        </div>
        <div>
            <h2 id="tracking-title" class="section-title">{{ __('site.tracking_heading') }}</h2>
            <p class="mt-2 max-w-[560px] text-[0.98rem] text-muted dark:text-stone-300">{{ __('site.tracking_text') }}</p>
        </div>
        <form method="GET" action="{{ route('tracking.show') }}" class="flex flex-wrap gap-2.5 md:col-start-2" role="search">
            <label class="sr-only" for="home-tracking-code">{{ __('tracking.code') }}</label>
            <input id="home-tracking-code" name="code" required autocomplete="off" autocapitalize="characters" spellcheck="false"
                   placeholder="{{ __('tracking.code_placeholder') }}" class="field min-w-[200px] flex-1 uppercase tracking-[1.5px]" dir="ltr">
            <button type="submit" class="btn-primary shrink-0">{{ __('tracking.submit') }}</button>
        </form>
    </div>
</section>

@if ($latestReviews->isNotEmpty())
<section class="mx-auto max-w-6xl px-6 py-6" aria-labelledby="reviews-title">
    <div class="mb-11 border-t border-line pt-7 dark:border-[#2E4A45]">
        <h2 id="reviews-title" class="section-title">{{ __('site.reviews_heading') }}</h2>
    </div>
    <div class="grid gap-6 md:grid-cols-3">
        @foreach ($latestReviews as $review)
            <article class="border-t-2 border-emerald-atelier pt-5 dark:border-stone-100">
                <p class="text-[0.85rem] tracking-[1px] text-saffron" aria-label="{{ __('discovery.rating_out_of', ['rating' => $review->stars]) }}">{{ str_repeat('★', $review->stars) }}{{ str_repeat('☆', 5 - $review->stars) }}</p>
                @if ($review->comment)<p class="mb-3.5 mt-2.5 text-[0.94rem] text-muted dark:text-stone-300">« {{ $review->comment }} »</p>@endif
                <p class="font-bold text-emerald-atelier dark:text-white">{{ $review->client?->name }}
                    @if ($review->is_verified)<span class="badge-saffron ms-2">{{ __('site.verified_order') }}</span>@endif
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
    <div class="grid items-center gap-8 overflow-hidden rounded-[18px] bg-stone-soft dark:bg-[#1A2E2B] md:grid-cols-[1fr_320px]">
        <div class="px-[22px] py-8 sm:p-12 md:pe-0">
            <h2 class="font-display max-w-[520px] text-[1.7rem] font-bold leading-[1.2] text-emerald-atelier dark:text-white">{{ __('site.tailor_cta_title') }}</h2>
            <p class="mb-6 mt-2 max-w-[520px] text-muted dark:text-stone-300">{{ __('site.tailor_cta_text') }}</p>
            <a href="{{ route('register') }}" class="btn-primary">{{ __('site.tailor_cta_button') }}</a>
        </div>
        <div class="relative h-64 overflow-hidden md:h-full md:min-h-[320px]">
            <img src="https://images.pexels.com/photos/14045669/pexels-photo-14045669.jpeg?auto=compress&cs=tinysrgb&w=800&h=1000&fit=crop&crop=bottom"
                 alt="{{ __('site.cta_photo_alt') }}" loading="lazy"
                 class="absolute inset-0 h-full w-full object-cover object-[50%_82%] transition duration-700 hover:scale-[1.04]">
            <span class="absolute inset-0 bg-gradient-to-r from-[#F5F3EF] via-transparent to-transparent dark:from-[#1A2E2B] rtl:bg-gradient-to-l" aria-hidden="true"></span>
        </div>
    </div>
</section>
@endsection

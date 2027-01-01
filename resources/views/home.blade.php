@extends('layouts.app')
@section('title', __('app.nav_home'))
@section('meta_description', __('discovery.meta_home'))
@section('content')
<div data-live-filter>
<section class="mx-auto max-w-6xl px-4 pb-10 pt-14 sm:pt-20">
    <h1 class="font-display max-w-3xl text-4xl font-bold leading-tight text-emerald-atelier dark:text-white sm:text-5xl">{{ __('demo.hero_title') }}</h1>
    <p class="mt-4 max-w-2xl text-base text-stone-600 dark:text-stone-300 sm:text-lg">{{ __('demo.hero_text') }}</p>

    <div class="mt-8 grid max-w-3xl gap-3 rounded-3xl border border-stone-200 bg-stone-soft/60 p-4 dark:border-white/10 dark:bg-white/5 sm:grid-cols-2">
        <x-dropdown name="city" filter="city" :label="__('demo.city')"
                    :options="array_merge([['value' => '', 'label' => __('demo.all_cities')]], collect($cities)->map(fn ($c) => ['value' => $c, 'label' => \App\Support\Cities::label($c)])->all())"
                    selected="" />
        <x-dropdown name="specialty" filter="specialty" :label="__('demo.specialty')"
                    :options="array_merge([['value' => '', 'label' => __('demo.all_specialties')]], collect($categories)->map(fn ($c) => ['value' => $c, 'label' => $c])->all())"
                    selected="" />
    </div>

    <div class="mt-6 flex flex-wrap gap-2" aria-label="{{ __('demo.categories') }}">
        @foreach ($categories as $category)
            <button type="button" data-filter-category="{{ $category }}" aria-pressed="false"
                    class="rounded-full border border-stone-300 bg-white px-4 py-2 text-sm font-semibold text-emerald-atelier transition hover:border-emerald-atelier dark:border-white/20 dark:bg-transparent dark:text-stone-100">{{ $category }}</button>
        @endforeach
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 pb-16" aria-labelledby="recommended-title">
    <div class="flex flex-wrap items-end gap-4">
        <h2 id="recommended-title" class="section-title">{{ __('demo.recommended') }}</h2>
        <p class="text-sm font-semibold text-stone-500 dark:text-stone-400" role="status"
           data-filter-count data-template="{{ trans_choice('demo.results_count', 2, ['count' => ':count']) }}">{{ trans_choice('demo.results_count', $featuredTailors->count(), ['count' => $featuredTailors->count()]) }}</p>
        <a href="{{ route('tailors.index') }}" class="btn-ghost ms-auto">{{ __('discovery.view_all') }}</a>
    </div>
    <div data-filter-grid class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($featuredTailors as $tailor)
            <x-tailor-card :tailor="$tailor" />
        @endforeach
    </div>
    <div data-filter-empty class="card mt-6 hidden text-center">
        <p class="font-semibold">{{ __('demo.no_results') }}</p>
        <button type="button" data-filter-reset class="btn-ghost mt-4">{{ __('demo.reset_filters') }}</button>
    </div>
</section>
</div>

<section class="border-y border-stone-200 bg-stone-soft/60 dark:border-white/10 dark:bg-white/5" aria-labelledby="how-title">
    <div class="mx-auto max-w-6xl px-4 py-14">
        <h2 id="how-title" class="section-title">{{ __('discovery.how_title') }}</h2>
        <div class="mt-8 grid gap-5 md:grid-cols-3">
            @foreach ([1, 2, 3] as $step)
                <article class="card">
                    <p class="font-display text-4xl font-bold text-saffron">0{{ $step }}</p>
                    <h3 class="mt-3 text-xl font-bold text-emerald-atelier dark:text-white">{{ __('demo.how_'.$step.'_title') }}</h3>
                    <p class="mt-2 text-stone-600 dark:text-stone-300">{{ __('demo.how_'.$step.'_text') }}</p>
                </article>
            @endforeach
        </div>
        <div class="card mt-6 flex flex-col gap-4 sm:flex-row sm:items-center">
            <div>
                <h3 class="text-xl font-bold text-emerald-atelier dark:text-white">{{ __('demo.tracking_title') }}</h3>
                <p class="mt-1 text-stone-600 dark:text-stone-300">{{ __('demo.tracking_text') }}</p>
            </div>
            <form method="GET" action="{{ route('tracking.show') }}" class="flex w-full gap-2 sm:ms-auto sm:w-auto" role="search">
                <label class="sr-only" for="home-tracking-code">{{ __('tracking.code') }}</label>
                <input id="home-tracking-code" name="code" required autocomplete="off" autocapitalize="characters" spellcheck="false"
                       placeholder="{{ __('tracking.code_placeholder') }}" class="field uppercase tracking-widest" dir="ltr">
                <button type="submit" class="btn-primary shrink-0">{{ __('tracking.submit') }}</button>
            </form>
        </div>
    </div>
</section>

@if ($latestReviews->isNotEmpty())
<section class="mx-auto max-w-6xl px-4 py-14" aria-labelledby="reviews-title">
    <h2 id="reviews-title" class="section-title">{{ __('demo.client_reviews') }}</h2>
    <div class="mt-8 grid gap-5 md:grid-cols-3">
        @foreach ($latestReviews as $review)
            <article class="card">
                <div class="flex items-center gap-3">
                    <x-user-avatar :user="$review->client" size="h-10 w-10 text-xs" />
                    <div>
                        <p class="font-bold">{{ $review->client?->name }}</p>
                        <p class="text-saffron" aria-label="{{ __('discovery.rating_out_of', ['rating' => $review->stars]) }}">{{ str_repeat('★', $review->stars) }}{{ str_repeat('☆', 5 - $review->stars) }}</p>
                    </div>
                    @if ($review->is_verified)<span class="badge-saffron ms-auto">{{ __('demo.verified_order') }}</span>@endif
                </div>
                @if ($review->comment)<p class="mt-3 text-stone-600 dark:text-stone-300">{{ $review->comment }}</p>@endif
                @if ($review->tailor?->tailorProfile)
                    <a href="{{ route('tailors.show', $review->tailor->tailorProfile->slug) }}" class="mt-3 inline-block text-sm font-semibold text-emerald-atelier hover:underline dark:text-saffron">{{ $review->tailor->tailorProfile->shop_name ?: $review->tailor->name }}</a>
                @endif
            </article>
        @endforeach
    </div>
</section>
@endif

<section class="mx-auto max-w-6xl px-4 pb-16">
    <div class="rounded-3xl bg-emerald-atelier px-6 py-12 text-center text-white sm:px-12">
        <img src="{{ asset('images/khayati-mark-dark.svg') }}" alt="" class="mx-auto h-14 w-14">
        <h2 class="font-display mt-4 text-3xl font-bold sm:text-4xl">{{ __('demo.tailor_cta_title') }}</h2>
        <p class="mx-auto mt-3 max-w-xl text-white/85">{{ __('demo.tailor_cta_text') }}</p>
        <a href="{{ route('register') }}" class="btn-saffron mt-6">{{ __('demo.tailor_cta_button') }}</a>
    </div>
</section>
@endsection

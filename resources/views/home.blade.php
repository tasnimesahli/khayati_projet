@extends('layouts.app')
@section('title', __('app.nav_home'))
@section('meta_description', __('discovery.meta_home'))
@section('content')
<section class="mx-auto max-w-6xl px-4 py-14 sm:py-20 grid gap-10 lg:grid-cols-2 items-center">
    <div>
        <p class="inline-block rounded-full bg-saffron/20 text-emerald-atelier dark:text-saffron px-3 py-1 text-xs font-bold tracking-wide uppercase">{{ __('app.demo') }}</p>
        <h1 class="font-display mt-5 text-4xl sm:text-5xl font-semibold leading-tight text-emerald-atelier dark:text-ivory">{{ __('app.hero_title') }}</h1>
        <div class="stitch w-40 my-6" aria-hidden="true"></div>
        <p class="text-base sm:text-lg opacity-80 max-w-xl">{{ __('app.hero_text') }}</p>
        <div class="mt-7 flex flex-wrap gap-3">
            <a href="{{ route('tailors.index') }}" class="btn-primary">{{ __('discovery.explore') }}</a>
            <a href="{{ route('tailors.search') }}" class="btn-ghost">{{ __('discovery.search') }}</a>
        </div>
        <p class="mt-6 text-sm font-semibold tracking-wide">{{ __('app.languages') }}</p>
    </div>
    <div class="rounded-t-[10rem] rounded-b-3xl bg-emerald-atelier text-ivory p-8 sm:p-10 shadow-xl">
        <img src="{{ asset('images/khayati-logo-dark.svg') }}" alt="Khayati" class="w-full max-w-sm mx-auto">
        <h2 class="font-display text-2xl mt-8">{{ __('app.stage') }}</h2>
        <p class="mt-2 opacity-85">{{ __('app.stage_text') }}</p>
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 pb-16" aria-labelledby="featured-title">
    <div class="flex flex-wrap items-end gap-4">
        <div>
            <h2 id="featured-title" class="font-display text-3xl sm:text-4xl text-emerald-atelier dark:text-ivory">{{ __('discovery.featured') }}</h2>
            <p class="mt-2 opacity-75">{{ __('discovery.featured_intro') }}</p>
        </div>
        <a href="{{ route('tailors.index') }}" class="btn-ghost sm:ms-auto">{{ __('discovery.view_all') }}</a>
    </div>
    <div class="stitch w-40 my-6" aria-hidden="true"></div>
    @if ($featuredTailors->isEmpty())
        <p class="card opacity-80">{{ __('discovery.empty_text') }}</p>
    @else
        <div class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($featuredTailors as $tailor)
                <x-tailor-card :tailor="$tailor" />
            @endforeach
        </div>
    @endif
</section>

<section class="bg-emerald-atelier text-ivory" aria-labelledby="how-title">
    <div class="mx-auto max-w-6xl px-4 py-14">
        <h2 id="how-title" class="font-display text-3xl sm:text-4xl">{{ __('discovery.how_title') }}</h2>
        <div class="mt-8 grid gap-5 md:grid-cols-3">
            @foreach ([1, 2, 3] as $step)
                <article class="rounded-3xl border border-ivory/15 bg-white/5 p-7">
                    <p class="font-display text-4xl text-saffron">0{{ $step }}</p>
                    <h3 class="font-display mt-3 text-2xl">{{ __('discovery.how_'.$step.'_title') }}</h3>
                    <p class="mt-2 opacity-85">{{ __('discovery.how_'.$step.'_text') }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>

<section class="mx-auto max-w-6xl px-4 py-14" aria-labelledby="why-title">
    <h2 id="why-title" class="font-display text-3xl sm:text-4xl text-emerald-atelier dark:text-ivory">{{ __('discovery.why_title') }}</h2>
    <div class="stitch w-40 my-6" aria-hidden="true"></div>
    <div class="grid gap-5 md:grid-cols-3">
        @foreach ([1, 2, 3] as $item)
            <article class="card">
                <h3 class="font-display text-2xl text-emerald-atelier dark:text-saffron">{{ __('discovery.why_'.$item.'_title') }}</h3>
                <p class="mt-2 opacity-80">{{ __('discovery.why_'.$item.'_text') }}</p>
            </article>
        @endforeach
    </div>
    <div class="card mt-6 flex flex-col sm:flex-row sm:items-center gap-4">
        <div>
            <h3 class="font-display text-2xl">{{ __('discovery.tracking_title') }}</h3>
            <p class="mt-1 opacity-80">{{ __('discovery.tracking_text') }}</p>
        </div>
        <form method="GET" action="{{ route('tracking.show') }}" class="flex w-full gap-2 sm:ms-auto sm:w-auto" role="search">
            <label class="sr-only" for="home-tracking-code">{{ __('tracking.code') }}</label>
            <input id="home-tracking-code" name="code" required autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="{{ __('tracking.code_placeholder') }}" class="field uppercase tracking-widest" dir="ltr">
            <button type="submit" class="btn-primary shrink-0">{{ __('tracking.submit') }}</button>
        </form>
    </div>
</section>
@endsection

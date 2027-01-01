@extends('layouts.app')
@section('content')
<section class="mx-auto max-w-6xl px-4 py-14 sm:py-20 grid gap-10 lg:grid-cols-2 items-center">
    <div>
        <p class="inline-block rounded-full bg-saffron/20 text-emerald-atelier dark:text-saffron px-3 py-1 text-xs font-bold tracking-wide uppercase">{{ __('app.demo') }}</p>
        <h1 class="font-display mt-5 text-4xl sm:text-5xl font-semibold leading-tight text-emerald-atelier dark:text-ivory">{{ __('app.hero_title') }}</h1>
        <div class="stitch w-40 my-6" aria-hidden="true"></div>
        <p class="text-base sm:text-lg opacity-80 max-w-xl">{{ __('app.hero_text') }}</p>
        <p class="mt-6 text-sm font-semibold tracking-wide">{{ __('app.languages') }}</p>
    </div>
    <div class="rounded-t-[10rem] rounded-b-3xl bg-emerald-atelier text-ivory p-8 sm:p-10 shadow-xl">
        <img src="{{ asset('images/khayati-logo-dark.svg') }}" alt="Khayati — The Dress Form" class="w-full max-w-sm mx-auto">
        <h2 class="font-display text-2xl mt-8">{{ __('app.stage') }}</h2>
        <p class="mt-2 opacity-85">{{ __('app.stage_text') }}</p>
    </div>
</section>
<section class="mx-auto max-w-6xl px-4 pb-16 grid gap-5 md:grid-cols-2">
    <article class="rounded-3xl border border-emerald-atelier/15 bg-white/60 dark:bg-white/5 p-7">
        <h2 class="font-display text-2xl text-emerald-atelier dark:text-saffron">{{ __('app.marketplace') }}</h2>
        <p class="mt-2 opacity-80">{{ __('app.marketplace_text') }}</p>
    </article>
    <article class="rounded-3xl border border-emerald-atelier/15 bg-white/60 dark:bg-white/5 p-7">
        <h2 class="font-display text-2xl text-emerald-atelier dark:text-saffron">{{ __('app.workshop') }}</h2>
        <p class="mt-2 opacity-80">{{ __('app.workshop_text') }}</p>
    </article>
</section>
@endsection

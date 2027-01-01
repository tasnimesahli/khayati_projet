@extends('layouts.app')
@section('title', __('discovery.'.$mode))
@section('meta_description', __('discovery.meta_explore'))
@section('content')
<section class="mx-auto max-w-6xl px-4 py-10 sm:py-14">
    <p class="text-xs font-bold uppercase tracking-[0.25em] text-clay">{{ __('discovery.demo_badge') }}</p>
    <h1 class="font-display mt-3 text-4xl sm:text-5xl font-semibold text-emerald-atelier dark:text-ivory">{{ __('discovery.'.$mode) }}</h1>
    <div class="stitch w-40 my-6" aria-hidden="true"></div>
    <p class="max-w-2xl opacity-80">{{ __('discovery.'.$mode.'_intro') }}</p>

    <form method="GET" action="{{ route('tailors.search') }}" class="card mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-3" role="search">
        <div class="lg:col-span-1">
            <label class="label" for="q">{{ __('discovery.q') }}</label>
            <input id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('discovery.q_placeholder') }}" class="field">
        </div>
        <div>
            <label class="label" for="city">{{ __('discovery.city') }}</label>
            <select id="city" name="city" class="field">
                <option value="">{{ __('discovery.all_cities') }}</option>
                @foreach ($cities as $city)
                    <option value="{{ $city }}" @selected(($filters['city'] ?? '') === $city)>{{ \App\Support\Cities::label($city) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="specialty">{{ __('discovery.specialty') }}</label>
            <select id="specialty" name="specialty" class="field">
                <option value="">{{ __('discovery.all_specialties') }}</option>
                @foreach ($specialties as $specialty)
                    <option value="{{ $specialty }}" @selected(($filters['specialty'] ?? '') === $specialty)>{{ $specialty }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="min_rating">{{ __('discovery.min_rating') }}</label>
            <select id="min_rating" name="min_rating" class="field">
                <option value="">{{ __('discovery.any_rating') }}</option>
                @foreach ([3, 4, 4.5] as $rating)
                    <option value="{{ $rating }}" @selected((string) ($filters['min_rating'] ?? '') === (string) $rating)>{{ \App\Support\Format::rating($rating) }}+</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="label" for="sort">{{ __('discovery.sort') }}</label>
            <select id="sort" name="sort" class="field">
                @foreach (['rating', 'reviews', 'name'] as $sort)
                    <option value="{{ $sort }}" @selected(($filters['sort'] ?? 'rating') === $sort)>{{ __('discovery.sort_'.$sort) }}</option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end gap-3">
            <button type="submit" class="btn-primary">{{ __('discovery.apply') }}</button>
            <a href="{{ route('tailors.index') }}" class="btn-ghost">{{ __('discovery.reset') }}</a>
        </div>
    </form>

    <p class="mt-8 text-sm font-semibold" role="status">{{ trans_choice('discovery.results', $tailors->total(), ['count' => $tailors->total()]) }}</p>

    @if ($tailors->isEmpty())
        <div class="card mt-5 text-center py-14">
            <img src="{{ asset('images/khayati-mark.svg') }}" alt="" class="h-16 w-16 mx-auto opacity-70">
            <h2 class="font-display mt-4 text-2xl">{{ __('discovery.empty_title') }}</h2>
            <p class="mt-2 opacity-75">{{ __('discovery.empty_text') }}</p>
            <a href="{{ route('tailors.index') }}" class="btn-ghost mt-5">{{ __('discovery.reset') }}</a>
        </div>
    @else
        <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($tailors as $tailor)
                <x-tailor-card :tailor="$tailor" />
            @endforeach
        </div>
        <nav class="mt-10" aria-label="{{ __('app.pagination') }}">{{ $tailors->links() }}</nav>
    @endif
</section>
@endsection

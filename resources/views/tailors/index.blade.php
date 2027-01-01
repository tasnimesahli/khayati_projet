@extends('layouts.app')
@section('title', __('demo.discover_tailors'))
@section('meta_description', __('discovery.meta_explore'))
@section('content')
<section class="mx-auto max-w-6xl px-6 py-10 sm:py-14" data-live-filter>
    <h1 class="section-title">{{ __('demo.discover_tailors') }}</h1>
    <p class="mt-3 max-w-2xl text-stone-600 dark:text-stone-300">{{ __('discovery.explore_intro') }}</p>

    <div class="mt-8 grid gap-3 rounded-3xl border border-stone-200 bg-stone-soft/60 p-4 dark:border-white/10 dark:bg-white/5 sm:grid-cols-2 lg:grid-cols-3">
        <div>
            <label class="label" for="q">{{ __('discovery.q') }}</label>
            <input id="q" data-filter="q" value="{{ $filters['q'] ?? '' }}" placeholder="{{ __('demo.search_placeholder') }}" class="field">
        </div>
        <x-dropdown name="city" filter="city" :label="__('demo.city')"
                    :options="array_merge([['value' => '', 'label' => __('demo.all_cities')]], collect($cities)->map(fn ($c) => ['value' => $c, 'label' => \App\Support\Cities::label($c)])->all())"
                    :selected="$filters['city'] ?? ''" />
        <x-dropdown name="specialty" filter="specialty" :label="__('demo.specialty')"
                    :options="array_merge([['value' => '', 'label' => __('demo.all_specialties')]], $specialties->map(fn ($s) => ['value' => $s, 'label' => $s])->all())"
                    :selected="$filters['specialty'] ?? ''" />
        <x-dropdown name="min_rating" filter="min_rating" :label="__('demo.min_rating')"
                    :options="array_merge([['value' => '', 'label' => __('demo.any_rating')]], collect([3, 4, 4.5])->map(fn ($r) => ['value' => (string) $r, 'label' => \App\Support\Format::rating($r).'+'])->all())"
                    :selected="(string) ($filters['min_rating'] ?? '')" />
        <x-dropdown name="sort" filter="sort" :label="__('demo.sort')"
                    :options="collect(['rating', 'reviews', 'name'])->map(fn ($s) => ['value' => $s, 'label' => __('demo.sort_'.$s)])->all()"
                    :selected="$filters['sort'] ?? 'rating'" />
        <div class="flex items-end">
            <button type="button" data-filter-reset class="btn-ghost">{{ __('demo.reset_filters') }}</button>
        </div>
    </div>

    <p class="mt-8 text-sm font-semibold text-stone-500 dark:text-stone-400" role="status"
       data-filter-count data-template="{{ trans_choice('demo.results_count', 2, ['count' => ':count']) }}">{{ trans_choice('demo.results_count', $tailors->total(), ['count' => $tailors->total()]) }}</p>

    <div data-filter-grid class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($tailors as $tailor)
            <x-tailor-card :tailor="$tailor" />
        @endforeach
    </div>
    <div data-filter-empty class="card mt-5 hidden text-center">
        <img src="{{ asset('images/khayati-mark.svg') }}" alt="" class="mx-auto h-14 w-14 opacity-70">
        <h2 class="mt-4 text-xl font-bold">{{ __('discovery.empty_title') }}</h2>
        <p class="mt-2 text-stone-600 dark:text-stone-300">{{ __('demo.no_results') }}</p>
        <button type="button" data-filter-reset class="btn-ghost mt-5">{{ __('demo.reset_filters') }}</button>
    </div>
    <nav class="mt-10" aria-label="{{ __('app.pagination') }}">{{ $tailors->links() }}</nav>
</section>
@endsection

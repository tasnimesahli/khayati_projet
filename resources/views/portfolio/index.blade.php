@extends('layouts.app')
@section('title', __('site.my_publications'))
@section('content')
<section class="mx-auto max-w-4xl px-4 py-10 sm:py-14">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="section-title flex items-center gap-3">{{ __('site.my_publications') }}
            <button type="button" data-open-modal="add-publication-modal" class="icon-btn"
                    aria-label="{{ __('site.add_publication') }}" title="{{ __('site.add_publication') }}">+</button>
        </h1>
        <a href="{{ route('tailors.show', $user->tailorProfile->slug) }}" class="btn-ghost">{{ __('site.view') }}</a>
    </div>


    @if ($items->isEmpty())
        <p class="py-12 text-center text-stone-500 dark:text-stone-400">{{ __('site.no_publications') }}</p>
    @else
        <div class="mt-8 grid grid-cols-3 gap-1 sm:gap-1.5">
            @foreach ($items as $item)
                @include('partials.portfolio-tile', ['item' => $item, 'isOwner' => true])
            @endforeach
        </div>
    @endif
    @include('partials.portfolio-detail', ['items' => $items, 'tailor' => $user, 'isOwner' => true])
    @include('partials.portfolio-modals', ['items' => $items])
</section>
@endsection

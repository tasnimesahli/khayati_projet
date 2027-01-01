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
                <figure class="group relative aspect-square overflow-hidden bg-stone-soft dark:bg-white/5">
                    <img src="{{ $item->imageUrl() }}" alt="{{ $item->title ?: __('site.portfolio_tab') }}" loading="lazy" class="h-full w-full object-cover">
                    @if ($item->title)
                        <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/60 to-transparent px-3 pb-2 pt-8 text-sm font-semibold text-white">{{ $item->title }}</figcaption>
                    @endif
                    <div class="absolute end-2 top-2" data-menu>
                        <button type="button" data-menu-button aria-label="{{ __('site.actions') }}"
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-black/55 text-lg font-bold leading-none text-white">⋯</button>
                        <div data-menu-panel class="dropdown-menu end-0 hidden !w-64">
                            <button type="button" data-open-modal="edit-post-{{ $item->id }}" class="dropdown-item">{{ __('site.edit') }}</button>
                            <form method="POST" action="{{ route('portfolio.destroy', $item) }}"
                                  onsubmit="return confirm(@js(__('site.delete_publication_confirm')))">
                                @csrf @method('DELETE')
                                <button class="dropdown-item !text-clay">{{ __('site.delete') }}</button>
                            </form>
                        </div>
                    </div>
                </figure>
            @endforeach
        </div>
    @endif
    @include('partials.portfolio-modals', ['items' => $items])
</section>
@endsection

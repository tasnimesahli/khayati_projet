@extends('layouts.app')
@section('title', __('demo.my_publications'))
@section('content')
<section class="mx-auto max-w-4xl px-4 py-10 sm:py-14">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <h1 class="section-title">{{ __('demo.my_publications') }}</h1>
        <a href="{{ route('tailors.show', $user->tailorProfile->slug) }}" class="btn-ghost">{{ __('demo.view') }}</a>
    </div>

    <details class="card mt-8" @if ($errors->any()) open @endif>
        <summary class="cursor-pointer list-none font-bold text-emerald-atelier dark:text-white">+ {{ __('demo.add_publication') }}</summary>
        <form method="POST" action="{{ route('portfolio.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
            @csrf
            <div><label class="label" for="pub-image">{{ __('demo.publication_image') }}</label>
                <input id="pub-image" type="file" name="image" required accept="image/*" class="field"></div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="pub-title">{{ __('demo.publication_title') }}</label>
                    <input id="pub-title" name="title" maxlength="150" class="field" value="{{ old('title') }}"></div>
                <div><label class="label" for="pub-caption">{{ __('demo.publication_caption') }}</label>
                    <input id="pub-caption" name="caption" maxlength="255" class="field" value="{{ old('caption') }}"></div>
                <div><label class="label" for="pub-sort">{{ __('demo.sort_order') }}</label>
                    <input id="pub-sort" type="number" min="0" name="sort_order" class="field" dir="ltr" value="{{ old('sort_order', 0) }}"></div>
            </div>
            <div><label class="label" for="pub-description">{{ __('demo.description') }}</label>
                <textarea id="pub-description" name="description" rows="2" class="field">{{ old('description') }}</textarea></div>
            <button class="btn-primary">{{ __('demo.add_publication') }}</button>
        </form>
    </details>

    @if ($items->isEmpty())
        <p class="py-12 text-center text-stone-500 dark:text-stone-400">{{ __('demo.no_publications') }}</p>
    @else
        <div class="mt-8 grid grid-cols-3 gap-1 sm:gap-1.5">
            @foreach ($items as $item)
                <figure class="group relative aspect-square overflow-hidden bg-stone-soft dark:bg-white/5">
                    <img src="{{ $item->imageUrl() }}" alt="{{ $item->title ?: __('demo.portfolio_tab') }}" loading="lazy" class="h-full w-full object-cover">
                    @if ($item->title)
                        <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/60 to-transparent px-3 pb-2 pt-8 text-sm font-semibold text-white">{{ $item->title }}</figcaption>
                    @endif
                    <div class="absolute end-2 top-2" data-menu>
                        <button type="button" data-menu-button aria-label="{{ __('demo.actions') }}"
                                class="flex h-8 w-8 items-center justify-center rounded-full bg-black/55 text-lg font-bold leading-none text-white">⋯</button>
                        <div data-menu-panel class="dropdown-menu end-0 hidden !w-64">
                            <details>
                                <summary class="dropdown-item cursor-pointer list-none">{{ __('demo.edit') }}</summary>
                                <form method="POST" action="{{ route('portfolio.update', $item) }}" enctype="multipart/form-data" class="space-y-2 p-2">
                                    @csrf @method('PUT')
                                    <input name="title" maxlength="150" class="field !py-1.5" placeholder="{{ __('demo.publication_title') }}" value="{{ $item->title }}">
                                    <input name="caption" maxlength="255" class="field !py-1.5" placeholder="{{ __('demo.publication_caption') }}" value="{{ $item->caption }}">
                                    <textarea name="description" rows="2" class="field !py-1.5" placeholder="{{ __('demo.description') }}">{{ $item->description }}</textarea>
                                    <input type="number" min="0" name="sort_order" class="field !py-1.5" dir="ltr" value="{{ $item->sort_order }}" aria-label="{{ __('demo.sort_order') }}">
                                    <input type="file" name="image" accept="image/*" class="field !py-1.5">
                                    <button class="btn-primary w-full !py-1.5">{{ __('demo.save') }}</button>
                                </form>
                            </details>
                            <form method="POST" action="{{ route('portfolio.destroy', $item) }}"
                                  onsubmit="return confirm(@js(__('demo.delete_publication_confirm')))">
                                @csrf @method('DELETE')
                                <button class="dropdown-item !text-clay">{{ __('demo.delete') }}</button>
                            </form>
                        </div>
                    </div>
                </figure>
            @endforeach
        </div>
    @endif
</section>
@endsection

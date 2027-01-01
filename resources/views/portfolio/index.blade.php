@extends('layouts.app')
@section('title', __('marketplace.portfolio_manage'))
@section('content')
<section class="mx-auto max-w-6xl px-4 py-10 sm:py-14">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <h1 class="font-display text-4xl text-emerald-atelier dark:text-ivory">{{ __('marketplace.portfolio_manage') }}</h1>
            <div class="stitch w-32 my-5" aria-hidden="true"></div>
            <p class="opacity-80">{{ __('marketplace.portfolio_intro') }}</p>
        </div>
        @if ($user->tailorProfile)
            <a href="{{ route('tailors.show', $user->tailorProfile->slug) }}" class="btn-ghost">{{ __('marketplace.view_public_profile') }}</a>
        @endif
    </div>

    <form method="POST" action="{{ route('portfolio.store') }}" enctype="multipart/form-data" class="card mt-8 space-y-4">
        @csrf
        <h2 class="font-display text-2xl">{{ __('marketplace.portfolio_add') }}</h2>
        <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="label" for="image">{{ __('marketplace.portfolio_image') }}</label>
                <input id="image" type="file" name="image" required accept="image/jpeg,image/png,image/webp,image/gif" class="field">
                @error('image')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="title">{{ __('marketplace.portfolio_title_field') }}</label>
                <input id="title" name="title" value="{{ old('title') }}" class="field">
                @error('title')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="caption">{{ __('marketplace.portfolio_caption') }}</label>
                <input id="caption" name="caption" value="{{ old('caption') }}" class="field">
                @error('caption')<p class="error">{{ $message }}</p>@enderror</div>
            <div><label class="label" for="sort_order">{{ __('marketplace.portfolio_order') }}</label>
                <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order') }}" class="field">
                @error('sort_order')<p class="error">{{ $message }}</p>@enderror</div>
        </div>
        <div><label class="label" for="description">{{ __('marketplace.portfolio_description') }}</label>
            <textarea id="description" name="description" rows="3" class="field">{{ old('description') }}</textarea>
            @error('description')<p class="error">{{ $message }}</p>@enderror</div>
        <button class="btn-primary">{{ __('marketplace.portfolio_save') }}</button>
    </form>

    @if ($items->isEmpty())
        <p class="card mt-8 opacity-80">{{ __('marketplace.portfolio_empty_manage') }}</p>
    @else
        <div class="mt-8 grid gap-6 md:grid-cols-2">
            @foreach ($items as $item)
                <article class="card !p-0 overflow-hidden">
                    <img src="{{ $item->imageUrl() }}" alt="{{ $item->title ?: $item->caption ?: __('marketplace.portfolio_manage') }}" loading="lazy" class="aspect-[4/3] w-full object-cover">
                    <form method="POST" action="{{ route('portfolio.update', $item) }}" enctype="multipart/form-data" class="p-5 space-y-3">
                        @csrf @method('PUT')
                        <div><label class="label" for="title-{{ $item->id }}">{{ __('marketplace.portfolio_title_field') }}</label>
                            <input id="title-{{ $item->id }}" name="title" value="{{ old('title', $item->title) }}" class="field"></div>
                        <div><label class="label" for="caption-{{ $item->id }}">{{ __('marketplace.portfolio_caption') }}</label>
                            <input id="caption-{{ $item->id }}" name="caption" value="{{ old('caption', $item->caption) }}" class="field"></div>
                        <div><label class="label" for="description-{{ $item->id }}">{{ __('marketplace.portfolio_description') }}</label>
                            <textarea id="description-{{ $item->id }}" name="description" rows="2" class="field">{{ old('description', $item->description) }}</textarea></div>
                        <div class="grid grid-cols-2 gap-3">
                            <div><label class="label" for="sort-{{ $item->id }}">{{ __('marketplace.portfolio_order') }}</label>
                                <input id="sort-{{ $item->id }}" type="number" min="0" name="sort_order" value="{{ old('sort_order', $item->sort_order) }}" class="field"></div>
                            <div><label class="label" for="image-{{ $item->id }}">{{ __('marketplace.portfolio_replace') }}</label>
                                <input id="image-{{ $item->id }}" type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif" class="field"></div>
                        </div>
                        <button class="btn-primary">{{ __('marketplace.portfolio_update') }}</button>
                    </form>
                    <form method="POST" action="{{ route('portfolio.destroy', $item) }}" class="px-5 pb-5"
                          onsubmit="return confirm(@js(__('marketplace.portfolio_delete_confirm')))">
                        @csrf @method('DELETE')
                        <button class="btn-danger">{{ __('marketplace.portfolio_delete') }}</button>
                    </form>
                </article>
            @endforeach
        </div>
    @endif
</section>
@endsection

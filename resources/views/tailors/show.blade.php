@extends('layouts.app')
@php
    $profile = $tailor->tailorProfile;
    $isOwner = auth()->id() === $tailor->id;
    $highlights = collect($profile->highlights ?? [])->filter();
    if ($highlights->isEmpty() && $profile->specialty) {
        $highlights = collect(explode('&', $profile->specialty))->map(fn ($h) => trim($h))->filter();
    }
@endphp
@section('title', ($profile->shop_name ?: $tailor->name).' — '.\App\Support\Cities::label($profile->city))
@section('meta_description', $profile->bio ?: __('discovery.meta_explore'))
@section('content')
<section class="mx-auto max-w-4xl px-4 py-8 sm:py-12">
    <div class="flex flex-wrap items-center gap-5 sm:gap-8">
        <x-tailor-avatar :tailor="$tailor" size="h-24 w-24 text-3xl sm:h-32 sm:w-32 sm:text-4xl" />
        <div class="min-w-0 flex-1">
            <div class="flex flex-wrap items-center gap-3">
                <h1 class="font-display text-2xl font-bold text-emerald-atelier dark:text-white sm:text-3xl">{{ $tailor->username ? '@'.$tailor->username : ($profile->shop_name ?: $tailor->name) }}</h1>
                @if ($isOwner)
                    <a href="#edit-profile" class="btn-ghost !py-1.5" onclick="document.getElementById('edit-profile').open = true">{{ __('demo.edit_profile') }}</a>
                    <a href="{{ route('settings.index') }}" class="rounded-full p-2 text-stone-500 hover:bg-stone-soft dark:hover:bg-white/10" aria-label="{{ __('demo.settings') }}">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M2 12h3M19 12h3M4.9 4.9l2.2 2.2M16.9 16.9l2.2 2.2M19.1 4.9l-2.2 2.2M7.1 16.9l-2.2 2.2"/></svg>
                    </a>
                @endif
            </div>
            <dl class="mt-4 flex gap-8 text-center sm:gap-12">
                <div><dt class="sr-only">{{ __('demo.pieces') }}</dt><dd class="text-lg font-bold">{{ $portfolio->count() }}</dd><dd class="text-sm text-stone-500 dark:text-stone-400">{{ __('demo.pieces') }}</dd></div>
                <div><dt class="sr-only">{{ __('demo.reviews_stat') }}</dt><dd class="text-lg font-bold">{{ $profile->reviews_count }}</dd><dd class="text-sm text-stone-500 dark:text-stone-400">{{ __('demo.reviews_stat') }}</dd></div>
                <div><dt class="sr-only">{{ __('demo.rating_stat') }}</dt><dd class="text-lg font-bold">{{ $profile->average_rating ? \App\Support\Format::rating($profile->average_rating) : '—' }}</dd><dd class="text-sm text-stone-500 dark:text-stone-400">{{ __('demo.rating_stat') }}</dd></div>
            </dl>
        </div>
    </div>

    <div class="mt-5">
        <p class="font-bold">{{ $profile->shop_name ?: $tailor->name }}</p>
        <p class="text-sm text-stone-500 dark:text-stone-400">
            {{ $tailor->name }}
            @if ($tailor->show_city) · {{ \App\Support\Cities::label($profile->city) }}@endif
            @if ($profile->specialty) · {{ $profile->specialty }}@endif
        </p>
        @if ($profile->bio)<p class="mt-2 max-w-2xl leading-relaxed">{{ $profile->bio }}</p>@endif
        @if ($highlights->isNotEmpty())
            <ul class="mt-4 flex flex-wrap gap-4" aria-label="{{ __('demo.highlights') }}">
                @foreach ($highlights as $highlight)
                    <li class="flex w-16 flex-col items-center gap-1.5 text-center">
                        <span class="flex h-14 w-14 items-center justify-center rounded-full border border-stone-300 bg-stone-soft text-sm font-bold text-emerald-atelier dark:border-white/20 dark:bg-white/5 dark:text-saffron">{{ mb_strtoupper(mb_substr($highlight, 0, 1)) }}</span>
                        <span class="w-full truncate text-xs">{{ $highlight }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @if (! $isOwner)
        <div class="mt-6 flex flex-wrap gap-3">
            @auth
                @if (auth()->user()->isClient() && ! $hasPendingRequest)
                    <a href="#send-request" class="btn-primary flex-1 sm:flex-none" onclick="document.getElementById('send-request').open = true">{{ __('demo.send_request') }}</a>
                @elseif (auth()->user()->isClient())
                    <a href="{{ route('requests.index') }}" class="btn-ghost">{{ __('demo.my_requests') }}</a>
                @endif
            @else
                <a href="{{ route('register') }}" class="btn-primary flex-1 sm:flex-none">{{ __('demo.send_request') }}</a>
            @endauth
            @if ($tailor->show_whatsapp && $tailor->whatsappUrl())
                <a href="{{ $tailor->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="btn-ghost">{{ __('demo.whatsapp') }}</a>
            @endif
            @if ($tailor->show_call && $tailor->callUrl())
                <a href="{{ $tailor->callUrl() }}" class="btn-ghost">{{ __('demo.call') }}</a>
            @endif
        </div>
        @if ($tailor->show_phone && $tailor->phone)
            <p class="mt-3 text-sm text-stone-500 dark:text-stone-400">{{ __('demo.phone') }} : <span dir="ltr">{{ $tailor->phone }}</span></p>
        @endif
    @endif

    @if ($isOwner)
        <details id="edit-profile" class="card mt-8" @if ($errors->any()) open @endif>
            <summary class="cursor-pointer list-none font-bold text-emerald-atelier dark:text-white">{{ __('demo.edit_profile') }}</summary>
            <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf @method('PUT')
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label" for="ep-photo">{{ __('auth.avatar') }}</label>
                        <input id="ep-photo" type="file" name="avatar" accept="image/*" class="field"></div>
                    <div><label class="label" for="ep-username">{{ __('demo.username') }}</label>
                        <input id="ep-username" name="username" maxlength="50" class="field" dir="ltr" value="{{ old('username', $tailor->username) }}"></div>
                    <div><label class="label" for="ep-first">{{ __('demo.first_name') }}</label>
                        <input id="ep-first" name="first_name" maxlength="80" class="field" value="{{ old('first_name', $tailor->first_name) }}"></div>
                    <div><label class="label" for="ep-last">{{ __('demo.last_name') }}</label>
                        <input id="ep-last" name="last_name" maxlength="80" class="field" value="{{ old('last_name', $tailor->last_name) }}"></div>
                    <div><label class="label" for="ep-shop">{{ __('demo.shop_name') }}</label>
                        <input id="ep-shop" name="shop_name" required maxlength="150" class="field" value="{{ old('shop_name', $profile->shop_name) }}"></div>
                    <x-dropdown name="city" :label="__('demo.city')"
                                :options="collect($cities)->map(fn ($c) => ['value' => $c, 'label' => \App\Support\Cities::label($c)])->all()"
                                :selected="old('city', $profile->city)" />
                    <div><label class="label" for="ep-specialty">{{ __('demo.specialty') }}</label>
                        <input id="ep-specialty" name="specialty" maxlength="150" class="field" value="{{ old('specialty', $profile->specialty) }}"></div>
                    <div><label class="label" for="ep-phone">{{ __('demo.phone') }} / WhatsApp</label>
                        <input id="ep-phone" name="phone" maxlength="30" class="field" dir="ltr" value="{{ old('phone', $tailor->phone) }}"></div>
                    <div><label class="label" for="ep-email">{{ __('demo.email') }}</label>
                        <input id="ep-email" type="email" name="email" required class="field" dir="ltr" value="{{ old('email', $tailor->email) }}"></div>
                    <div><label class="label" for="ep-address">{{ __('demo.address') }}</label>
                        <input id="ep-address" name="address" maxlength="255" class="field" value="{{ old('address', $profile->address) }}"></div>
                </div>
                <div><label class="label" for="ep-highlights">{{ __('demo.highlights') }}</label>
                    <input id="ep-highlights" name="highlights" class="field" placeholder="{{ __('demo.highlights_hint') }}"
                           value="{{ old('highlights', collect($profile->highlights ?? [])->implode(', ')) }}"></div>
                <div><label class="label" for="ep-bio">{{ __('demo.bio') }}</label>
                    <textarea id="ep-bio" name="bio" rows="3" maxlength="2000" class="field">{{ old('bio', $profile->bio) }}</textarea></div>
                @if ($errors->any())<p class="error">{{ $errors->first() }}</p>@endif
                <button class="btn-primary">{{ __('demo.save') }}</button>
            </form>
        </details>

        <details id="add-publication" class="card mt-4">
            <summary class="cursor-pointer list-none font-bold text-emerald-atelier dark:text-white">+ {{ __('demo.add_publication') }}</summary>
            <form method="POST" action="{{ route('portfolio.store') }}" enctype="multipart/form-data" class="mt-5 space-y-4">
                @csrf
                <div><label class="label" for="pub-image">{{ __('demo.publication_image') }}</label>
                    <input id="pub-image" type="file" name="image" accept="image/*" required class="field"></div>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div><label class="label" for="pub-title">{{ __('demo.publication_title') }}</label>
                        <input id="pub-title" name="title" maxlength="150" class="field"></div>
                    <div><label class="label" for="pub-caption">{{ __('demo.publication_caption') }}</label>
                        <input id="pub-caption" name="caption" maxlength="255" class="field"></div>
                </div>
                <div><label class="label" for="pub-description">{{ __('demo.description') }}</label>
                    <textarea id="pub-description" name="description" rows="2" class="field"></textarea></div>
                <input type="hidden" name="sort_order" value="0">
                <button class="btn-primary">{{ __('demo.add_publication') }}</button>
            </form>
        </details>
    @endif

    @auth
        @if (auth()->user()->isClient() && ! $hasPendingRequest)
            <details id="send-request" class="card mt-8" @if ($errors->any()) open @endif>
                <summary class="cursor-pointer list-none font-bold text-emerald-atelier dark:text-white">{{ __('demo.send_request') }}</summary>
                <div class="mt-5">
                    @include('partials.request-form', [
                        'action' => route('requests.store', $profile->slug),
                        'method' => 'POST',
                        'cities' => $cities,
                        'measurements' => $clientMeasurements,
                    ])
                </div>
            </details>
        @endif
    @endauth

    <div data-tabs class="mt-10">
        <div class="flex border-b border-stone-200 dark:border-white/10" role="tablist">
            <button type="button" data-tab-button="portfolio" aria-selected="true" class="tab-btn">{{ __('demo.portfolio_tab') }}</button>
            <button type="button" data-tab-button="reviews" aria-selected="false" class="tab-btn">{{ __('demo.reviews_tab') }} ({{ $profile->reviews_count }})</button>
            <button type="button" data-tab-button="info" aria-selected="false" class="tab-btn">{{ __('demo.info_tab') }}</button>
        </div>

        <section data-tab-panel="portfolio" class="pt-1">
            @if ($portfolio->isEmpty())
                <p class="py-12 text-center text-stone-500 dark:text-stone-400">{{ __('demo.no_publications') }}</p>
            @else
                <div class="grid grid-cols-3 gap-1 sm:gap-1.5">
                    @foreach ($portfolio as $item)
                        <figure class="group relative aspect-square overflow-hidden bg-stone-soft dark:bg-white/5">
                            <img src="{{ $item->imageUrl() }}" alt="{{ $item->title ?: $item->caption ?: __('demo.portfolio_tab') }}"
                                 loading="lazy" class="h-full w-full object-cover transition group-hover:scale-[1.03]">
                            @if ($item->title)
                                <figcaption class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/60 to-transparent px-3 pb-2 pt-8 text-sm font-semibold text-white">{{ $item->title }}</figcaption>
                            @endif
                            @if ($isOwner)
                                <div class="absolute end-2 top-2" data-menu>
                                    <button type="button" data-menu-button aria-label="{{ __('demo.actions') }}"
                                            class="flex h-8 w-8 items-center justify-center rounded-full bg-black/55 text-lg font-bold leading-none text-white">⋯</button>
                                    <div data-menu-panel class="dropdown-menu end-0 hidden !w-52">
                                        <details>
                                            <summary class="dropdown-item cursor-pointer list-none">{{ __('demo.edit') }}</summary>
                                            <form method="POST" action="{{ route('portfolio.update', $item) }}" enctype="multipart/form-data" class="space-y-2 p-2">
                                                @csrf @method('PUT')
                                                <input name="title" maxlength="150" class="field !py-1.5" placeholder="{{ __('demo.publication_title') }}" value="{{ $item->title }}">
                                                <input name="caption" maxlength="255" class="field !py-1.5" placeholder="{{ __('demo.publication_caption') }}" value="{{ $item->caption }}">
                                                <input type="file" name="image" accept="image/*" class="field !py-1.5">
                                                <input type="hidden" name="sort_order" value="{{ $item->sort_order }}">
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
                            @endif
                        </figure>
                    @endforeach
                </div>
            @endif
        </section>

        <section data-tab-panel="reviews" class="hidden pt-6">
            <p class="font-display text-2xl font-bold text-emerald-atelier dark:text-white">
                {{ $profile->average_rating ? \App\Support\Format::rating($profile->average_rating) : '—' }}
                <span class="text-saffron">★</span>
                <span class="text-base font-semibold text-stone-500 dark:text-stone-400">· {{ trans_choice('discovery.reviews', $profile->reviews_count, ['count' => $profile->reviews_count]) }}</span>
            </p>
            @auth
                @if (auth()->user()->isClient())
                    <div class="card mt-5">
                        <h2 class="font-bold">{{ $ownReview ? __('demo.edit_review') : __('demo.leave_review') }}</h2>
                        @if ($canReview)
                            <div class="mt-4">@include('partials.review-form', ['slug' => $profile->slug, 'ownReview' => $ownReview])</div>
                        @else
                            <p class="mt-2 text-sm text-stone-500 dark:text-stone-400">{{ __('demo.review_reserved') }}</p>
                        @endif
                    </div>
                @endif
            @endauth
            @if ($reviews->isEmpty())
                <p class="py-10 text-center text-stone-500 dark:text-stone-400">{{ __('demo.empty_reviews') }}</p>
            @else
                <div class="mt-6 space-y-5">
                    @foreach ($reviews as $review)
                        <article class="flex gap-3">
                            <x-user-avatar :user="$review->client" size="h-10 w-10 text-xs" />
                            <div class="min-w-0">
                                <p class="flex flex-wrap items-center gap-2">
                                    <strong>{{ $review->client?->name }}</strong>
                                    <span class="text-saffron" aria-label="{{ __('discovery.rating_out_of', ['rating' => $review->stars]) }}">{{ str_repeat('★', $review->stars) }}{{ str_repeat('☆', 5 - $review->stars) }}</span>
                                    @if ($review->is_verified)<span class="badge-saffron">{{ __('demo.verified_order') }}</span>@endif
                                    <time class="text-xs text-stone-400" datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->translatedFormat('d M Y') }}</time>
                                </p>
                                @if ($review->comment)<p class="mt-1 text-stone-600 dark:text-stone-300">{{ $review->comment }}</p>@endif
                            </div>
                        </article>
                    @endforeach
                </div>
                <nav class="mt-6" aria-label="{{ __('app.pagination') }}">{{ $reviews->links() }}</nav>
            @endif
        </section>

        <section data-tab-panel="info" class="hidden pt-6">
            <dl class="card space-y-3">
                <div class="flex justify-between gap-4"><dt class="font-semibold">{{ __('demo.shop_name') }}</dt><dd>{{ $profile->shop_name ?: $tailor->name }}</dd></div>
                @if ($tailor->show_city)<div class="flex justify-between gap-4"><dt class="font-semibold">{{ __('demo.city') }}</dt><dd>{{ \App\Support\Cities::label($profile->city) }}</dd></div>@endif
                @if ($profile->address)<div class="flex justify-between gap-4"><dt class="font-semibold">{{ __('demo.address') }}</dt><dd>{{ $profile->address }}</dd></div>@endif
                @if ($profile->specialty)<div class="flex justify-between gap-4"><dt class="font-semibold">{{ __('demo.specialty') }}</dt><dd>{{ $profile->specialty }}</dd></div>@endif
                @if ($tailor->show_phone && $tailor->phone)<div class="flex justify-between gap-4"><dt class="font-semibold">{{ __('demo.phone') }}</dt><dd dir="ltr">{{ $tailor->phone }}</dd></div>@endif
                @if ($profile->bio)<div><dt class="font-semibold">{{ __('demo.bio') }}</dt><dd class="mt-1 text-stone-600 dark:text-stone-300">{{ $profile->bio }}</dd></div>@endif
            </dl>
        </section>
    </div>
</section>
@endsection

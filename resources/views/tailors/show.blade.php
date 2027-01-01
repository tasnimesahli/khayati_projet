@extends('layouts.app')
@php($profile = $tailor->tailorProfile)
@section('title', ($profile->shop_name ?: $tailor->name).' — '.\App\Support\Cities::label($profile->city))
@section('meta_description', $profile->bio ?: __('discovery.meta_explore'))
@section('content')
<section class="mx-auto max-w-6xl px-4 py-10 sm:py-14">
    <a href="{{ route('tailors.index') }}" class="text-sm font-semibold text-clay hover:underline"><span class="inline-block rtl:-scale-x-100" aria-hidden="true">←</span> {{ __('discovery.explore') }}</a>

    <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_22rem]">
        <div>
            <div class="card">
                <div class="flex flex-col sm:flex-row gap-6">
                    <x-tailor-avatar :tailor="$tailor" size="h-32 w-32 text-4xl shrink-0" />
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.25em] text-clay">{{ \App\Support\Cities::label($profile->city) }}@if ($profile->specialty) · {{ $profile->specialty }}@endif</p>
                        <h1 class="font-display mt-2 text-4xl font-semibold text-emerald-atelier dark:text-ivory">{{ $profile->shop_name ?: $tailor->name }}</h1>
                        <p class="mt-1 opacity-75">{{ $tailor->name }}</p>
                        <div class="mt-3"><x-rating-stars :rating="$profile->average_rating" :count="$profile->reviews_count" /></div>
                    </div>
                </div>
                @if ($profile->bio)
                    <h2 class="font-display mt-8 text-2xl">{{ __('discovery.about') }}</h2>
                    <p class="mt-2 leading-relaxed opacity-85">{{ $profile->bio }}</p>
                @endif
            </div>

            <section class="mt-10" aria-labelledby="portfolio-title">
                <h2 id="portfolio-title" class="font-display text-3xl text-emerald-atelier dark:text-ivory">{{ __('discovery.portfolio') }}</h2>
                <div class="stitch w-32 my-5" aria-hidden="true"></div>
                @if ($portfolio->isEmpty())
                    <p class="card opacity-80">{{ __('discovery.portfolio_empty') }}</p>
                @else
                    <div class="grid gap-5 sm:grid-cols-2">
                        @foreach ($portfolio as $item)
                            <figure class="overflow-hidden rounded-t-[4rem] rounded-b-3xl border border-emerald-atelier/15 bg-white/60 dark:bg-white/5">
                                <img src="{{ $item->imageUrl() }}" alt="{{ $item->title ?: $item->caption ?: __('discovery.portfolio') }}" loading="lazy" class="aspect-[4/5] w-full object-cover">
                                @if ($item->title || $item->caption || $item->description)
                                    <figcaption class="p-5">
                                        @if ($item->title)<h3 class="font-display text-lg">{{ $item->title }}</h3>@endif
                                        @if ($item->caption)<p class="mt-1 text-sm opacity-80">{{ $item->caption }}</p>@endif
                                        @if ($item->description)<p class="mt-2 text-sm opacity-70">{{ $item->description }}</p>@endif
                                    </figcaption>
                                @endif
                            </figure>
                        @endforeach
                    </div>
                @endif
            </section>

            <section class="mt-12" aria-labelledby="reviews-title">
                <h2 id="reviews-title" class="font-display text-3xl text-emerald-atelier dark:text-ivory">{{ __('discovery.reviews_title') }}</h2>
                <div class="stitch w-32 my-5" aria-hidden="true"></div>
                @if ($reviews->isEmpty())
                    <p class="card opacity-80">{{ __('discovery.reviews_empty') }}</p>
                @else
                    <div class="grid gap-4">
                        @foreach ($reviews as $review)
                            <article class="card !p-5">
                                <div class="flex flex-wrap items-center gap-3">
                                    <strong>{{ $review->client?->name }}</strong>
                                    <span class="text-saffron" aria-label="{{ __('discovery.rating_out_of', ['rating' => $review->stars]) }}">{{ str_repeat('★', $review->stars) }}{{ str_repeat('☆', 5 - $review->stars) }}</span>
                                    <time class="text-xs opacity-60" datetime="{{ $review->created_at->toDateString() }}">{{ $review->created_at->translatedFormat('d M Y') }}</time>
                                </div>
                                @if ($review->comment)<p class="mt-2 opacity-85">{{ $review->comment }}</p>@endif
                            </article>
                        @endforeach
                    </div>
                    <nav class="mt-6" aria-label="{{ __('app.pagination') }}">{{ $reviews->links() }}</nav>
                @endif
            </section>
            <section class="mt-10 card" aria-labelledby="review-form-title">
                <h2 id="review-form-title" class="font-display text-2xl">{{ __('marketplace.review_title') }}</h2>
                @guest
                    <p class="mt-2 text-sm opacity-80">{{ __('marketplace.review_guest') }}</p>
                    <a href="{{ route('login') }}" class="btn-ghost mt-4">{{ __('discovery.login') }}</a>
                @else
                    @if (auth()->user()->isTailor())
                        <p class="mt-2 text-sm opacity-80">{{ __('marketplace.review_tailor') }}</p>
                    @elseif ($ownReview)
                        <p class="mt-3 text-sm font-bold">{{ __('marketplace.review_own') }}</p>
                        <p class="text-saffron" aria-label="{{ __('discovery.rating_out_of', ['rating' => $ownReview->stars]) }}">{{ str_repeat('★', $ownReview->stars) }}{{ str_repeat('☆', 5 - $ownReview->stars) }}</p>
                        @if ($ownReview->comment)<p class="mt-1 opacity-85">{{ $ownReview->comment }}</p>@endif
                    @else
                        <form method="POST" action="{{ route('reviews.store', $profile->slug) }}" class="mt-4 space-y-4">
                            @csrf
                            <fieldset>
                                <legend class="label">{{ __('marketplace.review_stars') }}</legend>
                                <div class="flex gap-2" role="radiogroup" aria-label="{{ __('marketplace.review_stars') }}">
                                    @foreach (range(5, 1) as $star)
                                        <label class="cursor-pointer rounded-full border border-emerald-atelier/25 px-3 py-1.5 text-sm font-bold hover:border-saffron has-[:checked]:bg-saffron has-[:checked]:text-ink">
                                            <input type="radio" name="stars" value="{{ $star }}" required class="sr-only" @checked(old('stars') == $star)>{{ $star }} ★
                                        </label>
                                    @endforeach
                                </div>
                                @error('stars')<p class="error">{{ $message }}</p>@enderror
                            </fieldset>
                            <div><label class="label" for="review-comment">{{ __('marketplace.review_comment') }}</label>
                                <textarea id="review-comment" name="comment" rows="3" placeholder="{{ __('marketplace.review_placeholder') }}" class="field">{{ old('comment') }}</textarea>
                                @error('comment')<p class="error">{{ $message }}</p>@enderror</div>
                            <button class="btn-primary">{{ __('marketplace.review_submit') }}</button>
                        </form>
                    @endif
                @endguest
            </section>
        </div>

        <aside class="space-y-5 lg:sticky lg:top-24 self-start">
            @auth
                @if (auth()->id() === $tailor->id)
                    <section class="card border-saffron/50">
                        <h2 class="font-display text-xl">{{ __('discovery.owner_title') }}</h2>
                        <p class="mt-2 text-sm opacity-80">{{ __('discovery.owner_text') }}</p>
                        <div class="mt-4 flex flex-wrap gap-3">
                            <a href="{{ route('settings.index') }}" class="btn-primary">{{ __('discovery.edit_profile') }}</a>
                            <a href="{{ route('portfolio.index') }}" class="btn-ghost">{{ __('marketplace.portfolio_manage') }}</a>
                        </div>
                    </section>
                @endif
            @endauth

            <section class="card">
                <h2 class="font-display text-xl">{{ __('discovery.request_title') }}</h2>
                @guest
                    <p class="mt-2 text-sm opacity-80">{{ __('discovery.request_guest') }}</p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <a href="{{ route('register') }}" class="btn-primary">{{ __('discovery.create_client_account') }}</a>
                        <a href="{{ route('login') }}" class="btn-ghost">{{ __('discovery.login') }}</a>
                    </div>
                @else
                    @if (auth()->user()->isTailor())
                        <p class="mt-2 text-sm opacity-80">{{ __('discovery.request_tailor') }}</p>
                    @elseif ($hasPendingRequest)
                        <p class="mt-2 text-sm opacity-80">{{ __('marketplace.request_duplicate_pending') }}</p>
                        <a href="{{ route('requests.index') }}" class="btn-ghost mt-4">{{ __('marketplace.nav_requests') }}</a>
                    @else
                        <details class="mt-3" @if ($errors->has('description')) open @endif>
                            <summary class="btn-primary cursor-pointer list-none">{{ __('marketplace.request_send') }}</summary>
                            <form method="POST" action="{{ route('requests.store', $profile->slug) }}" class="mt-4 space-y-3">
                                @csrf
                                <div><label class="label" for="request-description">{{ __('marketplace.request_description') }}</label>
                                    <textarea id="request-description" name="description" rows="4" required minlength="10" maxlength="2000"
                                              placeholder="{{ __('marketplace.request_placeholder') }}" class="field">{{ old('description') }}</textarea>
                                    @error('description')<p class="error">{{ $message }}</p>@enderror</div>
                                <button class="btn-primary w-full">{{ __('marketplace.request_send') }}</button>
                            </form>
                        </details>
                    @endif
                @endguest

                @if ($tailor->whatsappUrl() || $tailor->callUrl())
                    <div class="mt-5 flex flex-wrap gap-3">
                        @if ($tailor->whatsappUrl())
                            <a href="{{ $tailor->whatsappUrl() }}" target="_blank" rel="noopener noreferrer" class="btn-primary">{{ __('discovery.whatsapp') }}</a>
                        @endif
                        @if ($tailor->callUrl())
                            <a href="{{ $tailor->callUrl() }}" class="btn-ghost">{{ __('discovery.call') }}</a>
                        @endif
                    </div>
                    <p class="mt-3 text-xs opacity-65">{{ __('discovery.contact_note') }}</p>
                @endif
            </section>
        </aside>
    </div>
</section>
@endsection

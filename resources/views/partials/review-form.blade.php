{{-- Expects: $slug, optional $ownReview --}}
<form method="POST" action="{{ route('reviews.store', $slug) }}" class="space-y-4">
    @csrf
    <fieldset>
        <legend class="label">{{ __('marketplace.review_stars') }}</legend>
        <div class="flex flex-wrap gap-2" role="radiogroup" aria-label="{{ __('marketplace.review_stars') }}">
            @foreach (range(5, 1) as $star)
                <label class="cursor-pointer rounded-full border border-stone-300 px-3.5 py-1.5 text-sm font-bold transition hover:border-saffron has-[:checked]:border-saffron has-[:checked]:bg-saffron has-[:checked]:text-emerald-deep dark:border-white/20">
                    <input type="radio" name="stars" value="{{ $star }}" required class="sr-only"
                           @checked((int) old('stars', $ownReview?->stars ?? 0) === $star)>{{ $star }} ★
                </label>
            @endforeach
        </div>
        @error('stars')<p class="error">{{ $message }}</p>@enderror
    </fieldset>
    <div>
        <label class="label" for="review-comment-{{ $slug }}">{{ __('marketplace.review_comment') }}</label>
        <textarea id="review-comment-{{ $slug }}" name="comment" rows="3" maxlength="1000"
                  placeholder="{{ __('marketplace.review_placeholder') }}" class="field">{{ old('comment', $ownReview?->comment) }}</textarea>
        @error('comment')<p class="error">{{ $message }}</p>@enderror
    </div>
    <button class="btn-primary">{{ $ownReview ? __('site.edit_review') : __('marketplace.review_submit') }}</button>
</form>

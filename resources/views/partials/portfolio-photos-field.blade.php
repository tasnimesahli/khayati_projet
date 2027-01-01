{{-- Multi-photo picker (max 10). Expects $item (nullable for add). --}}
@php $existing = $item ? $item->images : collect(); @endphp
<div data-photos-field data-max="10">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <span class="label !mb-0">{{ __('site.add_photos') }}</span>
        <span data-photos-count class="text-sm font-semibold text-muted dark:text-stone-400">{{ __('site.photos_count', ['count' => $existing->count()]) }}</span>
    </div>
    <div data-photos-grid class="mt-2 grid grid-cols-4 gap-2 sm:grid-cols-5">
        @foreach ($existing as $index => $image)
            <label class="photo-thumb" data-existing-photo>
                <img src="{{ $image->imageUrl() }}" alt="{{ $item->title ?: __('site.portfolio_tab') }}">
                @if ($index === 0)<span class="photo-thumb-badge">{{ __('site.cover_photo') }}</span>@endif
                <input type="checkbox" name="remove_photos[]" value="{{ $image->id }}" class="sr-only" data-remove-photo>
                <span class="photo-thumb-remove" title="{{ __('site.remove_photo') }}" aria-label="{{ __('site.remove_photo') }}">×</span>
            </label>
        @endforeach
        <span data-photos-new class="contents"></span>
        <label class="photo-thumb photo-thumb--add" title="{{ __('site.add_photos') }}">
            <span class="text-2xl font-light leading-none">+</span>
            <input type="file" name="photos[]" accept="image/*" multiple class="sr-only" data-photos-input
                   @if (! $item) required @endif>
        </label>
    </div>
    <p class="mt-2 text-xs text-muted dark:text-stone-400">{{ __('site.max_photos') }}</p>
    @error('photos')<p class="error mt-1">{{ $message }}</p>@enderror
    @error('photos.*')<p class="error mt-1">{{ $message }}</p>@enderror
</div>

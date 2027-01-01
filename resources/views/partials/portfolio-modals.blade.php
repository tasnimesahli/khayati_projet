{{-- Animated add/edit publication modals. Expects $items (portfolio collection). --}}
<dialog id="add-publication-modal" class="kh-modal" aria-labelledby="add-publication-title">
    <div class="modal-head">
        <h2 id="add-publication-title" class="font-display text-xl font-bold">{{ __('site.add_publication') }}</h2>
        <button type="button" data-close-modal class="modal-close" aria-label="{{ __('site.cancel') }}">×</button>
    </div>
    <form method="POST" action="{{ route('portfolio.store') }}" enctype="multipart/form-data" class="modal-body space-y-4">
        @csrf
        <div data-photo-field>
            <div class="photo-preview">
                <span data-photo-empty class="photo-empty">{{ __('site.choose_photo') }}</span>
                <img data-photo-preview alt="" class="hidden">
            </div>
            <div class="mt-3 flex flex-wrap items-center gap-3">
                <label class="btn-ghost btn-sm upload-btn">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="m21 15-4.5-4.5L6 21"/></svg>
                    {{ __('site.choose_photo') }}
                    <input type="file" name="image" accept="image/*" required class="sr-only" data-photo-input>
                </label>
                <span data-photo-name class="min-w-0 truncate text-sm text-muted dark:text-stone-400"></span>
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label" for="add-pub-title">{{ __('site.publication_title') }}</label>
                <input id="add-pub-title" name="title" maxlength="150" class="field" value="{{ old('title') }}"></div>
            <div><label class="label" for="add-pub-caption">{{ __('site.publication_caption') }}</label>
                <input id="add-pub-caption" name="caption" maxlength="255" class="field" value="{{ old('caption') }}"></div>
        </div>
        <div><label class="label" for="add-pub-description">{{ __('site.description') }}</label>
            <textarea id="add-pub-description" name="description" rows="3" class="field">{{ old('description') }}</textarea></div>
        <input type="hidden" name="sort_order" value="0">
        <div class="flex flex-wrap justify-end gap-3 pt-1">
            <button type="button" data-close-modal class="btn-ghost">{{ __('site.cancel') }}</button>
            <button class="btn-primary">{{ __('site.add_publication') }}</button>
        </div>
    </form>
</dialog>

@foreach ($items as $item)
    <dialog id="edit-post-{{ $item->id }}" class="kh-modal" aria-labelledby="edit-post-title-{{ $item->id }}">
        <div class="modal-head">
            <h2 id="edit-post-title-{{ $item->id }}" class="font-display text-xl font-bold">{{ __('site.edit_publication') }}</h2>
            <button type="button" data-close-modal class="modal-close" aria-label="{{ __('site.cancel') }}">×</button>
        </div>
        <form method="POST" action="{{ route('portfolio.update', $item) }}" enctype="multipart/form-data" class="modal-body space-y-4">
            @csrf @method('PUT')
            <div data-photo-field>
                <div class="photo-preview">
                    <img data-photo-preview src="{{ $item->imageUrl() }}" alt="{{ $item->title ?: __('site.portfolio_tab') }}">
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-3">
                    <label class="btn-ghost btn-sm upload-btn">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3"/><circle cx="9" cy="9" r="2"/><path d="m21 15-4.5-4.5L6 21"/></svg>
                        {{ __('site.change_photo') }}
                        <input type="file" name="image" accept="image/*" class="sr-only" data-photo-input>
                    </label>
                    <span data-photo-name class="min-w-0 truncate text-sm text-muted dark:text-stone-400"></span>
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div><label class="label" for="edit-pub-title-{{ $item->id }}">{{ __('site.publication_title') }}</label>
                    <input id="edit-pub-title-{{ $item->id }}" name="title" maxlength="150" class="field" value="{{ $item->title }}"></div>
                <div><label class="label" for="edit-pub-caption-{{ $item->id }}">{{ __('site.publication_caption') }}</label>
                    <input id="edit-pub-caption-{{ $item->id }}" name="caption" maxlength="255" class="field" value="{{ $item->caption }}"></div>
            </div>
            <div><label class="label" for="edit-pub-description-{{ $item->id }}">{{ __('site.description') }}</label>
                <textarea id="edit-pub-description-{{ $item->id }}" name="description" rows="3" class="field">{{ $item->description }}</textarea></div>
            <input type="hidden" name="sort_order" value="{{ $item->sort_order }}">
            <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
                <button type="submit" form="delete-post-{{ $item->id }}" class="btn-ghost !border-clay/40 !text-clay dark:!text-[#F0857A]">{{ __('site.delete') }}</button>
                <span class="flex flex-wrap gap-3">
                    <button type="button" data-close-modal class="btn-ghost">{{ __('site.cancel') }}</button>
                    <button class="btn-primary">{{ __('site.save') }}</button>
                </span>
            </div>
        </form>
        <form id="delete-post-{{ $item->id }}" method="POST" action="{{ route('portfolio.destroy', $item) }}"
              onsubmit="return confirm(@js(__('site.delete_publication_confirm')))" class="hidden">
            @csrf @method('DELETE')
        </form>
    </dialog>
@endforeach

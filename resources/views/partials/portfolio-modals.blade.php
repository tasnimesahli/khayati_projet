{{-- Animated add/edit publication modals. Expects $items (portfolio collection). --}}
<dialog id="add-publication-modal" class="kh-modal" aria-labelledby="add-publication-title">
    <div class="modal-head">
        <h2 id="add-publication-title" class="font-display text-xl font-bold">{{ __('site.add_publication') }}</h2>
        <button type="button" data-close-modal class="modal-close" aria-label="{{ __('site.cancel') }}">×</button>
    </div>
    <form method="POST" action="{{ route('portfolio.store') }}" enctype="multipart/form-data" class="modal-body space-y-4">
        @csrf
        @include('partials.portfolio-photos-field', ['item' => null])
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
            @include('partials.portfolio-photos-field', ['item' => $item])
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

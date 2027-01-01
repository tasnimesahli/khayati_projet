{{-- Post tile: click opens the detail modal. Expects $item, $isOwner. --}}
@php $photoCount = $item->photos()->count(); @endphp
<figure class="group relative aspect-square overflow-hidden bg-stone-soft dark:bg-white/5">
    <button type="button" data-open-modal="post-detail-{{ $item->id }}"
            aria-label="{{ __('site.view_detail') }}{{ $item->title ? ' — '.$item->title : '' }}"
            title="{{ __('site.view_detail') }}"
            class="absolute inset-0 h-full w-full cursor-pointer">
        <img src="{{ $item->imageUrl() }}" alt="{{ $item->title ?: $item->caption ?: __('site.portfolio_tab') }}"
             loading="lazy" onerror="this.onerror=null;this.src='{{ asset('images/portfolio-1.svg') }}'" class="h-full w-full object-cover object-[50%_75%] transition duration-500 group-hover:scale-[1.04]">
        <span class="absolute inset-0 bg-black/0 transition group-hover:bg-black/15"></span>
    </button>
    @if ($photoCount > 1)
        <span class="pointer-events-none absolute start-2 top-2 z-10 flex h-7 w-7 items-center justify-center rounded-full bg-black/55 text-white"
              title="{{ __('site.photos_count', ['count' => $photoCount]) }}" aria-label="{{ __('site.photos_count', ['count' => $photoCount]) }}">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="8" y="8" width="13" height="13" rx="2.5"/><path d="M16 8V5.5A2.5 2.5 0 0 0 13.5 3h-8A2.5 2.5 0 0 0 3 5.5v8A2.5 2.5 0 0 0 5.5 16H8"/></svg>
        </span>
    @endif
    @if ($item->title)
        <figcaption class="pointer-events-none absolute inset-x-0 bottom-0 z-10 bg-gradient-to-t from-black/60 to-transparent px-3 pb-2 pt-8 text-sm font-semibold text-white opacity-0 transition group-hover:opacity-100">{{ $item->title }}</figcaption>
    @endif
    @if ($isOwner)
        <div class="absolute end-2 top-2 z-20" data-menu>
            <button type="button" data-menu-button aria-label="{{ __('site.actions') }}"
                    class="flex h-8 w-8 items-center justify-center rounded-full bg-black/55 text-lg font-bold leading-none text-white">⋯</button>
            <div data-menu-panel class="dropdown-menu end-0 hidden !w-52">
                <button type="button" data-open-modal="post-detail-{{ $item->id }}" class="dropdown-item">{{ __('site.view_detail') }}</button>
                <button type="button" data-open-modal="edit-post-{{ $item->id }}" class="dropdown-item">{{ __('site.edit') }}</button>
                <form method="POST" action="{{ route('portfolio.destroy', $item) }}"
                      onsubmit="return confirm(@js(__('site.delete_publication_confirm')))">
                    @csrf @method('DELETE')
                    <button class="dropdown-item !text-clay">{{ __('site.delete') }}</button>
                </form>
            </div>
        </div>
    @endif
</figure>

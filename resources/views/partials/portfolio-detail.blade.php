{{-- Instagram-style post detail with photo carousel.
     Expects $items, $tailor (owner user), $isOwner. --}}
@foreach ($items as $item)
    @php $photos = $item->photos(); @endphp
    <dialog id="post-detail-{{ $item->id }}" class="kh-modal kh-modal--wide" aria-label="{{ __('site.view_detail') }}{{ $item->title ? ' — '.$item->title : '' }}">
        <div class="grid sm:grid-cols-[1.35fr_1fr]">
            <div class="relative overflow-hidden bg-black" data-carousel dir="ltr">
                <div class="flex transition-transform duration-500 ease-out" data-carousel-track>
                    @foreach ($photos as $photo)
                        <img src="{{ $photo }}" alt="{{ $item->title ?: __('site.portfolio_tab') }}"
                             class="aspect-square w-full shrink-0 select-none object-cover object-[50%_72%] sm:aspect-auto sm:h-full sm:min-h-[420px] sm:max-h-[78dvh]"
                             draggable="false" loading="lazy" onerror="this.onerror=null;this.src='{{ asset('images/portfolio-1.svg') }}'">
                    @endforeach
                </div>
                @if ($photos->count() > 1)
                    <button type="button" data-carousel-prev aria-label="{{ __('site.previous_photo') }}"
                            class="carousel-arrow left-3">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m14.5 5.5-6.5 6.5 6.5 6.5"/></svg>
                    </button>
                    <button type="button" data-carousel-next aria-label="{{ __('site.next_photo') }}"
                            class="carousel-arrow right-3">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path d="m9.5 5.5 6.5 6.5-6.5 6.5"/></svg>
                    </button>
                    <span data-carousel-counter class="absolute end-3 top-3 rounded-full bg-black/55 px-2.5 py-1 text-xs font-semibold text-white" dir="ltr">1 / {{ $photos->count() }}</span>
                    <span class="absolute inset-x-0 bottom-3 flex justify-center gap-1.5" data-carousel-dots>
                        @foreach ($photos as $index => $photo)
                            <button type="button" data-carousel-dot="{{ $index }}"
                                    aria-label="{{ $index + 1 }} / {{ $photos->count() }}"
                                    class="carousel-dot {{ $index === 0 ? 'is-active' : '' }}"></button>
                        @endforeach
                    </span>
                @endif
            </div>
            <div class="flex min-w-0 flex-col">
                <div class="flex items-center gap-3 border-b border-line px-5 py-4 dark:border-white/10">
                    <x-user-avatar :user="$tailor" size="h-10 w-10 text-xs" :ring="true" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate font-bold text-emerald-atelier dark:text-white">{{ $tailor->username ? '@'.$tailor->username : $tailor->name }}</p>
                        <p class="truncate text-sm text-muted dark:text-stone-400">{{ $tailor->tailorProfile?->shop_name ?: $tailor->name }}</p>
                    </div>
                    <button type="button" data-close-modal class="modal-close" aria-label="{{ __('site.cancel') }}">×</button>
                </div>
                <div class="flex-1 space-y-3 px-5 py-4">
                    @if ($item->title)<h2 class="font-display text-lg font-bold text-emerald-atelier dark:text-white">{{ $item->title }}</h2>@endif
                    @if ($item->caption)<p class="font-semibold">{{ $item->caption }}</p>@endif
                    @if ($item->description)<p class="leading-relaxed text-stone-600 dark:text-stone-300">{{ $item->description }}</p>@endif
                    <p class="text-xs uppercase tracking-wide text-stone-400">
                        <time datetime="{{ $item->created_at->toDateString() }}">{{ $item->created_at->translatedFormat('d M Y') }}</time>
                        · {{ __('site.photos_count', ['count' => $photos->count()]) }}
                    </p>
                </div>
                @if ($isOwner)
                    <div class="flex flex-wrap gap-3 border-t border-line px-5 py-4 dark:border-white/10">
                        <button type="button" data-open-modal="edit-post-{{ $item->id }}" class="btn-ghost btn-sm">{{ __('site.edit') }}</button>
                        <form method="POST" action="{{ route('portfolio.destroy', $item) }}"
                              onsubmit="return confirm(@js(__('site.delete_publication_confirm')))">
                            @csrf @method('DELETE')
                            <button class="btn-ghost btn-sm !border-clay/40 !text-clay dark:!text-[#F0857A]">{{ __('site.delete') }}</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </dialog>
@endforeach

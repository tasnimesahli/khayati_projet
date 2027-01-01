@extends('layouts.app')
@section('title', $isTailor ? __('marketplace.requests_received') : __('marketplace.requests_sent'))
@section('content')
<section class="mx-auto max-w-5xl px-4 py-10 sm:py-14">
    <h1 class="font-display text-4xl text-emerald-atelier dark:text-ivory">{{ $isTailor ? __('marketplace.requests_received') : __('marketplace.requests_sent') }}</h1>
    <div class="stitch w-32 my-5" aria-hidden="true"></div>
    <p class="opacity-80">{{ $isTailor ? __('marketplace.requests_intro_received') : __('marketplace.requests_intro_sent') }}</p>

    @if ($requests->isEmpty())
        <p class="card mt-8 opacity-80">{{ __('marketplace.requests_empty') }}</p>
    @else
        <div class="mt-8 grid gap-4">
            @foreach ($requests as $item)
                <article class="card !p-5 flex flex-col sm:flex-row sm:items-center gap-4">
                    <div class="flex-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-3">
                            <strong>{{ $isTailor ? $item->client?->name : ($item->tailor?->tailorProfile?->shop_name ?: $item->tailor?->name) }}</strong>
                            <span @class(['rounded-full px-3 py-1 text-xs font-bold',
                                'bg-saffron/25 text-ink dark:text-saffron' => $item->status === 'pending',
                                'bg-emerald-atelier text-ivory' => $item->status === 'accepted',
                                'bg-clay/20 text-clay' => $item->status === 'declined'])>{{ __('marketplace.status_'.$item->status) }}</span>
                            <time class="text-xs opacity-60" datetime="{{ $item->created_at->toDateString() }}">{{ $item->created_at->translatedFormat('d M Y') }}</time>
                        </div>
                        <p class="mt-2 text-sm opacity-85 line-clamp-2">{{ $item->description }}</p>
                    </div>
                    <a href="{{ route('requests.show', $item) }}" class="btn-ghost shrink-0">{{ __('marketplace.view_request') }}</a>
                </article>
            @endforeach
        </div>
        <nav class="mt-6" aria-label="{{ __('app.pagination') }}">{{ $requests->links() }}</nav>
    @endif
</section>
@endsection

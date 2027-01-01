@extends('layouts.app')
@section('title', __('notifications.title'))
@section('meta_description', __('app.meta_notifications'))
@section('content')
<section class="mx-auto max-w-3xl px-4 py-10 sm:py-14">
    <div class="flex items-center justify-between gap-4">
        <h1 class="section-title !text-3xl">{{ __('notifications.title') }}</h1>
        @if ($notifications->total())
            <form method="POST" action="{{ route('notifications.read-all') }}">
                @csrf<button class="btn-ghost !py-1.5">{{ __('notifications.mark_all') }}</button>
            </form>
        @endif
    </div>
    <div class="mt-6 space-y-3">
        @forelse ($notifications as $notification)
            @php
                $data = $notification->data;
                $params = collect($data['params'] ?? [])->map(fn ($v) => is_scalar($v) ? (string) $v : '')->all();
            @endphp
            <article @class(['card !p-5 flex items-start gap-4', '!border-saffron bg-saffron/10' => ! $notification->read_at])>
                <span class="mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full {{ $notification->read_at ? 'bg-stone-300 dark:bg-white/20' : 'bg-saffron' }}" aria-hidden="true"></span>
                <div class="min-w-0 flex-1">
                    <h2 class="font-bold">{{ __($data['title_key'] ?? 'notifications.title', $params) }}</h2>
                    <p class="mt-0.5 text-sm text-stone-600 dark:text-stone-300">{{ __($data['body_key'] ?? '', $params) }}</p>
                    <p class="mt-2 text-xs text-stone-400">{{ $notification->created_at->diffForHumans() }}@if (! $notification->read_at) · {{ __('notifications.unread') }}@endif</p>
                </div>
                <form method="POST" action="{{ route('notifications.read', $notification) }}">
                    @csrf
                    <button class="btn-ghost !px-3 !py-1.5" aria-label="{{ __('notifications.title') }}">
                        <span class="inline-block rtl:-scale-x-100" aria-hidden="true">→</span>
                    </button>
                </form>
            </article>
        @empty
            <div class="card text-center text-stone-500 dark:text-stone-400">{{ __('notifications.empty') }}</div>
        @endforelse
    </div>
    <nav class="mt-6" aria-label="{{ __('app.pagination') }}">{{ $notifications->links() }}</nav>
</section>
@endsection

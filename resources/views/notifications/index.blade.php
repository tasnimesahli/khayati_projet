@extends('layouts.app')
@section('title', __('notifications.title'))
@section('meta_description', __('app.meta_notifications'))
@section('content')
<section class="mx-auto max-w-3xl px-4 py-12">
 <div class="flex items-center justify-between gap-4">
  <h1 class="font-display text-3xl text-emerald-atelier dark:text-ivory">{{ __('notifications.title') }}</h1>
  @if ($notifications->total())
   <form method="POST" action="{{ route('notifications.read-all') }}">@csrf
    <button class="btn-ghost">{{ __('notifications.mark_all') }}</button>
   </form>
  @endif
 </div>
 <div class="mt-6 space-y-3">
  @forelse ($notifications as $notification)
   @php
     $data = $notification->data;
     $params = collect($data['params'] ?? [])->map(fn ($v) => is_scalar($v) ? (string) $v : '')->all();
   @endphp
   <article @class(['card !p-5 flex gap-4 items-start', '!border-saffron bg-saffron/10' => ! $notification->read_at])>
    <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full {{ $notification->read_at ? 'bg-emerald-atelier/20' : 'bg-clay' }}" aria-hidden="true"></span>
    <div class="flex-1 min-w-0">
     <h2 class="font-bold">{{ __($data['title_key'] ?? 'notifications.title', $params) }}</h2>
     <p class="text-sm opacity-80 mt-0.5">{{ __($data['body_key'] ?? '', $params) }}</p>
     <p class="text-xs opacity-60 mt-2">{{ $notification->created_at->diffForHumans() }}@if(! $notification->read_at) · {{ __('notifications.unread') }}@endif</p>
    </div>
    <form method="POST" action="{{ route('notifications.read', $notification) }}">@csrf
     <button class="btn-ghost !px-3 !py-1.5 text-xs" aria-label="{{ __('notifications.title') }}"><span class="inline-block rtl:-scale-x-100" aria-hidden="true">→</span></button>
    </form>
   </article>
  @empty
   <div class="card text-center opacity-80">{{ __('notifications.empty') }}</div>
  @endforelse
 </div>
 <nav class="mt-6" aria-label="{{ __('app.pagination') }}">{{ $notifications->links() }}</nav>
</section>
@endsection
